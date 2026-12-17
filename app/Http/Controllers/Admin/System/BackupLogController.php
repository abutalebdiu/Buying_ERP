<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\System\BackupLog;
use App\Lib\Audit;
use App\Support\Backup;
use App\Support\OffsiteBackup;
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
            ->when(isset(Backup::STAGES[(string) $request->input('stage')]), fn ($q) => $q->where('stage', $request->input('stage')))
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
        $data['offsite'] = collect(OffsiteBackup::SETTINGS)->filter(fn ($v) => $v[2] !== 'secret')->mapWithKeys(fn ($v, $k) => [$k => OffsiteBackup::setting($k)])->all();
        $data['secretSaved'] = ['backup.ftp_pass' => OffsiteBackup::hasSecret('backup.ftp_pass'), 'backup.s3_secret' => OffsiteBackup::hasSecret('backup.s3_secret')];
        $data['lastOffsite'] = BackupLog::where('offsite_ok', 1)->latest('offsite_at')->first();
        $data['offsiteFailed'] = BackupLog::where('stage', 'ok')->where('offsite_ok', 0)->whereNotNull('offsite_at')->where('started_at', '>=', now()->subDays(7))->count();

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

    /**
     * Where the second copy goes. Passwords and secret keys are kept encrypted; an empty box keeps the saved one,
     * and the audit log notes only that it changed, never the value.
     */
    public function offsite(Request $request)
    {
        $fields = collect(OffsiteBackup::SETTINGS)->mapWithKeys(fn ($v, $k) => [str_replace('.', '_', $k) => $v]);
        $rules = $fields->map(fn ($v) => $v[1])->all();
        $target = $request->input('backup_offsite');
        if ($target === 'ftp' && ! OffsiteBackup::hasSecret('backup.ftp_pass')) {
            $rules['backup_ftp_pass'][] = 'required';
        }
        if ($target === 's3' && ! OffsiteBackup::hasSecret('backup.s3_secret')) {
            $rules['backup_s3_secret'][] = 'required';
        }
        $data = $request->validate($rules, [
            '*.required_if' => __('This is needed for the place you chose.'),
            'backup_ftp_host.regex' => __('Write only the server name, like ftp.example.com, without ftp:// or a folder.'),
            'backup_s3_bucket.regex' => __('A bucket name has only small letters, numbers, dots and dashes.'),
            'backup_s3_endpoint.url' => __('The endpoint has to start with https://'),
        ], $fields->map(fn ($v) => __($v[0]))->all());

        $values = [];
        $secrets = [];
        foreach (OffsiteBackup::SETTINGS as $key => [$label, $r, $type, $default]) {
            $v = trim((string) ($data[str_replace('.', '_', $key)] ?? ''));
            if ($type === 'secret') {
                if ($v !== '') {
                    $secrets[$key] = $v;
                }
                continue;
            }
            $values[$key] = $type === 'number' ? (string) (int) ($v === '' ? $default : $v) : ($type === 'boolean' ? ($v === '1' ? '1' : '0') : $v);
        }
        Security::saveSettings($values, 'backup');
        foreach ($secrets as $key => $plain) {
            $enc = \Illuminate\Support\Facades\Crypt::encryptString($plain);
            $row = DB::table('settings')->where('key', $key)->first();
            if ($row) {
                DB::table('settings')->where('id', $row->id)->update(['value' => $enc, 'deleted_at' => null, 'edit_id' => auth('admin')->id(), 'updated_at' => now()]);
            } else {
                $id = DB::table('settings')->insertGetId(['key' => $key, 'group' => 'backup', 'value' => $enc, 'type' => 'text',
                    'status' => 'Active', 'entry_id' => auth('admin')->id(), 'created_at' => now(), 'updated_at' => now()]);
                $row = DB::table('settings')->where('id', $id)->first();
            }
            $model = (new class extends \Illuminate\Database\Eloquent\Model {})->setTable('settings')->newFromBuilder((array) $row)->setTable('settings');
            Audit::record('updated', $model, ['key' => $key, 'value' => '(hidden)'], ['key' => $key, 'value' => '(changed, hidden)']);
        }

        return redirect()->to(route('admin.backup.index') . '#offsite')->withNotify([['success', $values['backup.offsite'] === 'off'
            ? __('Saved. Backups stay on this server only.')
            : __('Saved. Press Test Connection to check that a file can be sent there.')]]);
    }

    /** Sends a small test file to the second place and removes it again. */
    public function offsiteTest()
    {
        $error = OffsiteBackup::test();
        Audit::record('tested', new BackupLog(), null, ['offsite_test' => $error === null ? 'ok' : $error]);

        return to_route('admin.backup.index')->withNotify([$error === null
            ? ['success', __('Connection works: a test file was written there and removed again.')]
            : ['error', __('The test did not work: :e', ['e' => $error])]]);
    }

    /** Sends one backup to the second place again (when the first try did not arrive, or the place changed). */
    public function sendAgain(BackupLog $backuplog)
    {
        if (OffsiteBackup::target() === 'off') {
            return back()->withNotify([['error', __('Choose where to send copies first, under Keep a Copy Elsewhere.')]]);
        }
        $lock = Cache::lock('erp-backup', 900);
        if (! $lock->get()) {
            return back()->withNotify([['error', __('A backup is already running. Please wait for it to finish.')]]);
        }
        try {
            $error = Backup::sendOffsite($backuplog->id);
        } finally {
            $lock->release();
        }

        return back()->withNotify([$error === null ? ['success', __('Copy sent: :f', ['f' => $backuplog->file])] : ['error', __('The copy was not sent: :e', ['e' => $error])]]);
    }

    /** Checks a kept file again: unchanged since it was made and whole to its last line. */
    public function check(BackupLog $backuplog)
    {
        $error = $backuplog->stage === 'ok' ? Backup::check((object) $backuplog->getAttributes()) : __('Only a finished backup can be checked.');

        return back()->withNotify([$error === null ? ['success', __('The file is whole and unchanged since it was made.')] : ['error', $error]]);
    }
}
