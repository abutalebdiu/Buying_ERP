<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\Ageing;
use App\Models\User;
use App\Traits\PrintTrait;
use Illuminate\Http\Request;

/** Receivable and payable ageing. */
class AgeingReportController extends Controller
{
    use PrintTrait;

    public function receivable(Request $request)
    {
        return $this->show($request, Ageing::RECEIVABLE, 'admin.reports.receivableageing', 'Receivable Ageing');
    }

    public function payable(Request $request)
    {
        return $this->show($request, Ageing::PAYABLE, 'admin.reports.payableageing', 'Payable Ageing');
    }

    private function show(Request $request, string $side, string $route, string $title)
    {
        $request->validate(['search' => 'nullable|string|max:100', 'party_id' => 'nullable|integer']);

        $report = Ageing::build($side, $request->search);

        if ($request->print_type) {
            $data = ['report' => $report, 'title' => $title, 'as_of' => $report['as_at'], 'report_title' => $title,
                'report_filters' => array_filter(['Search' => $request->search])];

            return $this->print($request, 'ageing', $data);
        }

        $party = $request->party_id
            ? User::where('type', $side === Ageing::RECEIVABLE ? 'customer' : 'supplier')->findOrFail($request->party_id)
            : null;
        $documents = $party ? Ageing::documentsFor($side, $party->id) : [];

        return view('report.ageing.index', compact('report', 'route', 'title', 'party', 'documents'));
    }
}
