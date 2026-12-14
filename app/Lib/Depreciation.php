<?php

namespace App\Lib;

use App\Models\Account\Account;
use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fixed assets losing value — Step 7 of docs/accounting-plan.md.
 *
 * Two methods, both charged for whole months:
 *
 *   Straight line     — the cost less the salvage value, spread evenly over
 *                       the useful life;
 *   Reducing balance  — a percentage a year of what is left after everything
 *                       charged so far.
 *
 * An asset is never depreciated below its salvage value, and a period already
 * charged is never charged again: `depreciation_runs` has a unique key on the
 * asset and the period end, and `assets.depreciated_to` says how far it has
 * got. Each charge posts `Dr 6410 Depreciation / Cr 1290 Accumulated
 * Depreciation`.
 */
class Depreciation
{
    public const STRAIGHT  = 'Straight Line';
    public const REDUCING  = 'Reducing Balance';
    public const SOURCE    = 'depreciation';
    public const DISPOSAL  = 'asset.disposal';

    /**
     * Whether the asset's cost has reached the books: paid from an account, or brought in by the owner.
     *
     * Depreciating or disposing of one that has not would credit an account that was never debited.
     * Same rule as `Asset::inBooks()`, for the plain rows this class reads.
     */
    public static function inBooks(object $asset): bool
    {
        return (bool) ($asset->funded_by_capital ?? false) || !empty($asset->account_id);
    }

    /** What one asset would be charged for the months up to a date. */
    public static function dueFor(object $asset, string $upTo): array
    {
        $upTo   = substr($upTo, 0, 10);
        $method = $asset->depreciation_method ?: 'None';

        if (!self::inBooks($asset)) {
            return ['months' => 0, 'amount' => 0.0, 'from' => null, 'to' => $upTo, 'why' => 'not in the books yet'];
        }

        if ($method === 'None' || $asset->disposed_at) {
            return ['months' => 0, 'amount' => 0.0, 'from' => null, 'to' => $upTo, 'why' => 'not depreciated'];
        }

        $bought = substr((string) ($asset->purchase_date ?: $asset->created_at), 0, 10);
        $start  = $asset->depreciated_to
            ? date('Y-m-d', strtotime($asset->depreciated_to . ' +1 day'))
            : $bought;

        if (!$bought || $start > $upTo) {
            return ['months' => 0, 'amount' => 0.0, 'from' => $start, 'to' => $upTo, 'why' => 'nothing due yet'];
        }

        // Whole months only; a part month waits for the rest of itself.
        $months = self::wholeMonths($start, $upTo);

        if ($months < 1) {
            return ['months' => 0, 'amount' => 0.0, 'from' => $start, 'to' => $upTo, 'why' => 'less than a month'];
        }

        $cost     = round((float) $asset->price * max(1, (float) ($asset->qty ?: 1)), 2);
        $salvage  = round((float) $asset->salvage_value, 2);
        $charged  = round((float) $asset->accumulated_depreciation, 2);
        $writable = round($cost - $salvage - $charged, 2);

        if ($writable <= 0) {
            return ['months' => 0, 'amount' => 0.0, 'from' => $start, 'to' => $upTo, 'why' => 'fully depreciated'];
        }

        if ($method === self::STRAIGHT) {
            $life = max(1, (int) ($asset->useful_life ?: 1));
            $perMonth = round(($cost - $salvage) / ($life * 12), 4);
        } else {
            $rate = max(0, (float) $asset->rate) / 100;
            $perMonth = round(($cost - $charged) * $rate / 12, 4);
        }

        // Never past the salvage value, however many months are owed.
        $amount = round(min($perMonth * $months, $writable), 2);
        $end    = date('Y-m-t', strtotime($start . ' +' . ($months - 1) . ' months'));

        return [
            'months' => $months,
            'amount' => $amount,
            'from'   => $start,
            'to'     => $end,
            'why'    => $amount > 0 ? 'due' : 'nothing left to write off',
        ];
    }

    /** Charge every asset that owes something, in one transaction. */
    public static function run(string $upTo, ?int $assetId = null): array
    {
        $upTo    = substr($upTo, 0, 10);
        $charged = [];

        FinancialYears::guard($upTo);

        DB::transaction(function () use ($upTo, $assetId, &$charged) {
            $assets = DB::table('assets')->whereNull('disposed_at')
                ->when($assetId, fn ($q) => $q->where('id', $assetId))
                ->when(!$assetId, fn ($q) => $q->where('depreciation_method', '!=', 'None'))
                ->orderBy('id')->get();

            foreach ($assets as $asset) {
                $due = self::dueFor($asset, $upTo);

                if ($due['amount'] <= 0) {
                    continue;
                }

                $exists = DB::table('depreciation_runs')
                    ->where('asset_id', $asset->id)->where('to_date', $due['to'])->exists();

                if ($exists) {
                    continue;
                }

                $runId = DB::table('depreciation_runs')->insertGetId([
                    'asset_id'   => $asset->id,
                    'from_date'  => $due['from'],
                    'to_date'    => $due['to'],
                    'amount'     => $due['amount'],
                    'note'       => $due['months'] . ' month(s), ' . $asset->depreciation_method,
                    'entry_id'   => auth('admin')->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                Journal::post(self::SOURCE, $runId, [
                    'date'      => $due['to'],
                    'narration' => 'Depreciation — ' . $asset->title,
                    'lines'     => [
                        ['account' => ChartOfAccounts::DEPRECIATION, 'debit' => $due['amount']],
                        ['account' => ChartOfAccounts::ACCUM_DEPRECIATION, 'credit' => $due['amount']],
                    ],
                ]);

                DB::table('assets')->where('id', $asset->id)->update([
                    'accumulated_depreciation' => round((float) $asset->accumulated_depreciation + $due['amount'], 2),
                    'depreciated_to'           => $due['to'],
                    'updated_at'               => now(),
                ]);

                $charged[] = ['asset' => $asset->title, 'amount' => $due['amount'], 'to' => $due['to']];
            }
        });

        return $charged;
    }

    /**
     * Sell or write off an asset.
     *
     * The cost and everything charged against it leave the books; whatever is
     * received against whatever is left is a gain or a loss. Money received into an
     * account is a cash book row of its own (module 39), so the account's balance
     * sees it; this entry then takes the asset account's side of that row back out.
     */
    public static function dispose(int $assetId, string $date, float $received, ?int $accountId = null): array
    {
        $asset = DB::table('assets')->where('id', $assetId)->first();

        if (!$asset) {
            throw ValidationException::withMessages(['asset' => 'That asset does not exist.']);
        }

        if ($asset->disposed_at) {
            throw ValidationException::withMessages(['asset' => 'This asset has already been disposed of.']);
        }

        if (!self::inBooks($asset)) {
            throw ValidationException::withMessages(['asset' => 'This asset is not in the books yet, so there is no cost to take out. Say how it was paid for first.']);
        }

        FinancialYears::guard($date);

        if ($received > 0 && $accountId && !Account::whereKey($accountId)->exists()) {
            throw ValidationException::withMessages(['account_id' => 'That account does not exist.']);
        }

        $model   = \App\Models\Report\Asset::findOrFail($assetId);
        $cost    = $model->cost();
        $charged = round((float) $asset->accumulated_depreciation, 2);
        $written = round($cost - $charged, 2);
        $gain    = round($received - $written, 2);

        $assetAccount = $model->ledgerAccountId();

        // Received into an account: the cash row credits the asset account, so this entry debits it
        // for the same amount and the two net to "money in, asset out". Not into an account, it is owed.
        $intoAccount = $received > 0 && $accountId;

        $lines = [
            ['account' => ChartOfAccounts::ACCUM_DEPRECIATION, 'debit' => $charged],
            ['account' => $assetAccount, 'credit' => $cost],
        ];

        if ($received > 0) {
            $lines[] = ['account' => $intoAccount ? $assetAccount : ChartOfAccounts::RECEIVABLE, 'debit' => $received];
        }

        // Selling for more than it was worth on the books is a gain, for less
        // a loss. Each has its own account so neither hides in with something
        // that means something different.
        if ($gain > 0) {
            $lines[] = ['account' => ChartOfAccounts::DISPOSAL_GAIN, 'credit' => $gain];
        } elseif ($gain < 0) {
            $lines[] = ['account' => ChartOfAccounts::DISPOSAL_LOSS, 'debit' => -$gain];
        }

        DB::transaction(function () use ($assetId, $date, $received, $lines, $asset, $accountId, $intoAccount) {
            // Two people disposing of the same asset at once: the second sees it already gone.
            $fresh = DB::table('assets')->where('id', $assetId)->lockForUpdate()->first();

            if ($fresh->disposed_at) {
                throw ValidationException::withMessages(['asset' => 'This asset has already been disposed of.']);
            }

            $account = $intoAccount ? Account::findOrFail($accountId) : null;

            DB::table('assets')->where('id', $assetId)->update([
                'disposed_at'                => $date,
                'disposal_amount'            => $received,
                'disposal_account_id'        => $account?->id,
                'disposal_payment_method_id' => $account?->payment_method_id,
                'updated_at'                 => now(),
            ]);

            if ($account) {
                PaymentLedger::sync(39, $assetId, 'AST-SALE-' . $assetId, 'credit', $received, [
                    'date'              => $date,
                    'account_id'        => $account->id,
                    'payment_method_id' => $account->payment_method_id,
                    'client_id'         => null,
                    'note'              => 'Sale of ' . $asset->title,
                ], false);
                PaymentLedger::syncAccounts([$account->id]);
            }

            Journal::post(self::DISPOSAL, $assetId, [
                'date'      => $date,
                'narration' => 'Disposal of ' . $asset->title,
                'lines'     => $lines,
            ]);
        });

        return ['cost' => $cost, 'charged' => $charged, 'written_down' => $written, 'received' => $received, 'gain' => $gain];
    }
    /**
     * How many whole months, starting at $from, end on or before $to.
     *
     * Counted with real calendar arithmetic rather than an average month
     * length, because February and a 31-day month must both come out right.
     */
    private static function wholeMonths(string $from, string $to): int
    {
        $start = new \DateTimeImmutable(date('Y-m-01', strtotime($from)));
        $limit = new \DateTimeImmutable(substr($to, 0, 10));
        $months = 0;

        while ($months < 1200) {
            $monthEnd = $start->modify('+' . $months . ' months')->modify('last day of this month');

            if ($monthEnd > $limit) {
                break;
            }

            $months++;
        }

        return $months;
    }
}
