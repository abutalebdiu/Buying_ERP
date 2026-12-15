<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\PartyRequest;
use App\Models\User;
use App\Traits\PrintTrait;
use App\Traits\ProcessByDate;
use Illuminate\Http\Request;

/**
 * Party Register: the parties (buyers, factories, suppliers, forwarders, …) added inside the period.
 *
 * This was a shop "cash register" report left from the old software: it listed people created
 * in the period with "Register Open / Closed" times taken from their created and updated dates,
 * and purchase and sale columns that the Customer & Supplier report already shows.
 */
class RegisterReportController extends Controller
{
    use ProcessByDate, PrintTrait;

    public function registerreport(Request $request)
    {
        [$from, $to] = $this->processByDateRange($request);
        $types = PartyRequest::TYPES;
        $type  = array_key_exists((string) $request->type, $types) ? $request->type : null;

        $parties = User::query()
            ->whereBetween('created_at', [$from, $to])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($request->status === 'active', fn ($q) => $q->where('status', 1))
            ->when($request->status === 'inactive', fn ($q) => $q->where('status', '!=', 1))
            ->with('country:id,name')
            ->orderBy('created_at')
            ->get(['id', 'code', 'name', 'company_name', 'type', 'status', 'opening', 'country_id', 'created_at']);

        $data = [
            'range_date'     => $from . 'to' . $to,
            'types'          => $types,
            'rows'           => $parties,
            'by_type'        => $parties->countBy('type'),
            'report_title'   => 'Party Register',
            'report_filters' => array_filter([
                'Type'   => $type ? $types[$type] : null,
                'Status' => in_array($request->status, ['active', 'inactive'], true) ? ucfirst($request->status) : null,
            ]),
        ];

        if ($request->print_type) {
            return $this->print($request, 'register', $data);
        }

        return view('report.registerreport.index', $data);
    }
}
