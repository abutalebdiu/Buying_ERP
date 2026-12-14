<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use \App\Traits\AjaxTable;

    public function index(Request $request)
    {
        $query = AuditLog::query()->orderByDesc('id');

        $this->applySearch($request, $query, ['actor', 'model', 'route']);
        $this->wholeDays($request, $query);

        if (ctype_digit((string) $request->input('record_id'))) {
            $query->where('record_id', $request->input('record_id'));
        }

        if (in_array($request->input('event'), ['created', 'updated', 'restated', 'deleted'], true)) {
            $query->where('event', $request->input('event'));
        }

        $columns = ['Time' => 'created_at', 'By' => 'actor', 'Action' => 'event', 'What' => 'model',
            'Record' => 'record_id', 'Screen' => 'route', 'IP' => 'ip'];

        if ($file = $this->exportResponse($request, clone $query, $columns, 'Audit Log')) {
            return $file;
        }

        $data['logs'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.auditlog.inc.table', $data)) {
            return $response;
        }

        return view('admin.auditlog.index', $data);
    }

    public function logins(Request $request)
    {
        $query = LoginLog::query()->orderByDesc('id');

        $this->applySearch($request, $query, ['username', 'ip', 'event', 'guard']);
        $this->wholeDays($request, $query);

        $columns = ['Time' => 'created_at', 'Panel' => 'guard', 'User' => 'username', 'Result' => 'event',
            'IP' => 'ip', 'Browser' => 'user_agent'];

        if ($file = $this->exportResponse($request, clone $query, $columns, 'Login History')) {
            return $file;
        }

        $data['logins'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.auditlog.inc.logins_table', $data)) {
            return $response;
        }

        return view('admin.auditlog.logins', $data);
    }

    /** A date range on a timestamp, including the whole of its last day. */
    private function wholeDays(Request $request, $query): void
    {
        foreach (['start_date' => '>=', 'end_date' => '<='] as $field => $operator) {
            if ($day = $request->input($field)) {
                $query->whereDate('created_at', $operator, $day);
            }
        }
    }
}
