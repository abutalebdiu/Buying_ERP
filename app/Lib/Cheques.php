<?php

namespace App\Lib;

use App\Models\Account\Cheque;
use App\Models\Account\PaymentMethod;
use App\Models\Account\TransactionHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Cheques, on every money movement — Step 4 of
 * docs/service-and-banking-plan.md.
 *
 * ## Why this is hooked onto the cash book
 *
 * Thirty controllers move money, and asking each of them to remember a cheque
 * would mean thirty chances to forget. But every one of them ends up writing a
 * row to `transaction_histories`, stamped with the module that caused it — the
 * same reason `App\Lib\CashJournal` hangs off that model. So the cheque hangs
 * there too: one cash movement, at most one cheque, by construction.
 *
 * The form's part is one shared partial (`admin.partials.cheque-fields`). It
 * renders a hidden `cheque_block` marker, and **nothing here does anything
 * unless that marker is in the request**. That is what makes it safe for the
 * backfill, `OrderBalance::refresh()` and every other code path that re-saves a
 * cash row without a form behind it: no marker, no change to the cheque.
 *
 * ## A cheque changes no balance
 *
 * The money is on the books the day the payment is recorded, exactly as before.
 * What the cheque records is whether the bank has seen it yet. Nothing here
 * touches `Account::balance()`, and that is deliberate — the gap between the
 * two is precisely what Step 5's reconciliation exists to explain.
 *
 * ## Bouncing
 *
 * A bounced cheque means the money never arrived, so its payment has to come
 * off the books. For the modules in `REVERSIBLE` the payment row knows how to
 * unwind itself — deleting it removes its cash book row, re-derives the
 * balances and the party's due, and reverses its journal entry — so bouncing
 * does exactly that, in one transaction.
 *
 * For anything else the cheque is marked `Bounced` and
 * **`awaiting_reversal`**, and the register lists it until somebody removes the
 * payment on its own screen. It is not silently left looking settled.
 */
class Cheques
{
    /** The request field the shared partial renders, and the only trigger. */
    public const MARKER = 'cheque_block';

    /**
     * Modules whose payment row unwinds itself when deleted, so a bounce can
     * reverse it here. These are the ones using `App\Traits\PostsToLedger` or
     * carrying their own `deleted` hook — see `verify_cheques.php`, which
     * bounces one of each and checks the balance, the due and the journal.
     *
     * A module that is NOT here still records its bounce; it is listed as
     * awaiting reversal instead of being quietly reversed wrongly.
     */
    public const REVERSIBLE = [
        2  => \App\Models\Account\OrderPayment::class,
        3  => \App\Models\Account\OrderSupplierPayment::class,
        5  => \App\Models\Expense\ExpensePaymentHistory::class,
        6  => \App\Models\HR\SalaryPaymentHistory::class,
        8  => \App\Models\Account\Withdrawal::class,
        11 => \App\Models\Service\ServiceInvoicePayment::class,
        12 => \App\Models\HR\SalaryAdvance::class,
        13 => \App\Models\HR\Loan::class,
        16 => \App\Models\Account\SupplierAdvance::class,
        19 => \App\Models\HR\ConveyanceAllowancePayment::class,
        20 => \App\Models\Account\DepositCashAdvance::class,
        21 => \App\Models\Account\ReturnCashAdvance::class,
        22 => \App\Models\Account\OfficialLoan::class,
        23 => \App\Models\Account\CustomerLoan::class,
        24 => \App\Models\Account\CustomerLoanPayment::class,
        25 => \App\Models\Account\OfficialLoanPayment::class,
        26 => \App\Models\HR\FestivalBonusPayment::class,
        27 => \App\Models\HR\ProvidentFundTransaction::class,
        28 => \App\Models\HR\OverTimeAllowance::class,
        29 => \App\Models\HR\LoanReturn::class,
    ];

    /**
     * Where to send somebody whose bounce could not be reversed here.
     * module id => the route that lists that kind of payment.
     */
    public const SCREEN = [
        4  => 'admin.purchasereturnpayment.index',
        7  => 'admin.deposit.index',
        9  => 'admin.accounttransfer.index',
        10 => 'admin.orderreturnpayment.index',
        15 => 'admin.customeradvance.index',
        17 => 'admin.customerduepayment.index',
        18 => 'admin.supplierduepayment.index',
        34 => 'admin.customersettlement.index',
        35 => 'admin.suppliersettlement.index',
    ];

    // ------------------------------------------------------------------ capture

    /** What a money form has to ask for, merged into its own rules. */
    public static function rules(Request $request): array
    {
        if (!self::asked($request)) {
            return [];
        }

        $required = $request->boolean('by_cheque') ? 'required' : 'nullable';

        return [
            'by_cheque'   => 'nullable|boolean',
            'cheque_no'   => $required . '|string|max:60',
            'cheque_date' => $required . '|date',
            'bank_name'   => 'nullable|string|max:120',
        ];
    }

    public static function names(): array
    {
        return ['cheque_no' => 'cheque number', 'cheque_date' => 'cheque date', 'bank_name' => 'bank name'];
    }

    /** Did this request come from a form carrying the cheque block? */
    public static function asked(Request $request): bool
    {
        return $request->has(self::MARKER);
    }

    /**
     * Bring the cheque into line with one cash book row.
     *
     * Hooked onto `TransactionHistory::saved`. Does nothing at all unless the
     * current request carries the marker, so no automated re-save can touch a
     * cheque that a person entered.
     */
    public static function sync(TransactionHistory $row): void
    {
        if (!self::installed()) {
            return;
        }

        $request = request();

        if (!$request instanceof Request || !self::asked($request)) {
            return;
        }

        $existing = self::forPayment((int) $row->module_id, (int) $row->module_invoice_id);

        if (!$request->boolean('by_cheque') || !self::accepts((int) $row->payment_method_id)) {
            // The payment is no longer by cheque. A cheque already decided by
            // the bank is history and stays; one still waiting is withdrawn.
            if ($existing && $existing->isOpen()) {
                $existing->forceFill(['deleted_id' => auth('admin')->id()])->save();
                $existing->delete();
            }

            return;
        }

        $amount = round((float) $row->amount, 2);

        if ($amount <= 0) {
            return;
        }

        // Most money forms go through `Funds::rules()` and have validated this
        // already. The rest have not, so it is checked here too — thrown from
        // inside the controller's transaction, which rolls the payment back and
        // puts the message on the form.
        self::assertUsable($request);
        self::assertNotDuplicate($request, (int) $row->account_id, $existing?->id);

        [$partyType, $partyId] = self::partyOf($row);

        $attributes = [
            'cheque_no'              => trim((string) $request->cheque_no),
            'cheque_date'            => $request->cheque_date,
            'bank_name'              => $request->bank_name ?: null,
            'direction'              => $row->cdf_type === 'debit' ? 'out' : 'in',
            'amount'                 => $amount,
            'account_id'             => $row->account_id,
            'party_type'             => $partyType,
            'party_id'               => $partyId,
            'transaction_history_id' => $row->id,
        ];

        if ($existing) {
            // A decided cheque keeps its figures; editing the payment behind it
            // must not quietly rewrite what the bank already did.
            if (!$existing->isOpen()) {
                return;
            }

            $existing->forceFill($attributes + ['edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();

            return;
        }

        try {
            Cheque::create($attributes + [
                'module_id'         => (int) $row->module_id,
                'module_invoice_id' => (int) $row->module_invoice_id,
                'status'            => Cheque::PENDING,
                'note'              => $request->input('note') ?: null,
                'entry_id'          => auth('admin')->id(),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Two requests passed assertNotDuplicate() together; the unique key
            // on (account, number) caught the second. Same message, not a 500.
            throw ValidationException::withMessages([
                'cheque_no' => 'Cheque ' . $attributes['cheque_no'] . ' is already recorded against this account and is still open.',
            ]);
        }
    }

    /**
     * The cash row has gone, so the payment has.
     *
     * The cheque is kept as the record of what happened and marked Cancelled;
     * one the bank had already decided on keeps that decision, with a line
     * added saying the payment was removed.
     */
    public static function remove(TransactionHistory $row): void
    {
        if (!self::installed()) {
            return;
        }

        $cheque = self::forPayment((int) $row->module_id, (int) $row->module_invoice_id);

        if (!$cheque) {
            return;
        }

        if ($cheque->isOpen()) {
            $cheque->status = Cheque::CANCELLED;
        }

        $cheque->forceFill([
            'awaiting_reversal' => false,
            'note'              => self::appendNote($cheque->note, 'Payment removed on ' . now()->format('d M Y')),
            'edit_id'           => auth('admin')->id(),
            'edit_at'           => now(),
        ])->save();
    }

    // ---------------------------------------------------------------- lifecycle

    /** @return array{0: bool, 1: string} did it work, and what to tell the user */
    public static function act(Cheque $cheque, string $action, ?string $note = null): array
    {
        if (!$cheque->allows($action)) {
            return [false, 'A ' . strtolower($cheque->status) . ' cheque cannot be ' . self::past($action) . '.'];
        }

        return match ($action) {
            'deposit' => self::mark($cheque, Cheque::DEPOSITED, 'deposited_at', $note),
            'clear'   => self::mark($cheque, Cheque::CLEARED, 'cleared_at', $note),
            'cancel'  => self::mark($cheque, Cheque::CANCELLED, null, $note),
            'bounce'  => self::bounce($cheque, $note),
            'reopen'  => self::reopen($cheque, $note),
            default   => [false, 'Unknown action.'],
        };
    }

    private static function mark(Cheque $cheque, string $status, ?string $stamp, ?string $note): array
    {
        $attributes = [
            'status'  => $status,
            'note'    => self::appendNote($cheque->note, $note),
            'edit_id' => auth('admin')->id(),
            'edit_at' => now(),
        ];

        if ($stamp) {
            $attributes[$stamp] = now();
        }

        $cheque->forceFill($attributes)->save();

        return [true, 'Cheque marked ' . strtolower($status) . '.'];
    }

    /**
     * The bank sent it back, so the money never arrived.
     *
     * Where the payment row can unwind itself, it is deleted — which removes
     * its cash book row, re-derives the account balance and the party's due,
     * and reverses its journal entry. Where it cannot, the cheque says so and
     * the register keeps asking.
     */
    private static function bounce(Cheque $cheque, ?string $note): array
    {
        $model    = self::REVERSIBLE[(int) $cheque->module_id] ?? null;
        $payment  = $model ? $model::find($cheque->module_invoice_id) : null;
        $reversed = false;

        DB::transaction(function () use ($cheque, $payment, $note, &$reversed) {
            if ($payment) {
                // Deleting the cash row fires remove() above, which would mark
                // this cheque Cancelled. Bounced is the truer word, so the
                // status is written after.
                $payment->delete();
                $reversed = true;
            }

            $cheque->refresh()->forceFill([
                'status'            => Cheque::BOUNCED,
                'bounced_at'        => now(),
                'awaiting_reversal' => !$reversed,
                'note'              => self::appendNote($cheque->note, $note),
                'edit_id'           => auth('admin')->id(),
                'edit_at'           => now(),
            ])->save();
        });

        if ($reversed) {
            return [true, 'Cheque bounced. Its payment has been reversed and the books are back as they were.'];
        }

        $where = self::SCREEN[(int) $cheque->module_id] ?? null;

        return [true, 'Cheque bounced. The payment behind it has to be removed by hand'
            . ($where ? ' on its own screen' : '') . ' — it is listed under "awaiting reversal" until it is.'];
    }

    /** A cheque decided by mistake, put back in play. Super admin only. */
    private static function reopen(Cheque $cheque, ?string $note): array
    {
        // Putting it back in play must not make two open cheques share a number
        // on one account; the database would refuse it.
        $clash = Cheque::where('cheque_no', $cheque->cheque_no)
            ->where('account_id', $cheque->account_id)
            ->whereIn('status', Cheque::OPEN)
            ->where('id', '!=', $cheque->id)
            ->exists();

        if ($cheque->account_id && $clash) {
            return [false, 'Cheque ' . $cheque->cheque_no . ' cannot be reopened: another open cheque with the same number is already recorded against this account.'];
        }

        $cheque->forceFill([
            'status'            => $cheque->direction === 'in' && $cheque->deposited_at ? Cheque::DEPOSITED : Cheque::PENDING,
            'cleared_at'        => null,
            'awaiting_reversal' => false,
            'note'              => self::appendNote($cheque->note, $note ?: 'Reopened'),
            'edit_id'           => auth('admin')->id(),
            'edit_at'           => now(),
        ])->save();

        return [true, 'Cheque reopened.'];
    }

    /** The payment was removed by hand after a bounce; stop asking. */
    public static function settled(Cheque $cheque): array
    {
        if (!$cheque->awaiting_reversal) {
            return [false, 'That cheque is not waiting for anything.'];
        }

        $cheque->forceFill([
            'awaiting_reversal' => false,
            'note'              => self::appendNote($cheque->note, 'Payment removed by hand on ' . now()->format('d M Y')),
            'edit_id'           => auth('admin')->id(),
            'edit_at'           => now(),
        ])->save();

        return [true, 'Noted — the register will stop asking.'];
    }

    // ------------------------------------------------------------------ reading

    /** Are the tables there yet? Cached, because this runs on every cash save. */
    public static function installed(): bool
    {
        static $installed = null;

        return $installed ??= Schema::hasTable('cheques')
            && Schema::hasColumn('payment_methods', 'accepts_cheque');
    }

    public static function forPayment(int $moduleId, int $rowId): ?Cheque
    {
        return Cheque::where('module_id', $moduleId)->where('module_invoice_id', $rowId)
            ->orderBy('id')->first();
    }

    /** Can this payment method carry a cheque at all? */
    public static function accepts(?int $paymentMethodId): bool
    {
        if (!$paymentMethodId) {
            return false;
        }

        return (bool) PaymentMethod::whereKey($paymentMethodId)->value('accepts_cheque');
    }

    /** The ids a form's javascript needs to show or hide the block. */
    public static function acceptingMethodIds(): array
    {
        return PaymentMethod::where('accepts_cheque', 1)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** What is still waiting on the bank, for the dashboard and the register. */
    public static function summary(): array
    {
        $rows = Cheque::query()
            ->selectRaw('direction, status, COUNT(*) AS rows_count, COALESCE(SUM(amount), 0) AS total')
            ->groupBy('direction', 'status')->get();

        $pick = fn (string $direction, array $statuses) => [
            'count'  => (int) $rows->whereIn('status', $statuses)->where('direction', $direction)->sum('rows_count'),
            'amount' => round((float) $rows->whereIn('status', $statuses)->where('direction', $direction)->sum('total'), 2),
        ];

        return [
            'incoming_open'     => $pick('in', Cheque::OPEN),
            'outgoing_open'     => $pick('out', Cheque::OPEN),
            'bounced'           => $pick('in', [Cheque::BOUNCED]),
            'awaiting_reversal' => Cheque::awaitingReversal()->count(),
        ];
    }

    // ------------------------------------------------------------------ private

    private static function partyOf(TransactionHistory $row): array
    {
        $type = CashJournal::PARTY[(int) $row->module_id] ?? null;

        return $type && $row->client_id ? [$type, (int) $row->client_id] : [null, null];
    }

    /** A cheque with no number or no date is not a record of anything. */
    private static function assertUsable(Request $request): void
    {
        $messages = [];

        if (trim((string) $request->cheque_no) === '') {
            $messages['cheque_no'] = 'Enter the cheque number, or untick "paid by cheque".';
        }

        if (!$request->cheque_date || !strtotime((string) $request->cheque_date)) {
            $messages['cheque_date'] = 'Enter the date written on the cheque.';
        }

        if ($messages) {
            throw ValidationException::withMessages($messages);
        }
    }

    /**
     * The same cheque number twice on one account, both still live, is a
     * mistake every time — usually a form submitted twice.
     */
    private static function assertNotDuplicate(Request $request, ?int $accountId, ?int $exceptId): void
    {
        $clash = Cheque::where('cheque_no', trim((string) $request->cheque_no))
            ->when($accountId, fn ($q) => $q->where('account_id', $accountId))
            ->whereIn('status', Cheque::OPEN)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->first();

        if ($clash) {
            throw ValidationException::withMessages([
                'cheque_no' => 'Cheque ' . $clash->cheque_no . ' is already recorded against this account and is still '
                    . strtolower($clash->status) . '.',
            ]);
        }
    }

    private static function appendNote(?string $existing, ?string $addition): ?string
    {
        $addition = trim((string) $addition);

        if ($addition === '') {
            return $existing;
        }

        return mb_substr(trim(($existing ? $existing . ' | ' : '') . $addition), 0, 500);
    }

    private static function past(string $action): string
    {
        return ['deposit' => 'deposited', 'clear' => 'cleared', 'bounce' => 'bounced',
            'cancel' => 'cancelled', 'reopen' => 'reopened'][$action] ?? $action . 'ed';
    }
}
