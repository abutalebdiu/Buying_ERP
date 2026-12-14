<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The mail templates the app asks for by name. Without them nothing is sent:
 * no password reset code, and no test or bulk mail. Existing rows are left alone.
 * Mail server credentials are not set here; enter them under Email Setting.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('notification_templates')) {
            return;
        }

        $client = [
            'time' => 'Time of the request',
            'ip' => 'IP address',
            'browser' => 'Browser',
            'operating_system' => 'Operating system',
        ];

        $templates = [
            'DEFAULT' => [
                'name' => 'Default',
                'subj' => '{{subject}}',
                'email_body' => '{{message}}',
                'sms_body' => '{{message}}',
                'shortcodes' => ['subject' => 'Subject', 'message' => 'Message'],
            ],
            'PASS_RESET_CODE' => [
                'name' => 'Password Reset Code',
                'subj' => 'Your password reset code',
                'email_body' => '<p>Use this code to reset your password:</p>'
                    . '<p style="font-size:32px;font-weight:700;letter-spacing:8px;text-align:center;background:#f6f7fb;border-radius:10px;padding:16px;color:#1e2a78;">{{code}}</p>'
                    . '<p>The code works for {{minutes}} minutes.</p>'
                    . '<p style="color:#626a8a;font-size:13px;">Requested on {{time}} from {{browser}} on {{operating_system}} (IP {{ip}}). If this was not you, ignore this email; your password has not changed.</p>',
                'sms_body' => 'Your password reset code is {{code}}',
                'shortcodes' => ['code' => 'Reset code', 'minutes' => 'Minutes the code stays valid'] + $client,
            ],
            'PASS_RESET_DONE' => [
                'name' => 'Password Reset Confirmation',
                'subj' => 'Your password has been changed',
                'email_body' => '<p>Your password was changed on {{time}} from {{browser}} on {{operating_system}} (IP {{ip}}).</p>'
                    . '<p>If you did not do this, contact your administrator right away.</p>',
                'sms_body' => 'Your password has been changed',
                'shortcodes' => $client,
            ],
        ];

        foreach ($templates as $act => $template) {
            if (DB::table('notification_templates')->where('act', $act)->exists()) {
                continue;
            }
            $template['shortcodes'] = json_encode($template['shortcodes']);
            DB::table('notification_templates')->insert($template + [
                'act' => $act,
                'email_status' => 1,
                'sms_status' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Replace the shipped wrapper (broken image links, 2021 footer) unless someone has rewritten it.
        $general = DB::table('general_settings')->first();
        if ($general && str_contains((string) $general->email_template, 'logp.png')) {
            DB::table('general_settings')->where('id', $general->id)->update([
                'email_template' => '<div style="background:#f6f7fb;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;">'
                    . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e3e6f0;border-radius:12px;overflow:hidden;">'
                    . '<div style="background:#1e2a78;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:700;">{{site_name}}</div>'
                    . '<div style="padding:24px;color:#3a4160;font-size:15px;line-height:1.6;"><p>Hello {{fullname}},</p>{{message}}</div>'
                    . '<div style="border-top:1px solid #e3e6f0;padding:14px 24px;color:#8a91ac;font-size:12px;">This is an automatic message from {{site_name}}. Please do not reply.</div>'
                    . '</div></div>',
            ]);
            Cache::forget('GeneralSetting');
        }
    }

    public function down(): void
    {
        // Content is editable from the admin panel; leave it in place.
    }
};
