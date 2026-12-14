<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\System\BackupLog;
use App\Lib\Audit;
use App\Support\Backup;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Backups (design 7.16): a copy of the whole database as a gzip SQL file, made every night by `erp:backup --if-due`
 * (cron) or by hand here, read back to its end to check it is whole, and older ones removed beyond the number to
 * keep. Files stay in storage/app/backups/erp (not public). A download is allowed only to those given the
 * permission and is written to the audit log, because a backup holds every record.
 */
class BackupLogController extends Controller
{
    use \App\Traits\AjaxTable;

    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Started' => 'started_at',
            'Type' => 'backup_type',
            'File' => 'file',
            'Size (MB)' => 'size_mb',
            'Result' => 'stage',
        ];
    }

    public function index(Request $request)
    {
        $query = BackupLog::query()->with(['runBy:id,name'])
            ->when(isset(Backup::STAGES[$request->input('stage')]), fn ($q) => $q->where('stage', $request->input('stage')))
            ->latest('id');

        $this->applySearch($request, $query, ['file']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Backups')) {
            return $file;
        }

        $data['backuplogs'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.system.backuplogs.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BackupLog::count();
        $data['last'] = BackupLog::where('stage', 'ok')->latest('id')->first();
        $data['failed'] = BackupLog::where('stage', 'failed')->where('started_at', '>=', now()->subDays(7))->count();
        $data['settings'] = collect(Backup::SETTINGS)->mapWithKeys(fn ($v, $k) => [$k => Backup::setting($k)])->all();
        $data['onServer'] = count(glob(Backup::dir() . '/*.sql.gz') ?: []);
        $data['free'] = @disk_free_space(Backup::dir());

        return view('admin.system.backuplogs.view', $data);
    }

    public function show(BackupLog $backuplog)
    {
        $onServer = Backup::path((object) $backuplog->getAttributes());

        return view('admin.system.backuplogs.show', compact('backuplog', 'onServer'));
    }

    /** Makes a backup now. One at a time. */
    public function run()
    {
        $lock = Cache::lock('erp-backup', 900);
        if (! $lock->get()) {
            return back()->withNotify([['error', __('A backup is already running. Please wait for it to finish.')]]);
        }
        try {
            $log = Backup::run('manual', (int) auth('admin')->id());
        } finally {
            $lock->release();
        }

        return to_route('admin.backup.index')->withNotify([$log->stage === 'ok'
            ? ['success', __('Backup made and checked: :f (:s MB).', ['f' => $log->file, 's' => number_format((float) $log->size_mb, 3)])]
            : ['error', __('The backup failed: :e', ['e' => $log->error])]]);
    }

    /** Downloads a backup file, once it is checked; written to the audit log. */
    public function download(BackupLog $backuplog)
    {
        $path = Backup::path((object) $backuplog->getAttributes());
        if ($backuplog->stage !== 'ok' || ! $path) {
            return back()->withNotify([['error', __('This backup file is not on the server any more.')]]);
        }
        if ($backuplog->checksum && hash_file('sha256', $path) !== $backuplog->checksum) {
            return back()->withNotify([['error', __('This backup file has changed since it was made, so it is not offered for download.')]]);
        }
        Audit::record('downloaded', $backuplog, null, ['file' => $backuplog->file]);

        return response()->download($path, $backuplog->file, ['Content-Type' => 'application/gzip']);
    }

    public function settings(Request $request)
    {
        $fields = collect(Backup::SETTINGS)->mapWithKeys(fn ($v, $k) => [str_replace('.', '_', $k) => $v]);
        $data = $request->validate($fields->map(fn ($v) => $v[1])->all(), ['backup_time.regex' => __('Write the time as HH:MM, like 02:00.')],
            $fields->map(fn ($v) => __($v[0]))->all());
        $values = [];
        foreach (Backup::SETTINGS as $key => [$label, $rules, $type]) {
            $v = (string) $data[str_replace('.', '_', $key)];
            $values[$key] = $type === 'number' ? (string) (int) $v : $v;
        }
        Security::saveSettings($values, 'backup');

        return to_route('admin.backup.index')->withNotify([['success', __('Backup settings saved.')]]);
    }
}
