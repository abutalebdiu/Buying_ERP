<?php

namespace App\Traits;

use App\Exports\Report\Report;
use Maatwebsite\Excel\Facades\Excel;
use PDF;

/**
 * PDF, Excel and CSV for the reports under Reports.
 *
 * Every format renders the same print view (report.print.<lang>.<name>):
 * the PDF inside the shared letterhead layout, Excel and CSV as the bare
 * table with the company, title and period on top. Bangla uses its own view
 * where one exists and the English one otherwise, with the page's words in
 * Bangla wherever they have a translation.
 */
trait PrintTrait
{
    public $view_path = 'report.print';

    public function print($request, $view = 'print', $data = [])
    {
        $type = $request->print_type;
        if (!in_array($type, ['pdf', 'excel', 'csv'], true)) {
            return null;
        }

        $lang = $this->getLanguage($request);
        $path = $this->printView($view, $lang);
        $previous = app()->getLocale();
        app()->setLocale($lang);

        try {
            $name = $view . '-' . $lang . '-' . date('Y-m-d');

            if ($type === 'pdf') {
                $pdf = PDF::loadView($path, ['data' => $data, 'layout' => true]);

                return $pdf->stream($name . '.pdf');
            }

            $data['report_title'] = $data['report_title'] ?? ucwords(str_replace(['-', '_'], ' ', $view));
            $file = new Report($path, $data);

            return $type === 'excel'
                ? Excel::download($file, $name . '.xlsx', \Maatwebsite\Excel\Excel::XLSX)
                : Excel::download($file, $name . '.csv', \Maatwebsite\Excel\Excel::CSV);
        } catch (\Throwable $e) {
            // The real message can carry paths and SQL: it goes to the log, never to the person (RPT-05).
            report($e);
            app()->setLocale($previous);
            $notify[] = ['error', 'The file could not be produced. Please try again or contact support.'];

            return back()->withNotify($notify);
        }
    }

    /** The Bangla view where there is one, the English one otherwise. */
    protected function printView(string $view, string $lang): string
    {
        $path = $this->view_path . '.' . $lang . '.' . $view;

        return view()->exists($path) ? $path : $this->view_path . '.en.' . $view;
    }

    protected function getLanguage($request)
    {
        return $request->lang === 'bn' ? 'bn' : 'en';
    }
}
