<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Management dashboard, security and integration (design 7.16, plan steps S52, S54, S55, S56; decision D11).
 *
 * The tables come from batch B9 (kpi_targets, saved_reports, report_schedules, user_mfa, data_imports,
 * integration_logs, backup_logs). This adds what their screens and rules need:
 *  - a report schedule's name, send time, weekday or day of the month, and how its last run went;
 *  - when an admin's password was last changed, the passwords used before (hashes only), and the sign-ins
 *    open now, so one can be ended from another device or by a manager;
 *  - the last two-step code used, so one code cannot be used twice;
 *  - an import's stage and the name of the file, a backup's stage, checksum, error and who ran it;
 *  - settings: which dashboard opens first, the password rules, idle sign-out, two-step sign-in (off by
 *    default, decision D11: login password only), and backups.
 */
return new class extends Migration
{
    private array $settings = [
        // Which page opens after sign-in: 'classic' (the old dashboard) or 'management' (the new one).
        ['dashboard.home', 'classic', 'text'],
        // Password rules for admin users. Expiry and history 0 = off.
        ['security.pw_min', '10', 'number'],
        ['security.pw_mixed', '0', 'boolean'],
        ['security.pw_symbols', '0', 'boolean'],
        ['security.pw_expiry_days', '0', 'number'],
        ['security.pw_history', '0', 'number'],
        // Minutes without any click before an admin is signed out. 0 = the server's session time only.
        ['security.idle_minutes', '0', 'number'],
        // Two-step sign-in with an authenticator app: off, optional, required (for the roles listed).
        ['security.mfa', 'off', 'text'],
        ['security.mfa_roles', '', 'text'],
        // Backups kept, and whether the nightly backup runs (needs the cron line on the server).
        ['backup.keep', '14', 'number'],
        ['backup.auto', '1', 'boolean'],
        ['backup.time', '02:00', 'text'],
    ];

    public function up(): void
    {
        Schema::table('report_schedules', function (Blueprint $t) {
            $t->string('name', 191)->nullable()->after('id');
            $t->string('send_at', 5)->default('08:00')->after('frequency');
            $t->unsignedTinyInteger('weekday')->nullable()->after('send_at');
            $t->unsignedTinyInteger('month_day')->nullable()->after('weekday');
            $t->string('last_result', 20)->nullable()->after('last_run_at');
            $t->string('last_error', 191)->nullable()->after('last_result');
        });
        Schema::table('admins', function (Blueprint $t) {
            $t->timestamp('password_changed_at')->nullable()->after('password');
        });
        Schema::create('admin_password_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $t->string('password', 255);
            $t->timestamp('created_at')->nullable();
            $t->index(['admin_id', 'id']);
        });
        Schema::create('admin_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $t->string('session_key', 64)->unique();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamp('ended_at')->nullable();
            $t->unsignedBigInteger('ended_by')->nullable();
            $t->string('end_reason', 30)->nullable();
            $t->index(['admin_id', 'ended_at']);
        });
        Schema::table('user_mfa', function (Blueprint $t) {
            $t->unsignedBigInteger('last_step')->nullable()->after('recovery_codes');
        });
        Schema::table('data_imports', function (Blueprint $t) {
            $t->string('original_name', 191)->nullable()->after('file_path');
            $t->string('stage', 20)->default('checked')->after('errors');
            $t->timestamp('imported_at')->nullable()->after('stage');
            $t->index('stage');
        });
        Schema::table('backup_logs', function (Blueprint $t) {
            $t->string('stage', 20)->default('running')->after('finished_at');
            $t->string('checksum', 64)->nullable()->after('stage');
            $t->string('error', 191)->nullable()->after('checksum');
            $t->unsignedBigInteger('run_by')->nullable()->after('error');
            $t->index('stage');
        });
        // A small company's backup is well under a megabyte; whole megabytes would show 0.
        Schema::table('backup_logs', fn (Blueprint $t) => $t->decimal('size_mb', 12, 3)->nullable()->change());
        Schema::table('kpi_targets', function (Blueprint $t) {
            $t->index(['kpi_code', 'period']);
        });

        foreach ($this->settings as [$key, $value, $type]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'group' => explode('.', $key)[0], 'value' => $value, 'type' => $type, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column($this->settings, 0))->delete();

        Schema::table('kpi_targets', fn (Blueprint $t) => $t->dropIndex(['kpi_code', 'period']));
        Schema::table('backup_logs', fn (Blueprint $t) => $t->integer('size_mb')->nullable()->change());
        Schema::table('backup_logs', function (Blueprint $t) {
            $t->dropIndex(['stage']);
            $t->dropColumn(['stage', 'checksum', 'error', 'run_by']);
        });
        Schema::table('data_imports', function (Blueprint $t) {
            $t->dropIndex(['stage']);
            $t->dropColumn(['original_name', 'stage', 'imported_at']);
        });
        Schema::table('user_mfa', fn (Blueprint $t) => $t->dropColumn('last_step'));
        Schema::dropIfExists('admin_sessions');
        Schema::dropIfExists('admin_password_histories');
        Schema::table('admins', fn (Blueprint $t) => $t->dropColumn('password_changed_at'));
        Schema::table('report_schedules', fn (Blueprint $t) => $t->dropColumn(['name', 'send_at', 'weekday', 'month_day', 'last_result', 'last_error']));
    }
};
