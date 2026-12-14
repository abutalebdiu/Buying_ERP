<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\System\IntegrationLog;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Integration log (design 7.16): every email sent by a report schedule and every import, read only.
 * Made by `php artisan erp:make-crud integration_logs --module=System`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class IntegrationLogController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = IntegrationLog::query()
            ->with(['entryuser:id,name'])
            ->when($request->filled('service'), fn ($q) => $q->where('service', (string) $request->input('service')))
            ->when(in_array($request->input('direction'), ['in', 'out'], true), fn ($q) => $q->where('direction', $request->input('direction')))
            ->when($request->input('status') === 'failed', fn ($q) => $q->whereNotNull('error'))
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Integration Log List')) {
            return $file;
        }

        $data['integrationlogs'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.system.integrationlogs.inc.table', $data)) {
            return $response;
        }

        $data['total'] = IntegrationLog::count();

        return view('admin.system.integrationlogs.view', $data);
    }

    public function show(IntegrationLog $integrationlog)
    {
        $related = [];

        return view('admin.system.integrationlogs.show', compact('integrationlog', 'related'));
    }
    /** After saving, go back to the page the form was opened from, if it is a page of this admin panel. */
}
