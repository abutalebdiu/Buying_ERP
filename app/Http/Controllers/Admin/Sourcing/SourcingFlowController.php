<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Lib\Audit;
use App\Models\Sourcing\ComparativeStatement;
use App\Models\Sourcing\FactoryPo;
use App\Models\Sourcing\RfqQuote;
use App\Support\Sourcing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The steps of sourcing that are not a plain form (design 7.6):
 * approving a comparative statement (maker-checker), turning the chosen quote into a draft
 * factory PO, and moving a factory PO from draft to issued, closed or cancelled.
 */
class SourcingFlowController extends Controller
{
    public function approveStatement(ComparativeStatement $statement)
    {
        if ($statement->approved_at) {
            return back()->withNotify([['info', __('This comparative statement is already approved.')]]);
        }
        if ((int) $statement->entry_id === (int) auth('admin')->id()) {
            return back()->withNotify([['error', __('Someone other than the person who made this comparative statement has to approve it.')]]);
        }
        $quote = RfqQuote::find($statement->selected_quote_id);
        if (! $quote || (int) $quote->rfq_id !== (int) $statement->rfq_id) {
            return back()->withNotify([['error', __('The chosen quote is no longer on this RFQ. Choose a quote again.')]]);
        }
        if ($quote->valid_until && $quote->valid_until < now()->toDateString()) {
            return back()->withNotify([['error', __('The chosen quote has expired. Ask the factory to confirm its price again.')]]);
        }

        $statement->forceFill(['approved_by' => auth('admin')->id(), 'approved_at' => now(), 'edit_id' => auth('admin')->id()])->save();
        Audit::record('updated', $statement, ['approved_at' => null], ['approved_at' => (string) $statement->approved_at, 'approved_by' => auth('admin')->id()]);

        return back()->withNotify([['success', __('Comparative statement approved. The chosen factory can now get its PO.')]]);
    }

    /** A draft PO from an approved choice: the RFQ's order, the chosen factory and its price. */
    public function makePo(ComparativeStatement $statement)
    {
        $rfq = $statement->rfq;
        $quote = RfqQuote::find($statement->selected_quote_id);
        $error = match (true) {
            ! $statement->approved_at => __('Approve the comparative statement first.'),
            ! $rfq || ! $rfq->order_id => __('This RFQ is not for an order yet. Link the RFQ to a confirmed order first.'),
            ! $quote => __('The chosen quote is no longer on this RFQ.'),
            default => null,
        };
        if (! $error) {
            $status = DB::table('orders')->where('id', $rfq->order_id)->value('order_status') ?: 'Draft';
            if (! in_array($status, Sourcing::SOURCING_ORDER_STATUSES, true)) {
                $error = __('This order is :status. Sourcing starts once the order is confirmed and stops when it ships, closes or is cancelled.', ['status' => strtolower(__($status))]);
            }
        }
        if (! $error && ($existing = FactoryPo::where('rfq_quote_id', $quote->id)->where('stage', '!=', 'cancelled')->first())) {
            return redirect()->route('admin.factorypo.show', $existing->id)->withNotify([['info', __('PO :code was already made from this quote.', ['code' => $existing->code])]]);
        }

        $lines = [];
        if (! $error) {
            foreach (DB::table('order_details')->where('order_id', $rfq->order_id)->where('style_id', $rfq->style_id)->whereNull('deleted_at')->orderBy('id')->get(['id', 'qty']) as $line) {
                $open = round((float) $line->qty - Sourcing::lineOnPos($line->id), 3);
                if ($open >= 1) {
                    $lines[] = ['order_detail_id' => $line->id, 'qty' => $open, 'price' => $quote->price];
                }
            }
            if (! $lines) {
                $error = __('Every line of this style on the order is already on a factory PO.');
            }
        }
        if ($error) {
            return back()->withNotify([['error', $error]]);
        }

        $po = DB::transaction(function () use ($rfq, $quote, $lines) {
            $po = FactoryPo::create([
                'code' => self::nextCode(), 'order_id' => $rfq->order_id, 'factory_id' => $quote->factory_id, 'rfq_quote_id' => $quote->id,
                'po_date' => now()->toDateString(), 'ship_on' => now()->addDays(max((int) $quote->lead_days, 1))->toDateString(),
                'currency_id' => $quote->currency_id, 'exchange_rate' => $quote->exchange_rate, 'stage' => 'draft',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            foreach ($lines as $line) {
                $po->lines()->create($line);
            }
            Audit::record('created', $po, [], ['from_quote' => $quote->id, 'lines' => count($lines)]);

            return $po;
        });

        return redirect()->route('admin.factorypo.show', $po->id)->withNotify([['success', __('Draft PO :code made from the chosen quote. Check it, then issue it.', ['code' => $po->code])]]);
    }

    public function moveStage(Request $request, FactoryPo $po)
    {
        $from = $po->stage ?: 'draft';
        $data = $request->validate([
            'to' => ['required', Rule::in(Sourcing::STAGES[$from] ?? [])],
            'reason' => ['nullable', 'required_if:to,cancelled', 'string', 'max:500'],
        ], [
            'to.in' => __('A :from factory PO cannot move to that step.', ['from' => __(Sourcing::STAGE_LABELS[$from] ?? $from)]),
            'reason.required_if' => __('Say why the PO is cancelled.'),
        ]);

        if ($data['to'] === 'issued') {
            if (! DB::table('factory_po_lines')->where('factory_po_id', $po->id)->exists()) {
                return back()->withNotify([['error', __('Add at least one line before issuing the PO.')]]);
            }
            $status = DB::table('orders')->where('id', $po->order_id)->value('order_status') ?: 'Draft';
            if (! in_array($status, Sourcing::SOURCING_ORDER_STATUSES, true)) {
                return back()->withNotify([['error', __('This order is :status, so the PO cannot be issued.', ['status' => strtolower(__($status))])]]);
            }
        }

        $change = ['stage' => $data['to'], 'edit_id' => auth('admin')->id()];
        if ($data['to'] === 'issued') {
            $change += ['issued_by' => auth('admin')->id(), 'issued_at' => now()];
        }
        $po->forceFill($change)->save();
        Audit::record('updated', $po, ['stage' => $from], ['stage' => $data['to'], 'reason' => $data['reason'] ?? null]);

        return back()->withNotify([['success', __('PO :code is now :stage.', ['code' => $po->code, 'stage' => strtolower(__(Sourcing::STAGE_LABELS[$data['to']]))])]]);
    }

    /** FPO-2026-0001: the year and a running number. */
    public static function nextCode(): string
    {
        $prefix = 'FPO-' . now()->year . '-';
        $last = DB::table('factory_pos')->where('code', 'like', $prefix . '%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
