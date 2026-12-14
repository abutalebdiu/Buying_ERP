<?php

namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Dashboard\ReportScheduleRequest;
use App\Models\Dashboard\ReportSchedule;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Report emails (design 7.16): a report sent to chosen addresses every day, week or month, by `erp:send-reports`
 * (cron every 5 minutes). Made by `php artisan erp:make-crud report_schedules --module=Dashboard`, then changed:
 * send now, preview. Safe to edit: the generator only rewrites this file when run with --force.
 */
class ReportScheduleController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Schedule Name' => 'name',
            'Report' => 'report_code',
            'How Often' => 'frequency',
            'Send At (24-hour, Dhaka time)' => 'send_at',
            'Day of the Week (weekly)' => 'weekday',
            'Day of the Month (monthly)' => 'month_day',
            'Send To (emails)' => 'recipients',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ReportSchedule::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['name', 'send_at']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Report Schedule List')) {
            return $file;
        }

        $data['reportschedules'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.dashboard.reportschedules.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ReportSchedule::count();

        return view('admin.dashboard.reportschedules.view', $data);
    }

    public function create()
    {
        return view('admin.dashboard.reportschedules.create', $this->lookups());
    }

    public function store(ReportScheduleRequest $request)
    {
        ReportSchedule::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Report Schedule successfully added'];

        return $this->backTo('admin.reportschedule.index')->withNotify($notify);
    }

    public function show(ReportSchedule $reportschedule)
    {
        $related = [];

        return view('admin.dashboard.reportschedules.show', compact('reportschedule', 'related'));
    }

    public function edit(ReportSchedule $reportschedule)
    {
        return view('admin.dashboard.reportschedules.edit', array_merge(compact('reportschedule'), $this->lookups($reportschedule)));
    }

    public function update(ReportScheduleRequest $request, ReportSchedule $reportschedule)
    {
        $reportschedule->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Report Schedule successfully updated'];

        return $this->backTo('admin.reportschedule.index')->withNotify($notify);
    }

    public function destroy(ReportSchedule $reportschedule)
    {
        try {
            $reportschedule->update(['deleted_id' => auth('admin')->id()]);
            $reportschedule->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Report Schedule is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Report Schedule deleted successfully'];

        return $this->backTo('admin.reportschedule.index')->withNotify($notify);
    }

    /** Sends the report to its recipients now, whatever its schedule; each send goes in the integration log. */
    public function send(ReportSchedule $reportschedule)
    {
        if ($reportschedule->status !== 'Active') {
            return back()->withNotify([['error', __('This schedule is inactive. Make it active to send it.')]]);
        }
        $to = \App\Support\Board::recipients($reportschedule->recipients);
        if (! $to) {
            return back()->withNotify([['error', __('This schedule has no email address to send to.')]]);
        }
        $key = 'report-send|' . $reportschedule->id;
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withNotify([['error', __('This report was sent several times just now. Please wait a minute.')]]);
        }
        \Illuminate\Support\Facades\RateLimiter::hit($key, 60);

        [$sent, $error] = \App\Support\Board::send((object) $reportschedule->fresh()->getAttributes());

        return back()->withNotify([$error
            ? [$sent ? 'warning' : 'error', __('Sent to :n of :t address(es). Last problem: :e', ['n' => $sent, 't' => count($to), 'e' => $error])]
            : ['success', __('Report sent to :n address(es).', ['n' => $sent])]]);
    }

    /** The email as it would be sent now, in the browser. Sends nothing. */
    public function preview(ReportSchedule $reportschedule)
    {
        $report = \App\Support\Board::mailReport((string) $reportschedule->report_code);

        return response()->view('admin.board.mail', ['code' => $reportschedule->report_code, 'title' => $report['title'], 'd' => $report['data'],
            'schedule' => $reportschedule, 'site' => (string) (gs('site_name') ?: config('app.name'))]);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ReportSchedule $item = null): array
    {
        return [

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
