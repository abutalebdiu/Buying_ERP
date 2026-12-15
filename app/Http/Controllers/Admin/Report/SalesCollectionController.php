<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\OrderSummary;
use App\Models\Order\Order;
use App\Models\User;
use App\Traits\AjaxTable;
use Illuminate\Http\Request;

/**
 * Per invoice: what was billed, what came in, what was withheld or adjusted and
 * what is still due.
 */
class SalesCollectionController extends Controller
{
    use AjaxTable;

    /** Summary key => column heading, in display order. */
    public const COLUMNS = [
        'base'     => 'Base',
        'ait'      => 'AIT',
        'vat'      => 'VAT',
        'total'    => 'Bill Total',
        'returned' => 'Return',
        'cash'     => 'Cash / Bank',
        'advance'  => 'Advance',
        'vat_cut'  => 'VAT Deducted',
        'ait_cut'  => 'AIT Deducted',
        'other'    => 'Other Less',
        'adjusted' => 'Due Pay / Settlement',
        'refunded' => 'Refunded',
        'due'      => 'Due',
    ];

    public function index(Request $request)
    {
        $query = Order::countedAsSales()
            ->with(array_merge(OrderSummary::WITH, ['customer:id,name,company_name']))
            ->orderBy('date')->orderBy('id');

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        if (in_array($request->status, ['Unpaid', 'Partial', 'Paid'], true)) {
            $query->where('payment_status', $request->status);
        } elseif ($request->status === 'Due') {
            $query->where('order_due', '>', 0.009);
        }

        if ($request->status === 'Challan') {
            // Tax was withheld but its certificate has not arrived.
            $query->whereHas('orderpayments', fn ($q) => $q->where(fn ($w) => $w
                ->where(fn ($v) => $v->where('vat_deducted_amount', '>', 0)->where(fn ($c) => $c->whereNull('vat_challan_no')->orWhere('vat_challan_no', '')))
                ->orWhere(fn ($v) => $v->where('ait_deducted_amount', '>', 0)->where(fn ($c) => $c->whereNull('ait_challan_no')->orWhere('ait_challan_no', '')))));
        }

        $this->applySearch($request, $query, ['invoice_no', 'oid', 'po_number', 'customer.company_name']);
        $this->applyDateRange($request, $query, 'date');

        // Totals cover every matching invoice, not only the page shown.
        $totals = array_fill_keys(array_keys(self::COLUMNS), 0.0);

        foreach ((clone $query)->take(static::$exportCap)->get() as $order) {
            $summary = OrderSummary::of($order);

            foreach ($totals as $key => $value) {
                $totals[$key] = round($value + $summary[$key], 2);
            }
        }

        if ($request->has('pdf') || $request->has('excel')) {
            $columns = [
                'SL'       => null,
                'Date'     => 'date',
                'Invoice'  => fn ($o) => $o->invoice_no ?: $o->oid,
                'Customer' => fn ($o) => $o->customer?->company_name ?: $o->customer?->name,
            ];

            foreach (self::COLUMNS as $key => $heading) {
                $columns[$heading] = fn ($o) => number_format(OrderSummary::of($o)[$key], 2);
            }

            $columns['Status'] = 'payment_status';

            $footer = ['Customer' => 'Total'];

            foreach (self::COLUMNS as $key => $heading) {
                $footer[$heading] = number_format($totals[$key], 2);
            }

            // The shared list layout, given the totals row as well.
            static::$pdfRecordsAs = 'orders';
            static::$pdfExtra     = ['footer' => $footer];

            if ($file = $this->exportResponse($request, clone $query, $columns, 'Sales Collection Report', [], 'report.list_pdf', $footer)) {
                return $file;
            }
        }

        $data = [
            'orders'  => $this->paginateFor($request, $query),
            'totals'  => $totals,
            'columns' => self::COLUMNS,
        ];

        if ($response = $this->ajaxTable($request, 'report.collection.table', $data)) {
            return $response;
        }

        $data['customers'] = User::where('type', 'customer')->orderBy('company_name')->get(['id', 'name', 'company_name']);

        return view('report.collection.index', $data);
    }
}
