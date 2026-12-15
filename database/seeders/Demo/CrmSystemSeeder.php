<?php

namespace Database\Seeders\Demo;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Stage "CRM, approvals, dashboard and system tables": communications, opportunities, buyer visits, website leads and analytics,
 * KPI targets / saved views / report schedules, approval workflows with their requests, and the system tables
 * (notifications, support, reminders, attachments, mail and SMS history, integration and backup logs, imports, sign-in history).
 *
 *   DB_DATABASE=<clone> php artisan db:seed --class='Database\Seeders\Demo\CrmSystemSeeder'
 */
class CrmSystemSeeder extends Seeder
{
    public const TABLES = [
        'communications', 'opportunities', 'buyer_visits', 'buyer_visit_members', 'buyer_visit_expenses', 'website_leads',
        'web_visits', 'web_searches', 'website_clicks', 'web_bot_hits', 'subscribers',
        'kpi_targets', 'saved_reports', 'report_schedules',
        'approval_workflows', 'approval_steps', 'approval_limits', 'approval_delegations', 'approval_requests', 'approval_logs', 'sod_conflicts',
        'admin_notifications', 'notification_logs', 'support_tickets', 'support_messages', 'support_attachments', 'reminders', 'attachments',
        'histories', 'mail_boxes', 'sms_configs', 'sms_histories', 'integration_logs', 'backup_logs', 'data_imports',
        'login_logs', 'admin_sessions',
    ];

    public function run(): void
    {
        $started = microtime(true);
        Demo::boot();

        DB::transaction(function () {
            (new CrmSeeder)->run();
            (new DashboardSeeder)->run();
            (new ApprovalSeeder)->run();
            (new SystemSeeder)->run();
        });
        CrmSystemKit::backToAdmin();

        $this->command?->info(sprintf('CrmSystemSeeder done in %.1f s', microtime(true) - $started));
        foreach (self::TABLES as $t) {
            if (CrmSystemKit::has($t)) {
                $this->command?->line(sprintf('  %-22s %d', $t, DB::table($t)->count()));
            }
        }
    }
}
