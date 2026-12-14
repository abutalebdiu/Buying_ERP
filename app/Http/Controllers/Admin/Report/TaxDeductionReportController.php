<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Account\TaxDeduction;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * VAT / AIT deducted at source, for filing.
 *
 *   Receivable (sales)  — customers withheld this from our invoices and deposited
 *                         it for us. VAT is adjusted against VAT payable on the
 *                         strength of a Mushak 6.6; AIT is claimed against annual
 *                         income tax on the strength of the treasury challan.
 *
 *   Payable (purchase)  — we withheld this while paying suppliers and owe it to
 *                         the government.
 *
 * Both sides are listed with their challan numbers, because a deduction without
 * one cannot be claimed — the report flags those rather than letting them pass
 * quietly into a return.
 */
class TaxDeductionReportController extends Controller
{
    use ProcessByDate, PrintTrait;

    public $from;
    public $to;

    protected function resolveRange(Request $request): void
    {
        [$this->from, $this->to] = $this->processByDateRange($request);
    }

    public function taxdeduction(Request $request)
    {
        $this->resolveRange($request);

        $data = $this->build($request);
        $data['range_date'] = $this->from . 'to' . $this->to;

        if (isset($request->print_type) && $request->print_type != '') {
            return $this->print($request, 'taxdeduction', $data);
        }

        return view('report.taxdeduction.index', $data);
    }

    protected function build(Request $request): array
    {
        $direction = in_array($request->direction, ['sales', 'purchase'], true)
            ? $request->direction
            : 'sales';

        $rows = TaxDeduction::query()
            ->settled()
            ->where('direction', $direction)
            ->whereBetween('date', [substr($this->from, 0, 10), substr($this->to, 0, 10)])
            ->when($request->tax_type, fn ($q) => $q->where('tax_type', $request->tax_type))
            ->when($request->party_id, fn ($q) => $q->where('party_id', $request->party_id))
            ->with(['party:id,name,company_name', 'account:id,title', 'entryuser:id,name'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $missingChallan = $rows->filter(fn ($r) => blank($r->challan_no));

        return [
            'direction'      => $direction,
            'rows'           => $rows,
            'vatTotal'       => (float) $rows->where('tax_type', 'VAT')->sum('amount'),
            'aitTotal'       => (float) $rows->where('tax_type', 'AIT')->sum('amount'),
            'grandTotal'     => (float) $rows->sum('amount'),
            'missingChallan' => $missingChallan,
            'from'           => substr($this->from, 0, 10),
            'to'             => substr($this->to, 0, 10),
            'parties'        => TaxDeduction::settled()->where('direction', $direction)
                ->with('party:id,name,company_name')
                ->get()
                ->pluck('party')
                ->filter()
                ->unique('id')
                ->values(),
        ];
    }
}
