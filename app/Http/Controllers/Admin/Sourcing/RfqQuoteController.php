<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\RfqQuoteRequest;
use App\Models\Sourcing\RfqQuote;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * RFQ Quotes — made by `php artisan erp:make-crud rfq_quotes --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class RfqQuoteController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'RFQ' => 'rfq.code',
            'Factory' => 'factory.code',
            'Price / pc' => 'price',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'Lead Time (days)' => 'lead_days',
            'Valid Until' => 'valid_until',
        ];
    }

    public function index(Request $request)
    {
        $query = RfqQuote::query()
            ->with(['rfq', 'factory', 'currency'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'RFQ Quote List')) {
            return $file;
        }

        $data['rfqquotes'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.rfqquotes.inc.table', $data)) {
            return $response;
        }

        $data['total'] = RfqQuote::count();

        return view('admin.sourcing.rfqquotes.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.rfqquotes.create', $this->lookups());
    }

    public function store(RfqQuoteRequest $request)
    {
        RfqQuote::create(array_merge($request->validated(), ['base_amount' => round((float) $request->input('price', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'RFQ Quote successfully added'];

        return $this->backTo('admin.rfqquote.index')->withNotify($notify);
    }

    public function show(RfqQuote $rfqquote)
    {
        $related = [];

        return view('admin.sourcing.rfqquotes.show', compact('rfqquote', 'related'));
    }

    public function edit(RfqQuote $rfqquote)
    {
        return view('admin.sourcing.rfqquotes.edit', array_merge(compact('rfqquote'), $this->lookups($rfqquote)));
    }

    public function update(RfqQuoteRequest $request, RfqQuote $rfqquote)
    {
        $rfqquote->update(array_merge($request->validated(), ['base_amount' => round((float) $request->input('price', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'RFQ Quote successfully updated'];

        return $this->backTo('admin.rfqquote.index')->withNotify($notify);
    }

    public function destroy(RfqQuote $rfqquote)
    {
        try {
            $rfqquote->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This RFQ Quote is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'RFQ Quote deleted successfully'];

        return $this->backTo('admin.rfqquote.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?RfqQuote $item = null): array
    {
        return [
            'rfqOptions' => DB::table('rfqs')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->rfq_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select style_no from styles where styles.id = rfqs.style_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }

    /** After saving, go back to the page the form was opened from, if it is a page of this admin panel. */
    protected function backTo(string $route)
    {
        $to = (string) request('return_to');

        if (str_starts_with($to, '/admin/') && ! str_contains($to, '//')) {
            return redirect($to);
        }

        return to_route($route);
    }
}
