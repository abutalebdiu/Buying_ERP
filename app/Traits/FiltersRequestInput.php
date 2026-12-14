<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Keeps a posted form from writing columns the screen never showed.
 *
 * Every model in this project declares `protected $guarded = []`, so
 * `Model::create($request->all())` and `$model->update($request->all())` write
 * ANY posted field whose name happens to match a column. A crafted form could
 * therefore set `status`, `entry_id`, `paid_amount` or `deleted_at` on a record
 * it was only meant to edit two fields of.
 *
 * That is not theoretical. Posting `status=Deleted` to the deposit form hid the
 * deposit from its own list while its ledger row kept crediting the account —
 * money on the books with nothing visible behind it.
 *
 * The fix that fits this codebase is a filter at the boundary rather than 79
 * hand-written column lists: the controllers overwhelmingly call
 *
 *     Model::create(array_merge($request->all(), ['entry_id' => …, 'status' => …]))
 *
 * and the explicit second array is merged AFTER, so it still wins. Swapping the
 * first argument for safeInput() removes the dangerous keys and changes nothing
 * else about what gets saved.
 *
 *     Model::create(array_merge($this->safeInput($request), ['entry_id' => …]))
 *
 * Columns below are ones NO admin form offers as an input — verified by grepping
 * every blade for `name="…"`. `status` is in the list because only five screens
 * genuinely offer it; those pass it back explicitly:
 *
 *     $this->safeInput($request, ['status'])
 */
trait FiltersRequestInput
{
    /**
     * Columns a posted form must never set.
     *
     * Audit trail and ownership, generated document numbers, and the derived
     * money columns the application recalculates for itself.
     */
    public const NEVER_FROM_FORM = [
        // primary key
        'id',

        // audit trail — set from the session, never from the page
        'entry_id', 'edit_id', 'edit_at',
        'deleted_id', 'deleted_at',
        'approved_id', 'approved_at', 'approval_status',
        'created_at', 'updated_at',

        // lifecycle. Only five screens offer it; they opt back in.
        'status',

        // generated document / transaction numbers
        'tnx_no', 'txt_no',

        // derived money, recalculated by the application
        'paid_amount', 'order_due', 'customer_due', 'supplier_due', 'previous_due',
        'main_balance', 'used_amount', 'pre_balance', 'per_balance',

        // auth
        'password', 'remember_token',
    ];

    /**
     * The request's input with the columns above removed.
     *
     * @param  array<int, string>  $allow  columns to let through after all —
     *                                     for the few screens that really do
     *                                     offer them as inputs.
     */
    protected function safeInput(Request $request, array $allow = []): array
    {
        $strip = array_diff(self::NEVER_FROM_FORM, $allow);

        return Arr::except($request->all(), $strip);
    }

    /**
     * The same filter over `except()` input, for the call sites that already
     * exclude a file or token field of their own.
     *
     * @param  array<int, string>  $except
     * @param  array<int, string>  $allow
     */
    protected function safeExcept(Request $request, array $except, array $allow = []): array
    {
        $strip = array_merge(array_diff(self::NEVER_FROM_FORM, $allow), $except);

        return Arr::except($request->all(), $strip);
    }
}
