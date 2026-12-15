<?php

namespace Database\Seeders\Demo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * System part of the CrmSystem stage: portal switch-on, support tickets, reminders, e-mail / SMS history, the notification
 * bell and the log of what was sent to parties. The big logs and the files are in SystemLogSeeder and AttachmentSeeder.
 * Nothing is sent and no service is called; these are the records of what happened.
 */
class SystemSeeder
{
    public function run(): void
    {
        $this->portal();
        (new SystemLogSeeder)->run();
        (new AttachmentSeeder)->run();
        $this->support();
        $this->reminders();
        $this->mail();
        $this->partyNotices();
        $this->bell();
    }

    private function user(int $id): object
    {
        return DB::table('users')->where('id', $id)->first();
    }

    /** The buyers and the factory that use the portal in this story have been switched on by the MD. */
    private function portal(): void
    {
        $last = ['NORDLYS' => '2026-12-14 16:02:11', 'IBERIA' => '2026-12-12 11:18:40', 'BELLAVITA' => '2026-12-09 10:41:05', 'THAMES' => '2026-11-26 08:50:31', 'RHEIN' => '2026-12-14 16:21:09'];
        $on = ['NORDLYS' => '2026-10-19', 'IBERIA' => '2026-10-19', 'BELLAVITA' => '2026-10-20', 'THAMES' => '2026-10-20', 'RHEIN' => '2026-10-21'];
        foreach ($last as $short => $at) {
            DB::table('users')->where('id', CrmSystemKit::buyer($short))->whereNull('portal_on_at')
                ->update(['portal_on_at' => $on[$short] . ' 10:30:00', 'portal_on_by' => CrmSystemKit::admin('karim'), 'portal_last_login_at' => $at]);
        }
        $factory = (int) DB::table('order_details')->where('order_id', CrmSystemKit::orderId('NF-4500388'))->value('factory_id');
        if ($factory) {
            DB::table('users')->where('id', $factory)->whereNull('portal_on_at')
                ->update(['portal_on_at' => '2026-10-22 10:30:00', 'portal_on_by' => CrmSystemKit::admin('karim'), 'portal_last_login_at' => '2026-12-15 09:38:50']);
        }
    }

    /* ------------------------------------------------------------------ support */

    /** @var array<string, int> ticket number => id */
    private array $ticket = [];

    private function support(): void
    {
        $factory = (int) DB::table('order_details')->where('order_id', CrmSystemKit::orderId('NF-4500388'))->value('factory_id');
        $farhana = CrmSystemKit::admin('farhana');
        $rubel = CrmSystemKit::admin('rubel');
        // party id, ticket no, subject, status (0 open, 1 answered, 2 customer reply, 3 closed), messages [admin id (0 = the party), time, text]
        $tickets = [
            [CrmSystemKit::buyer('NORDLYS'), '482913', 'Wash-care label wording on NF-4500388', 3, [
                [0, '2026-11-10 10:12:00', 'Our compliance team changed the wash-care text for the new season. Please use the new wording on the sew-in label of NF-4500388: 40 degrees instead of 60.'],
                [$farhana, '2026-11-10 14:40:00', 'Thank you Elin. We have sent the new wording to the factory and asked for a new label proof for your approval.'],
                [0, '2026-11-11 09:05:00', 'The label proof arrived and looks good. Please go ahead.'],
                [$farhana, '2026-11-11 11:30:00', 'Confirmed with the factory. We close this ticket now; open a new one if anything changes.'],
            ]],
            [CrmSystemKit::buyer('THAMES'), '618340', 'Invoice copy for TH-PO-90412', 3, [
                [0, '2026-11-25 10:30:00', 'Please resend the commercial invoice and the packing list of TH-PO-90412. Our customs broker needs them today.'],
                [$rubel, '2026-11-25 12:10:00', 'Both documents were e-mailed to you just now and are also on the portal under the order.'],
                [0, '2026-11-26 08:55:00', 'Received, thank you.'],
                [$rubel, '2026-11-26 09:40:00', 'You are welcome. Closing the ticket.'],
            ]],
            [CrmSystemKit::buyer('RHEIN'), '731205', 'Photos for the possible claim on RK-B-88213', 2, [
                [0, '2026-12-11 09:40:00', 'Our warehouse found damaged cartons on RK-B-88213 at unloading. We will send photos.'],
                [$farhana, '2026-12-11 15:10:00', 'Thank you Markus. Please send the packing list line, three close-up photos and the carton label.'],
                [0, '2026-12-14 16:25:00', 'Attached are two photos of the damaged cartons and the carton label. The packing list follows tomorrow.'],
            ]],
            [CrmSystemKit::buyer('IBERIA'), '295867', 'Packing list format for IM-26-0463', 1, [
                [0, '2026-12-12 11:20:00', 'Our warehouse system needs the packing list with one line per carton and the EAN of each size. Is that possible for IM-26-0463?'],
                [$farhana, '2026-12-14 10:05:00', 'Yes. The factory will prepare it in that layout and we will send a sample page for your check before the goods ship.'],
            ]],
            [$factory, '154072', 'Which test report must travel with the first carton of NF-4500388?', 0, [
                [0, '2026-12-15 09:40:00', 'The pre-shipment inspection is planned for 17 December. Please tell us which lab test report the buyer wants with the first carton.'],
            ]],
        ];
        $rhein = null;
        foreach ($tickets as [$party, $no, $subject, $status, $messages]) {
            $u = $this->user($party);
            $first = $messages[0][1];
            $last = end($messages)[1];
            $tid = Demo::put('support_tickets', ['user_id' => $party, 'name' => mb_substr($u->name, 0, 40), 'email' => mb_substr($u->email, 0, 40), 'ticket' => $no, 'subject' => $subject,
                'status' => $status, 'last_reply' => $last, 'created_at' => $first, 'updated_at' => $last]);
            $this->ticket[$no] = $tid;
            foreach ($messages as [$by, $at, $text]) {
                $mid = Demo::put('support_messages', ['support_ticket_id' => $tid, 'admin_id' => $by, 'message' => $text, 'created_at' => $at, 'updated_at' => $at]);
                if ($no === '731205' && $by === 0 && str_contains($text, 'Attached')) {
                    $rhein = $mid;
                }
            }
        }
        // Two photos on the Rhein reply.
        if ($rhein) {
            foreach ([['carton-damage-1.png', [150, 120, 90]], ['carton-damage-2.png', [120, 110, 100]]] as [$name, $rgb]) {
                // Where the app looks for ticket files (FileInfo 'ticket'); the download route checks who may open them.
                $dir = public_path('assets/support/tickets');
                is_dir($dir) || mkdir($dir, 0755, true);
                file_put_contents($dir . '/' . $name, CrmSystemKit::png('RK-B-88213 carton', $rgb, 'photo from the buyer warehouse'));
                Demo::put('support_attachments', ['support_message_id' => $rhein, 'name' => $name, 'status' => 'Active', 'entry_id' => null, 'created_at' => '2026-12-14 16:25:00', 'updated_at' => '2026-12-14 16:25:00']);
            }
        }
    }

    /* ------------------------------------------------------------------ reminders */

    private function reminders(): void
    {
        $sabbir = CrmSystemKit::admin('sabbir');
        $rubel = CrmSystemKit::admin('rubel');
        $farhana = CrmSystemKit::admin('farhana');
        $cert = 'App\Models\Crm\Certificate';
        $bgmea = (int) DB::table('certificates')->where('holder_id', CrmSystemKit::party('FAC-KDM'))->where('type', 'bgmea')->value('id');
        $bsci = (int) DB::table('certificates')->where('holder_id', CrmSystemKit::party('FAC-MWG'))->where('type', 'bsci')->value('id');
        $bank = CrmSystemKit::firstIds('bank_facilities', 1);
        $comm = fn (string $day) => (int) DB::table('communications')->where('next_action_on', $day)->whereNull('deleted_at')->orderBy('id')->value('id');
        // [type, id, remind at, channel, who, sent at (null = still to come), set on, set by]
        $rows = [
            [$cert, $bsci, '2026-11-24 09:00:00', 'bell', $sabbir, '2026-11-24 09:00:03', '2026-10-20 12:10:00', 'sabbir'],
            [$cert, $bgmea, '2026-12-01 09:00:00', 'email', $sabbir, '2026-12-01 09:00:05', '2026-10-20 11:50:00', 'sabbir'],
            [$cert, $bgmea, '2026-12-17 09:00:00', 'email', $sabbir, null, '2026-10-20 11:52:00', 'sabbir'],
            [$cert, $bgmea, '2026-12-28 09:00:00', 'bell', $sabbir, null, '2026-10-20 11:53:00', 'sabbir'],
            [$cert, $bsci, '2026-12-20 09:00:00', 'bell', $sabbir, null, '2026-10-20 12:12:00', 'sabbir'],
            $bank ? ['App\Models\Lc\BankFacility', $bank[0], '2027-01-05 09:00:00', 'email', $rubel, null, '2026-10-22 15:30:00', 'rubel']
                : ['App\Models\User', CrmSystemKit::party('BNK-BCB'), '2027-01-05 09:00:00', 'email', $rubel, null, '2026-10-22 15:30:00', 'rubel'],
            ['App\Models\User', CrmSystemKit::party('FAC-PKC'), '2027-05-31 09:00:00', 'email', $sabbir, null, '2026-10-21 10:20:00', 'sabbir'],
            ['App\Models\Crm\Communication', $comm('2026-12-11'), '2026-12-11 08:30:00', 'bell', $farhana, '2026-12-11 08:30:02', '2026-12-04 16:40:00', 'farhana'],
            ['App\Models\Crm\Communication', $comm('2026-12-16'), '2026-12-16 08:30:00', 'bell', $farhana, null, '2026-12-14 17:05:00', 'farhana'],
        ];
        foreach ($rows as [$type, $id, $remind, $channel, $who, $sent, $set, $by]) {
            if (! $id) {
                continue;
            }
            Demo::put('reminders', ['remindable_type' => $type, 'remindable_id' => $id, 'remind_at' => $remind, 'channel' => $channel, 'admin_id' => $who, 'sent_at' => $sent,
                'status' => $sent ? 'Done' : 'Active', 'entry_id' => CrmSystemKit::admin($by), 'created_at' => $set, 'updated_at' => $sent ?? $set]);
        }
    }

    /* ------------------------------------------------------------------ e-mail and SMS history */

    private function mail(): void
    {
        $buyers = DB::table('users')->where('type', 'buyer')->orderBy('id')->pluck('email')->all();
        $suppliers = DB::table('users')->where('type', 'supplier')->orderBy('id')->pluck('email')->all();
        $mobiles = DB::table('users')->where('type', 'buyer')->orderBy('id')->pluck('mobile')->all();
        $send = fn (array $row) => Demo::put('histories', $row + ['group_id' => null, 'domain' => null, 'attachment' => json_encode([]), 'phone' => null]);

        $send(['type' => 'email', 'subject' => 'Bank details for payments have changed', 'code' => 'supplier', 'email' => json_encode($suppliers), 'status' => 2,
            'sent_count' => count($suppliers) - 1, 'failed_count' => 1, 'created_at' => '2026-11-04 11:15:00', 'updated_at' => '2026-11-04 11:15:40',
            'message' => 'Dear supplier, from 1 December please pay our invoices only to the new account of Bangladesh Commerce Bank, Gulshan branch. The new account details are attached to the invoice mail.']);
        $send(['type' => 'email', 'subject' => 'Sample dispatch schedule for December', 'code' => 'buyer', 'email' => json_encode(array_slice($buyers, 0, 2)), 'status' => 3,
            'sent_count' => 0, 'failed_count' => 2, 'created_at' => '2026-11-22 16:05:00', 'updated_at' => '2026-11-22 16:05:35',
            'message' => 'Dear buyer, the samples for the new season leave Dhaka on 29 November and 6 December by courier. Tracking numbers follow by mail.']);
        $send(['type' => 'email', 'subject' => 'Sample dispatch schedule for December', 'code' => 'buyer', 'email' => json_encode(array_slice($buyers, 0, 2)), 'status' => 2,
            'sent_count' => 2, 'failed_count' => 0, 'created_at' => '2026-11-23 09:10:00', 'updated_at' => '2026-11-23 09:10:22',
            'message' => 'Dear buyer, the samples for the new season leave Dhaka on 29 November and 6 December by courier. Tracking numbers follow by mail. (Sent again; the mail server was down yesterday.)']);
        $send(['type' => 'email', 'subject' => 'Our office is closed on Wednesday 16 December', 'code' => 'buyer', 'email' => json_encode($buyers), 'status' => 2,
            'sent_count' => count($buyers), 'failed_count' => 0, 'created_at' => '2026-12-09 11:00:00', 'updated_at' => '2026-12-09 11:00:51',
            'message' => 'Dear buyer, 16 December is Victory Day and a public holiday in Bangladesh. The office is closed; the portal stays open and we answer urgent mails on Thursday morning.']);
        $send(['type' => 'sms', 'subject' => null, 'code' => 'buyer', 'email' => null, 'phone' => json_encode(array_slice($mobiles, 0, 4)), 'status' => 2,
            'sent_count' => 4, 'failed_count' => 0, 'created_at' => '2026-12-09 11:05:00', 'updated_at' => '2026-12-09 11:05:12',
            'message' => 'Our office is closed on 16 Dec (Victory Day). Orders and samples can still be followed on the portal.']);

        // Two mails written but not sent.
        foreach ([['Season greetings to our buyers', 'Season greetings from the whole team', 'Dear buyer, thank you for a good season. We wish you and your team a good end of the year and look forward to working with you in 2027.', '2026-12-14 12:20:00'],
            ['Price list reminder to material suppliers', 'Please send your 2027 price lists', 'Dear supplier, please send your fabric, trim and packing price lists for 2027 before 15 January so that we can update our cost sheets.', '2026-12-10 15:40:00']] as [$title, $subject, $body, $at]) {
            Demo::put('mail_boxes', ['title' => $title, 'subject' => $subject, 'domain' => 'buyinghouse.test', 'category_id' => 1, 'per_hour_limit' => '40', 'body' => $body,
                'status' => 'draft', 'created_at' => $at, 'updated_at' => $at]);
        }

        // SMS: one gateway entry (not connected here) and its history.
        $cfg = Demo::put('sms_configs', ['name' => 'Bulk SMS gateway (demo, not connected)', 'url' => 'https://sms-gateway.example/api/send', 'appkey' => 'DEMO-NOT-A-REAL-KEY',
            'senderid' => 'BUYHOUSE', 'email' => 'it@buyinghouse.test', 'status' => 'Active', 'created_at' => '2026-10-15 11:00:00', 'updated_at' => '2026-10-15 11:00:00']);
        $sms = [
            ['2026-11-17 10:10:00', $mobiles[6] ?? '+905301234507', 'Your order AG-PO-26-1187 has sailed from Chattogram. Documents are on the portal.', 'Delivered'],
            ['2026-11-19 10:12:00', $mobiles[3] ?? '+447700900404', 'Your order TH-PO-90412 has sailed from Chattogram. Documents are on the portal.', 'Delivered'],
            ['2026-11-23 10:09:00', $mobiles[2] ?? '+393331234503', 'Your order BV-ORD-2610-33 has sailed from Chattogram. Documents are on the portal.', 'Delivered'],
            ['2026-12-02 10:15:00', $mobiles[5] ?? '+12145550106', 'Reminder: please approve the sample of LS-PO-77340 on the portal.', 'Failed'],
            ['2026-12-09 10:10:00', $mobiles[1] ?? '+34600123402', 'Reminder: your visit to our office is on 7 to 9 December. Hotel is booked.', 'Delivered'],
            ['2026-12-14 09:30:00', $mobiles[4] ?? '+491511234505', 'We received your photos for RK-B-88213. We will come back tomorrow.', 'Delivered'],
        ];
        foreach ($sms as [$at, $to, $text, $status]) {
            Demo::put('sms_histories', ['sms_config_id' => $cfg, 'mobile' => $to, 'message' => $text, 'status' => $status, 'created_at' => $at, 'updated_at' => $at]);
        }
    }

    /* ------------------------------------------------------------------ what was sent to parties (party page: notification log) */

    private function partyNotices(): void
    {
        $rubel = DB::table('admins')->where('id', CrmSystemKit::admin('rubel'))->value('name');
        $farhana = DB::table('admins')->where('id', CrmSystemKit::admin('farhana'))->value('name');
        $from = 'accounts@buyinghouse.test';
        // [time, party short name, by, type, subject, text]
        $rows = [
            ['2026-11-02 11:20:00', 'NORDLYS', $rubel, 'email', 'Statement of account up to 31 October 2026', 'Dear Elin, please find the statement of your account up to 31 October. There is no amount due from you; the commission is deducted from the factory price.'],
            ['2026-11-02 11:22:00', 'THAMES', $rubel, 'email', 'Statement of account up to 31 October 2026', 'Dear Oliver, please find the statement of your account up to 31 October.'],
            ['2026-11-02 11:24:00', 'BELLAVITA', $rubel, 'email', 'Statement of account up to 31 October 2026', 'Dear Giulia, please find the statement of your account up to 31 October.'],
            ['2026-11-17 10:10:00', 'ANADOLU', $farhana, 'sms', 'Shipment notice', 'Your order AG-PO-26-1187 has sailed from Chattogram. Documents are on the portal.'],
            ['2026-11-19 10:12:00', 'THAMES', $farhana, 'sms', 'Shipment notice', 'Your order TH-PO-90412 has sailed from Chattogram. Documents are on the portal.'],
            ['2026-11-23 10:09:00', 'BELLAVITA', $farhana, 'sms', 'Shipment notice', 'Your order BV-ORD-2610-33 has sailed from Chattogram. Documents are on the portal.'],
            ['2026-11-25 12:11:00', 'THAMES', $rubel, 'email', 'Commercial invoice and packing list TH-PO-90412', 'Dear Oliver, the commercial invoice and the packing list of TH-PO-90412 are attached.'],
            ['2026-12-01 10:30:00', 'IBERIA', $rubel, 'email', 'Statement of account up to 30 November 2026', 'Dear Carlos, please find the statement of your account up to 30 November.'],
            ['2026-12-01 10:32:00', 'RHEIN', $rubel, 'email', 'Statement of account up to 30 November 2026', 'Dear Markus, please find the statement of your account up to 30 November.'],
            ['2026-12-02 10:15:00', 'LONESTAR', $farhana, 'sms', 'Sample reminder', 'Reminder: please approve the sample of LS-PO-77340 on the portal.'],
            ['2026-12-09 11:00:00', 'NORDLYS', $farhana, 'email', 'Our office is closed on Wednesday 16 December', 'Dear buyer, 16 December is Victory Day and a public holiday in Bangladesh.'],
            ['2026-12-14 09:30:00', 'RHEIN', $farhana, 'sms', 'Photos received', 'We received your photos for RK-B-88213. We will come back tomorrow.'],
        ];
        foreach ($rows as [$at, $short, $by, $type, $subject, $text]) {
            $u = $this->user(CrmSystemKit::buyer($short));
            Demo::put('notification_logs', ['user_id' => $u->id, 'sender' => $by, 'sent_from' => $type === 'email' ? $from : 'BUYHOUSE', 'sent_to' => $type === 'email' ? $u->email : $u->mobile,
                'subject' => $subject, 'message' => $text, 'notification_type' => $type, 'created_at' => $at, 'updated_at' => $at]);
        }
    }

    /* ------------------------------------------------------------------ the bell */

    private function bell(): void
    {
        $order = fn (string $po) => CrmSystemKit::orderId($po);
        $lead = fn (string $like) => (int) DB::table('website_leads')->where('company', 'like', $like)->value('id');
        $company = fn (string $short) => DB::table('users')->where('id', CrmSystemKit::buyer($short))->value('company_name');
        $o = Story::ORDERS;
        $ticket = fn (string $no) => $this->ticket[$no];
        // [time, title, route, route parameter, party id (0 = the system), read]
        $rows = [];
        foreach (['O04', 'O08', 'O10', 'O11'] as $k) {
            $rows[] = [$o[$k]['date'] . ' 09:' . sprintf('%02d', 20 + mt_rand(0, 30)) . ':00', 'New order ' . $o[$k]['po'] . ' from ' . $company($o[$k]['buyer']), 'admin.ordermerch.show', $order($o[$k]['po']), CrmSystemKit::buyer($o[$k]['buyer']), 1];
        }
        foreach (['O01', 'O02', 'O03', 'O04', 'O05', 'O06'] as $k) {
            $rows[] = [$o[$k]['ship'] . ' 17:' . sprintf('%02d', mt_rand(5, 50)) . ':00', 'Order ' . $o[$k]['po'] . ' has sailed', 'admin.ordermerch.show', $order($o[$k]['po']), 0, $k <= 'O05' ? 1 : 0];
        }
        $rows[] = ['2026-11-03 09:13:00', 'New buyer inquiry from Rheinland Kleidung GmbH', 'admin.websitelead.show', $lead('Rheinland%'), 0, 1];
        $rows[] = ['2026-11-10 10:12:30', 'New support has opened', 'admin.support.view', $ticket('482913'), CrmSystemKit::buyer('NORDLYS'), 1];
        $rows[] = ['2026-11-22 08:00:40', 'The weekly management summary was not sent: mail server timed out', 'admin.integrationlog.index', null, 0, 1];
        $rows[] = ['2026-11-25 10:30:30', 'New support has opened', 'admin.support.view', $ticket('618340'), CrmSystemKit::buyer('THAMES'), 1];
        $rows[] = ['2026-11-30 10:20:00', 'Lonestar cancelled order ' . $o['O20']['po'], 'admin.ordermerch.show', $order($o['O20']['po']), CrmSystemKit::buyer('LONESTAR'), 1];
        $rows[] = ['2026-12-07 09:21:00', 'Rheinland asks to change ' . $o['O14']['po'] . ' to sea-air: the change waits for approval', 'admin.ordermerch.show', $order($o['O14']['po']), CrmSystemKit::buyer('RHEIN'), 0];
        if (SystemLogSeeder::$failedBackup) {
            $rows[] = ['2026-12-09 02:01:00', 'The nightly backup of 9 December failed', 'admin.backup.show', SystemLogSeeder::$failedBackup, 0, 1];
        }
        $rows[] = ['2026-12-09 12:35:30', 'New website lead from Elbe Street Wear GmbH', 'admin.websitelead.show', $lead('Elbe%'), 0, 0];
        $rows[] = ['2026-12-10 15:46:00', 'Costs of buyer visit VIS-2026-002 are approved', 'admin.buyervisit.show', Demo::id('buyer_visits', 'code', 'VIS-2026-002'), 0, 1];
        $rows[] = ['2026-12-11 09:41:00', 'New support has opened', 'admin.support.view', $ticket('731205'), CrmSystemKit::buyer('RHEIN'), 1];
        $rows[] = ['2026-12-11 09:50:30', 'New website lead from Karlsson & Dahl AB', 'admin.websitelead.show', $lead('Karlsson%'), 0, 0];
        $rows[] = ['2026-12-12 11:21:00', 'New support has opened', 'admin.support.view', $ticket('295867'), CrmSystemKit::buyer('IBERIA'), 1];
        $rows[] = ['2026-12-12 16:40:00', 'Price offer OFR-2026-0013 (Iberia) is waiting for approval', 'admin.quotation.show', Demo::id('quotations', 'qid', 'OFR-2026-0013'), 0, 0];
        $rows[] = ['2026-12-13 10:15:30', 'Price offer OFR-2026-0013: the commercial check is done, now with the MD', 'admin.quotation.show', Demo::id('quotations', 'qid', 'OFR-2026-0013'), 0, 0];
        $rows[] = ['2026-12-14 16:11:00', 'New website lead from Maple & Co. Apparel Inc.', 'admin.websitelead.show', $lead('Maple%'), 0, 0];
        $rows[] = ['2026-12-14 16:25:30', 'New reply on support ticket 731205', 'admin.support.view', $ticket('731205'), CrmSystemKit::buyer('RHEIN'), 0];
        $rows[] = ['2026-12-15 08:00:10', 'BGMEA certificate of Karnaphuli Denim Mills expires in 16 days', 'admin.certificate.show', (int) DB::table('certificates')->where('holder_id', CrmSystemKit::party('FAC-KDM'))->where('type', 'bgmea')->value('id'), 0, 0];
        $rows[] = ['2026-12-15 08:00:20', 'BSCI certificate of Meghna Woven Garments expires on 8 January', 'admin.certificate.show', (int) DB::table('certificates')->where('holder_id', CrmSystemKit::party('FAC-MWG'))->where('type', 'bsci')->value('id'), 0, 0];
        $rows[] = ['2026-12-15 08:00:30', 'LCs that end within 15 days: open the LC desk', 'admin.lc.desk', null, 0, 0];
        $rows[] = ['2026-12-15 09:40:30', 'New support has opened', 'admin.support.view', $ticket('154072'), (int) DB::table('support_tickets')->where('ticket', '154072')->value('user_id'), 0];

        usort($rows, fn ($a, $b) => strcmp($a[0], $b[0]));
        foreach ($rows as [$at, $title, $route, $param, $party, $read]) {
            if ($param === 0) {
                continue;   // the record is not there (a later stage has not run): no dead link
            }
            Demo::put('admin_notifications', ['user_id' => $party, 'title' => $title, 'is_read' => $read, 'click_url' => urlPath($route, $param), 'created_at' => $at, 'updated_at' => $at]);
        }
    }
}
