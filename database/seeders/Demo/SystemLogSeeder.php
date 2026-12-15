<?php

namespace Database\Seeders\Demo;

use App\Models\System\DataImport;
use App\Support\Import;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The logs of a working office: report mails and other calls (integration log), nightly backups, data imports,
 * and the sign-in history with ended sessions. Nothing is sent and nothing is called; these are the records only.
 */
class SystemLogSeeder
{
    /** id of the failed nightly backup (the notification points at it). */
    public static ?int $failedBackup = null;

    private const OFFICE_IP = '203.0.113.18';

    private const UA = [
        'win' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36',
        'edge' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0',
        'mac' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Safari/605.1.15',
        'ff' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:140.0) Gecko/20100101 Firefox/140.0',
        'iphone' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Mobile/15E148 Safari/604.1',
        'bot' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    ];

    public function run(): void
    {
        $this->integrationLogs();
        $this->backups();
        $this->imports();
        $this->signIns();
    }

    private function hhmm(string $date, string $time): string
    {
        return $date . ' ' . $time . ':' . sprintf('%02d', mt_rand(0, 59));
    }

    /* ------------------------------------------------------------------ integration log */

    private function integrationLogs(): void
    {
        $rows = [];
        $add = function (string $at, string $service, string $dir, string $endpoint, ?int $http, ?string $error, ?int $by = null) use (&$rows) {
            $rows[] = ['service' => $service, 'direction' => $dir, 'endpoint' => $endpoint, 'http_status' => $http, 'error' => $error, 'status' => 'Active',
                'entry_id' => $by, 'created_at' => $at, 'updated_at' => $at];
        };
        $sundays = fn (string $from, string $to) => collect(range(0, (int) Carbon::parse($from)->diffInDays(Carbon::parse($to))))
            ->map(fn ($i) => Carbon::parse($from)->addDays($i))->filter(fn (Carbon $d) => $d->isSunday())->map->toDateString()->values()->all();
        $mail = fn (string $report, string $to) => 'report ' . $report . ' to ' . $to . '@buyinghouse.test';
        $down = 'Could not connect to the mail server (connection timed out after 30 seconds)';

        // Sunday mornings: the weekly reports.
        foreach ($sundays('2026-10-25', '2026-12-13') as $d) {
            $err = $d === '2026-11-22' ? $down : null;
            $add($this->hhmm($d, '08:00'), 'mail', 'out', $mail('management', 'karim'), $err ? null : 250, $err);
            $add($this->hhmm($d, '08:30'), 'mail', 'out', $mail('merchandising', 'farhana'), 250, null);
        }
        foreach ($sundays('2026-11-08', '2026-12-13') as $d) {
            $add($this->hhmm($d, '09:00'), 'mail', 'out', $mail('commercial', 'shamima'), 250, null);
            $add($this->hhmm($d, '09:00'), 'mail', 'out', $mail('commercial', 'karim'), 250, null);
        }
        foreach (['2026-11-01', '2026-12-01'] as $d) {
            $add($this->hhmm($d, '09:00'), 'mail', 'out', $mail('receivables', 'rubel'), 250, null);
            $add($this->hhmm($d, '09:00'), 'mail', 'out', $mail('receivables', 'karim'), 250, null);
        }
        foreach (range(1, 10) as $day) {
            $add($this->hhmm('2026-12-' . sprintf('%02d', $day), '08:00'), 'mail', 'out', $mail('attention', 'karim'), 250, null);
        }
        // Exchange-rate feed, Sunday early morning.
        foreach ($sundays('2026-10-18', '2026-12-13') as $d) {
            $err = ['2026-11-15' => 'The rate service answered 503 (service unavailable)', '2026-12-06' => 'The rate service did not answer within 20 seconds'][$d] ?? null;
            $add($this->hhmm($d, '07:30'), 'rates', 'in', 'https://rates.bank-feed.example/daily?cur=USD,EUR,GBP', $err ? (str_contains($err, '503') ? 503 : null) : 200, $err);
        }
        // Order confirmations by mail to the buyers; one came back.
        foreach (Story::ORDERS as $key => $o) {
            if (in_array($o['status'], ['Draft'], true)) {
                continue;
            }
            $email = DB::table('users')->where('id', CrmSystemKit::buyer($o['buyer']))->value('email');
            $bounce = $key === 'O14';
            $add($this->hhmm($o['conf'], '15:20'), 'mail', 'out', 'order confirmation ' . $o['po'] . ' to ' . $email, $bounce ? 550 : 250,
                $bounce ? 'Mailbox full (550 5.2.2). The buyer was told by phone and the file is on the portal.' : null, CrmSystemKit::admin('farhana'));
        }
        // Text messages.
        foreach ([['2026-11-17', 'shipment notice AG-PO-26-1187 to +905301234507', 200, null], ['2026-11-19', 'shipment notice TH-PO-90412 to +447700900404', 200, null],
            ['2026-11-23', 'shipment notice BV-ORD-2610-33 to +393331234503', 200, null], ['2026-12-02', 'sample reminder to +12145550106', null, 'The number could not be reached (carrier reject)'],
            ['2026-12-09', 'visit reminder to +34600123402', 200, null]] as [$d, $e, $http, $err]) {
            $add($this->hhmm($d, '10:10'), 'sms', 'out', $e, $http, $err, CrmSystemKit::admin('farhana'));
        }
        // The two CSV imports.
        $add('2026-10-15 15:21:40', 'import', 'in', 'parties.csv, 5 rows imported', 200, null, CrmSystemKit::admin('karim'));
        $add('2026-11-20 11:08:15', 'import', 'in', 'prospect-buyers.csv, 6 rows checked', 422, 'The file has 7 problem(s), so nothing was imported.', CrmSystemKit::admin('farhana'));

        usort($rows, fn ($a, $b) => strcmp($a['created_at'], $b['created_at']));
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('integration_logs')->insert($chunk);
        }
    }

    /* ------------------------------------------------------------------ backups */

    private function backups(): void
    {
        $db = DB::getDatabaseName();
        $make = function (string $day, string $time, string $type, ?int $by, float $mb, bool $fails = false) use ($db) {
            $started = Carbon::parse("$day $time:" . sprintf('%02d', mt_rand(1, 20)));
            $finished = $started->copy()->addSeconds($fails ? 41 : mt_rand(38, 75));
            $name = sprintf('%s-%s-%s.sql.gz', $db, $started->format('Ymd'), $started->format('His'));
            $row = ['backup_type' => $type, 'started_at' => $started->toDateTimeString(), 'finished_at' => $finished->toDateTimeString(), 'offsite_ok' => 0,
                'run_by' => $by, 'status' => 'Active', 'entry_id' => $by, 'created_at' => $started->toDateTimeString(), 'updated_at' => $finished->toDateTimeString()];
            if ($fails) {
                $row += ['stage' => 'failed', 'error' => 'mysqldump: Got error 2013: Lost connection to MySQL server during query when dumping table `audit_logs`'];
            } else {
                $row += ['file' => $name, 'size_mb' => $mb, 'checksum' => hash('sha256', $name . $mb), 'stage' => 'ok'];
            }

            return Demo::put('backup_logs', $row);
        };
        $make('2026-10-30', '18:10', 'manual', CrmSystemKit::admin('karim'), 5.412);
        $make('2026-12-04', '17:45', 'manual', CrmSystemKit::admin('karim'), 6.318);
        $size = 5.82;
        foreach (range(2, 15) as $d) {
            $day = sprintf('2026-12-%02d', $d);
            $size += mt_rand(10, 70) / 1000;
            $id = $make($day, '02:00', 'scheduled', null, round($size, 3), $d === 9);
            if ($d === 9) {
                self::$failedBackup = $id;
            }
        }
    }

    /* ------------------------------------------------------------------ data imports */

    private function imports(): void
    {
        $dir = Import::DIR . '/';
        $csv = function (array $head, array $rows): string {
            $out = fopen('php://temp', 'r+');
            fputcsv($out, $head);
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            rewind($out);

            return "\xEF\xBB\xBF" . stream_get_contents($out);
        };
        $head = array_keys(Import::TYPES['parties'][1]);

        // 1. The five forwarders and C&F agents were loaded from one file on the first day.
        $rows = [];
        foreach (DB::table('users')->whereIn('code', ['FWD-BEN', 'FWD-OCE', 'FWD-SKY', 'CNF-RAH', 'CNF-CSC'])->orderBy('id')->get() as $u) {
            $rows[] = [$u->type, $u->code, $u->company_name, $u->name, $u->email, $u->mobile, 'Bangladesh', 'BDT', trim((string) $u->address, '"')];
        }
        $path = $dir . Str::uuid() . '.csv';
        Storage::disk('local')->put($path, $csv($head, $rows));
        $karim = CrmSystemKit::admin('karim');
        CrmSystemKit::act('2026-10-15 15:21:40', 'karim', function () use ($path, $rows, $karim) {
            $import = DataImport::create(['type' => 'parties', 'file_path' => $path, 'original_name' => 'forwarders-and-cnf.csv', 'rows_total' => count($rows), 'rows_ok' => count($rows),
                'errors' => null, 'stage' => 'imported', 'imported_at' => now(), 'imported_by' => $karim, 'status' => 'Active', 'entry_id' => $karim]);
            Import::audit((object) $import->getAttributes(), 'created');
        });

        // 2. A list of prospective buyers that never got through the check (the problems are the real ones the check finds).
        $bad = [
            ['buyer', 'PB-GG01', 'Gulf Garments Trading LLC', 'Rashid Al Mansoori', 'rashid@gulfgarments.example', '+971501234567', 'United Arab Emirates', 'USD', 'Jebel Ali Free Zone, Dubai'],
            ['buyer', 'PB-WB02', 'Warszawa Basics Sp. z o.o.', '', 'anna.nowak@warszawabasics.example', '+48221234567', 'Poland', 'EUR', 'ul. Prosta 20, Warszawa'],
            ['buyer', 'pb nord 03', 'Nordic Outdoor AS', 'Henrik Solberg', 'henrik@nordicoutdoor.example', '+4722123456', 'Norway', 'NOK', 'Akersgata 12, Oslo'],
            ['buyer', 'BUY-NLF', 'Nordlys Fashion AB', 'Elin Johansson', 'elin@nordlys.example', '+46701234501', 'Sweden', 'SEK', 'Gothenburg'],
            ['buyer', 'PB-BB05', 'Bluebird Kidswear Ltd', 'Siobhan Murphy', 'siobhan.bluebirdkids.example', '+353861234567', 'Ireland', 'EUR', 'Dublin'],
            ['buyer', 'PB-KD06', 'Karlsson & Dahl AB', 'Maja Karlsson', 'maja@karlssondahl.example', '+46701239999', 'Sweden', 'SEK', 'Stockholm'],
        ];
        $path = $dir . Str::uuid() . '.csv';
        Storage::disk('local')->put($path, $csv($head, $bad));
        [$parsed, $problem] = Import::read(Storage::disk('local')->path($path), 'parties');
        [, $errors] = $problem ? [[], [$problem]] : Import::check('parties', $parsed);
        $farhana = CrmSystemKit::admin('farhana');
        CrmSystemKit::act('2026-11-20 11:08:15', 'farhana', function () use ($path, $parsed, $errors, $farhana) {
            $import = DataImport::create(['type' => 'parties', 'file_path' => $path, 'original_name' => 'prospect-buyers.csv', 'rows_total' => count($parsed), 'rows_ok' => 0,
                'errors' => $errors ? json_encode(array_slice($errors, 0, 500)) : null, 'stage' => $errors ? 'has_errors' : 'checked', 'status' => 'Active', 'entry_id' => $farhana]);
            Import::audit((object) $import->getAttributes(), 'created');
        });
        // The integration log says how many problems the check really found.
        DB::table('integration_logs')->where('endpoint', 'prospect-buyers.csv, 6 rows checked')->update(['error' => 'The file has ' . count($errors) . ' problem(s), so nothing was imported.']);
    }

    /* ------------------------------------------------------------------ sign-in history */

    private function signIns(): void
    {
        $staff = [
            // username => [login hour, minute, presence, user agent, home IP]
            'karim' => [9, 10, 0.86, 'win', '198.51.100.21'],
            'farhana' => [8, 40, 0.93, 'edge', '198.51.100.34'],
            'sabbir' => [9, 0, 0.88, 'win', '198.51.100.47'],
            'jahangir' => [8, 50, 0.84, 'ff', '198.51.100.52'],
            'shamima' => [9, 15, 0.91, 'edge', '198.51.100.66'],
            'rubel' => [8, 30, 0.95, 'win', '198.51.100.71'],
        ];
        $events = [];
        $sessions = [];
        $id = fn (string $u) => CrmSystemKit::admin($u);
        $add = function (string $at, string $user, string $event, string $ip, string $ua, ?int $uid, ?string $name = null) use (&$events) {
            $events[] = ['guard' => 'admin', 'user_id' => $uid, 'username' => $name ?? $user, 'event' => $event, 'ip' => $ip, 'user_agent' => self::UA[$ua] ?? $ua, 'created_at' => $at];
        };
        $lastLogin = [];

        for ($d = Carbon::parse('2026-10-15'); $d->lte(Carbon::parse('2026-12-15')); $d->addDay()) {
            $day = $d->toDateString();
            $isToday = $day === '2026-12-15';
            $extra = in_array($day, ['2026-10-31', '2026-11-28'], true) ? ['rubel'] : ($day === '2026-12-04' ? ['karim'] : []);
            if ($d->dayOfWeek > 4 && ! $extra) {
                continue;
            }
            foreach ($staff as $user => [$h, $m, $presence, $ua, $home]) {
                $working = $d->dayOfWeek <= 4;
                if (! $working && ! in_array($user, $extra, true)) {
                    continue;
                }
                if ($user === 'karim' && $day >= '2026-11-22' && $day <= '2026-11-26') {
                    continue;
                }
                if ($working && mt_rand() / mt_getrandmax() > $presence) {
                    continue;
                }
                $remote = ! $working || mt_rand(1, 100) <= 9;
                $ip = $remote ? $home : self::OFFICE_IP;
                $agent = ($user === 'karim' && mt_rand(1, 100) <= 18) ? 'iphone' : $ua;
                $in = Carbon::parse($day)->setTime($working ? $h : 10, $m)->addMinutes(mt_rand(-18, 38))->addSeconds(mt_rand(0, 59));
                $add($in->toDateTimeString(), $user, 'login', $ip, $agent, $id($user));
                $lastLogin[$user] = $in->toDateTimeString();
                $out = null;
                if (! $isToday && mt_rand(1, 100) <= 85) {
                    $out = Carbon::parse($day)->setTime($working ? 17 : 12, 0)->addMinutes(mt_rand(0, 95))->addSeconds(mt_rand(0, 59));
                    $add($out->toDateTimeString(), $user, 'logout', $ip, $agent, $id($user));
                }
                // Ended sessions for the last two weeks (an open session is only today's real one).
                if (! $isToday && $day >= '2026-12-01') {
                    $seen = $out ? $out->copy()->subMinutes(mt_rand(0, 4)) : $in->copy()->addHours(7)->addMinutes(mt_rand(0, 50));
                    $sessions[] = ['admin_id' => $id($user), 'session_key' => Str::random(40), 'ip' => $ip, 'user_agent' => self::UA[$agent],
                        'started_at' => $in->toDateTimeString(), 'last_seen_at' => $seen->toDateTimeString(),
                        'ended_at' => ($out ?? $seen->copy()->addMinutes(30))->toDateTimeString(), 'ended_by' => null, 'end_reason' => $out ? 'logout' : 'idle'];
                }
            }
        }

        // Failed attempts and the odd ones.
        $unknown = '192.0.2.77';
        foreach (['22:13:04', '22:13:49', '22:14:31', '22:15:20', '22:16:02'] as $t) {
            $add('2026-11-04 ' . $t, 'administrator', 'failed', $unknown, 'bot', null);
        }
        $add('2026-11-04 22:16:51', 'administrator', 'locked out', $unknown, 'bot', null);
        foreach (['2026-12-02 09:20:11', '2026-12-02 09:20:48', '2026-12-02 09:21:30'] as $at) {
            $add($at, 'admin', 'failed', '192.0.2.55', 'win', 1);
        }
        foreach (['2026-12-13 03:12:07', '2026-12-13 03:12:41', '2026-12-13 03:13:20'] as $at) {
            $add($at, 'karim', 'failed', '192.0.2.140', 'bot', $id('karim'));
        }
        $add('2026-12-13 03:14:02', 'karim', 'locked out', '192.0.2.140', 'bot', null);
        $add('2026-12-10 08:44:10', 'jahangir', 'failed', self::OFFICE_IP, 'ff', $id('jahangir'));
        $add('2026-12-10 08:44:52', 'jahangir', 'failed', self::OFFICE_IP, 'ff', $id('jahangir'));
        $add('2026-11-16 08:57:30', 'shamima', 'failed', self::OFFICE_IP, 'edge', $id('shamima'));
        $add('2026-12-06 08:35:02', 'farhana', 'failed', self::OFFICE_IP, 'edge', $id('farhana'));
        $add('2026-12-06 08:35:39', 'farhana', 'failed', self::OFFICE_IP, 'edge', $id('farhana'));

        usort($events, fn ($a, $b) => strcmp($a['created_at'], $b['created_at']));
        foreach (array_chunk($events, 150) as $chunk) {
            DB::table('login_logs')->insert($chunk);
        }

        // Sessions that were ended on purpose.
        $special = [
            ['admin_id' => $id('sabbir'), 'ip' => '198.51.100.47', 'ua' => 'win', 'start' => '2026-12-03 16:05:00', 'seen' => '2026-12-03 16:40:00', 'end' => '2026-12-03 18:20:00', 'by' => $id('karim'), 'why' => 'manager'],
            ['admin_id' => $id('rubel'), 'ip' => '198.51.100.71', 'ua' => 'iphone', 'start' => '2026-11-18 07:50:00', 'seen' => '2026-11-18 09:30:00', 'end' => '2026-11-18 09:31:00', 'by' => $id('rubel'), 'why' => 'self'],
            ['admin_id' => $id('farhana'), 'ip' => self::OFFICE_IP, 'ua' => 'edge', 'start' => '2026-12-06 08:36:00', 'seen' => '2026-12-06 08:52:00', 'end' => '2026-12-06 08:52:30', 'by' => $id('farhana'), 'why' => 'password'],
        ];
        foreach ($special as $s) {
            $sessions[] = ['admin_id' => $s['admin_id'], 'session_key' => Str::random(40), 'ip' => $s['ip'], 'user_agent' => self::UA[$s['ua']], 'started_at' => $s['start'],
                'last_seen_at' => $s['seen'], 'ended_at' => $s['end'], 'ended_by' => $s['by'], 'end_reason' => $s['why']];
        }
        usort($sessions, fn ($a, $b) => strcmp($a['started_at'], $b['started_at']));
        foreach (array_chunk($sessions, 100) as $chunk) {
            DB::table('admin_sessions')->insert($chunk);
        }

        foreach ($lastLogin as $user => $at) {
            DB::table('admins')->where('id', $id($user))->update(['last_login_at' => $at]);
        }
        // The console sign-ins that Demo::boot() adds on every stage are not office sign-ins.
        DB::table('login_logs')->where('user_agent', 'Symfony')->delete();
    }
}
