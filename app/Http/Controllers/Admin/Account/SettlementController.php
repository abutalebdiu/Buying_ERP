<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Lib\CustomerBalance;
use App\Lib\PaymentLedger;
use App\Lib\SupplierBalance;
use App\Models\Account\Settlement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Settlements: money that clears a customer's or supplier's balance without an
 * invoice.
 *
 *   Plus   money comes into the account
 *   Minus  money goes out of the account
 *
 * For a customer, Plus is the normal direction (they pay what they owe) and
 * Minus pays their credit back. For a supplier it is the reverse. A settlement
 * may only move a balance towards zero.
 */
abstract class SettlementController extends Controller
{
    use \App\Traits\AjaxTable;

    /** 'customer' or 'supplier' — users.type */
    abstract protected function party(): string;

    /** transaction_histories.module_id */
    abstract protected function moduleId(): int;

    private function userType(): string
    {
        return ucfirst($this->party());
    }

    private function routePrefix(): string
    {
        return 'admin.' . $this->party() . 'settlement';
    }

    /** The direction that pays off what is normally owed. */
    private function settlingType(): string
    {
        return $this->party() === 'customer' ? 'Plus' : 'Minus';
    }

    private function typeLabels(): array
    {
        return $this->party() === 'customer'
            ? ['Plus' => 'Received from customer', 'Minus' => 'Paid to customer']
            : ['Minus' => 'Paid to supplier', 'Plus' => 'Received from supplier'];
    }

    /** What is owed in the normal direction; negative when the other side is owed. */
    private function balanceOf(User $user): float
    {
        return round((float) ($this->party() === 'customer' ? $user->receivable($user->id) : $user->payable($user->id)), 2);
    }

    protected function exportColumns(): array
    {
        $labels = $this->typeLabels();

        return [
            'SL'               => null,
            'Tnx No'           => 'tnx_no',
            'Date'             => 'date',
            $this->userType()  => fn ($s) => $s->user?->company_name ?: $s->user?->name,
            'Type'             => fn ($s) => $labels[$s->type ?? ''] ?? $s->type,
            'Amount'           => fn ($s) => number_format($s->amount, 2),
            'Payment Method'   => 'paymentmethod.name',
            'Account'          => 'account.title',
            'Note'             => 'note',
            'Entry By'         => 'entryuser.name',
        ];
    }

    private function query()
    {
        return Settlement::query()->where('user_type', $this->userType());
    }

    private function shared(): array
    {
        return [
            'party'  => $this->party(),
            'label'  => $this->userType(),
            'prefix' => $this->routePrefix(),
            'types'  => $this->typeLabels(),
        ];
    }

    public function index(Request $request)
    {
        $query = $this->query()
            ->with(['user:id,name,company_name', 'paymentmethod:id,name', 'account:id,title', 'entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['tnx_no', 'note', 'user.name', 'user.company_name']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), $this->userType() . ' Settlement List')) {
            return $file;
        }

        $data = $this->shared();
        $data['totals'] = [
            'Plus'  => (float) (clone $query)->reorder()->where('type', 'Plus')->sum('amount'),
            'Minus' => (float) (clone $query)->reorder()->where('type', 'Minus')->sum('amount'),
        ];
        $data['settlements'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.accounts.settlements.inc.table', $data)) {
            return $response;
        }

        return view('admin.accounts.settlements.view', $data);
    }

    public function create(Request $request)
    {
        return $this->form(new Settlement(['user_id' => $request->user_id]));
    }

    public function edit(Settlement $settlement)
    {
        return $this->form($this->own($settlement));
    }

    private function form(Settlement $settlement)
    {
        $users = User::where('type', $this->party())->orderByRaw("COALESCE(NULLIF(company_name, ''), name)")
            ->get(['id', 'name', 'company_name']);

        // One batch of queries for every balance in the dropdown.
        $balances = $this->party() === 'customer'
            ? User::receivableMapFor($users->pluck('id')->all())['receivable']
            : User::payableMapFor($users->pluck('id')->all());

        return view('admin.accounts.settlements.form', $this->shared() + compact('settlement', 'users', 'balances'));
    }

    public function store(Request $request)
    {
        $this->validateForm($request);

        DB::transaction(function () use ($request) {
            $this->save(new Settlement(['user_type' => $this->userType(), 'entry_id' => auth('admin')->id()]), $request);
        });

        return to_route($this->routePrefix() . '.index')
            ->withNotify([['success', 'Settlement successfully Added']]);
    }

    public function update(Request $request, Settlement $settlement)
    {
        $this->own($settlement);
        $this->validateForm($request);

        DB::transaction(function () use ($request, $settlement) {
            $settlement->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($settlement, $request);
        });

        return to_route($this->routePrefix() . '.index')
            ->withNotify([['success', 'Settlement successfully Updated']]);
    }

    public function destroy(Settlement $settlement)
    {
        $this->own($settlement);

        DB::transaction(function () use ($settlement) {
            $userId    = (int) $settlement->user_id;
            $uncovered = $this->uncovered($userId);

            // The model recalculates the order or purchase dues on delete.
            $settlement->delete();

            PaymentLedger::sync($this->moduleId(), $settlement->id, $settlement->tnx_no, 'credit', 0, []);
            PaymentLedger::syncAccounts([$settlement->account_id]);

            $this->assertStillCovered($userId, $uncovered);
        });

        return back()->withNotify([['success', 'Settlement deleted successfully']]);
    }

    /** A customer's settlement is not reachable through the supplier screen, or the reverse. */
    private function own(Settlement $settlement): Settlement
    {
        abort_unless($settlement->user_type === $this->userType(), 404);

        return $settlement;
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'user_id'           => ['required', Rule::exists('users', 'id')->where('type', $this->party())],
            'type'              => 'required|in:Plus,Minus',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => ['required', Rule::exists('accounts', 'id')->where('payment_method_id', $request->payment_method_id)],
            'amount'            => 'required|numeric|gt:0',
            'date'              => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'              => 'nullable|string|max:1000',
        ], [], ['user_id' => $this->party(), 'payment_method_id' => 'payment method', 'account_id' => 'account']);
    }

    private function save(Settlement $settlement, Request $request): void
    {
        // Locked so two submits cannot both settle the same balance.
        $user   = User::lockForUpdate()->findOrFail($request->user_id);
        $amount = round((float) $request->amount, 2);

        $this->checkLimit($settlement, $user, $request->type, $amount);

        $previousUser    = $settlement->exists ? (int) $settlement->user_id : (int) $user->id;
        $previousAccount = $settlement->account_id;
        $uncovered       = $this->uncovered($previousUser);

        $settlement->fill([
            'user_id'           => $user->id,
            'type'              => $request->type,
            'payment_method_id' => $request->payment_method_id,
            'account_id'        => $request->account_id,
            'amount'            => $amount,
            'date'              => $request->date,
            'note'              => $request->note,
        ])->save();

        if (!$settlement->tnx_no) {
            $settlement->tnx_no = ($this->party() === 'customer' ? 'CSTM000' : 'SSTM000') . $settlement->id;
            $settlement->save();
        }

        PaymentLedger::sync(
            $this->moduleId(),
            $settlement->id,
            $settlement->tnx_no,
            $settlement->type === 'Plus' ? 'credit' : 'debit',
            $amount,
            [
                'date'              => $settlement->date,
                'account_id'        => $settlement->account_id,
                'payment_method_id' => $settlement->payment_method_id,
                'client_id'         => $settlement->user_id,
                'note'              => $settlement->note,
            ]
        );
        PaymentLedger::syncAccounts([$previousAccount]);

        $this->assertStillCovered($previousUser, $uncovered);
    }

    private function checkLimit(Settlement $settlement, User $user, string $type, float $amount): void
    {
        $same = $settlement->exists && (int) $settlement->user_id === (int) $user->id;

        // Correcting a figure downwards is always allowed.
        if ($same && $settlement->type === $type && $amount <= $settlement->amount + 0.009) {
            return;
        }

        // The balance as it would stand without this settlement.
        $balance = $this->balanceOf($user);

        if ($same) {
            $balance += $settlement->type === $this->settlingType() ? $settlement->amount : -$settlement->amount;
        }

        $limit = round(max(0, $type === $this->settlingType() ? $balance : -$balance), 2);

        if ($amount > $limit + 0.009) {
            $label = strtolower($this->typeLabels()[$type]);

            throw ValidationException::withMessages([
                'amount' => $limit <= 0
                    ? "Nothing can be {$label}: there is no balance in that direction."
                    : 'At most ' . number_format($limit, 2) . " can be {$label}.",
            ]);
        }
    }

    private function balanceClass(): string
    {
        return $this->party() === 'customer' ? CustomerBalance::class : SupplierBalance::class;
    }

    /** Money already handed back that nothing paid accounts for. */
    private function uncovered(int $userId): array
    {
        return $this->balanceClass()::uncoveredRefunds($userId);
    }

    private function assertStillCovered(int $userId, array $before): void
    {
        $this->balanceClass()::assertRefundsStillCovered($userId, $before);
    }
}
