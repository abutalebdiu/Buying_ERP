<?php

namespace Database\Seeders\Demo;

use App\Models\Admin;
use App\Models\System\Attachment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Small helpers shared by the CRM / dashboard / approvals / system parts of stage "CrmSystemSeeder":
 * look-ups by code, "do this as that person at that time", and tiny real files (PDF, PNG) for the attachments.
 */
class CrmSystemKit
{
    /** @var array<string, Admin> */
    private static array $admins = [];

    public static function admin(string $username): int
    {
        return Demo::id('admins', 'username', $username);
    }

    /** Employee id from the number in EMP-0nn. */
    public static function emp(int $n): int
    {
        return Demo::id('employees', 'emp_id', sprintf('EMP-%03d', $n));
    }

    public static function buyer(string $short): int
    {
        return Demo::id('users', 'short_company_name', $short);
    }

    public static function party(string $code): int
    {
        return Demo::id('users', 'code', $code);
    }

    public static function orderId(string $po): int
    {
        return Demo::id('orders', 'po_number', $po);
    }

    /**
     * Runs $fn as if it were $when and as the admin $username signed in: created_at and the audit trail
     * then read like the screens. (Never nest it, and never call Demo::at inside: the inner call would clear the clock.)
     */
    public static function act(string $when, string $username, callable $fn)
    {
        $guard = Auth::guard('admin');
        $before = $guard->user();
        $guard->setUser(self::$admins[$username] ??= Admin::findOrFail(self::admin($username)));
        try {
            return Demo::at($when, $fn);
        } finally {
            if ($before) {
                $guard->setUser($before);
            }
        }
    }

    /** Admin 1 is signed in again (it is what Demo::boot leaves). */
    public static function backToAdmin(): void
    {
        Auth::guard('admin')->setUser(Admin::findOrFail(1));
    }

    /** Whether a table exists and has rows (other stages may or may not have run before this one). */
    public static function has(string $table): bool
    {
        return Schema::hasTable($table) && DB::table($table)->exists();
    }

    /** The first $n ids of a table, oldest first, not soft-deleted. */
    public static function firstIds(string $table, int $n = 1): array
    {
        if (! Schema::hasTable($table)) {
            return [];
        }
        $q = DB::table($table)->orderBy('id');
        if (Schema::hasColumn($table, 'deleted_at')) {
            $q->whereNull('deleted_at');
        }

        return $q->limit($n)->pluck('id')->map(fn ($i) => (int) $i)->all();
    }

    public static function bdt(float $x): string
    {
        return number_format($x, 0);
    }

    /* ---------------------------------------------------------------- tiny files */

    private static function ascii(string $s): string
    {
        return preg_replace('/[^\x20-\x7E]/', '?', $s);
    }

    /** A one-page PDF with a heading and lines of text (a few hundred bytes to 2 KB). */
    public static function pdf(string $title, array $lines): string
    {
        $esc = fn (string $s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], self::ascii($s));
        $c = 'BT /F1 15 Tf 50 790 Td (' . $esc($title) . ") Tj ET\n";
        $y = 762;
        foreach ($lines as $line) {
            $c .= "BT /F1 10 Tf 50 $y Td (" . $esc($line) . ") Tj ET\n";
            $y -= 15;
        }
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 5 0 R /Resources << /Font << /F1 4 0 R >> >> >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => '<< /Length ' . strlen($c) . " >>\nstream\n" . $c . 'endstream',
        ];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $n => $body) {
            $offsets[$n] = strlen($out);
            $out .= "$n 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }

        return $out . "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }

    /** A small PNG (a colour swatch or a photo stand-in) with a label; 1-3 KB. */
    public static function png(string $label, array $rgb, string $sub = ''): string
    {
        $im = imagecreatetruecolor(320, 200);
        imagefill($im, 0, 0, imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]));
        $shade = imagecolorallocate($im, max(0, $rgb[0] - 28), max(0, $rgb[1] - 28), max(0, $rgb[2] - 28));
        for ($i = 0; $i < 40; $i++) {
            imageline($im, mt_rand(0, 320), 0, mt_rand(0, 320), 200, $shade);
        }
        $white = imagecolorallocate($im, 255, 255, 255);
        imagestring($im, 5, 12, 12, self::ascii($label), $white);
        imagestring($im, 3, 12, 40, self::ascii($sub), $white);
        ob_start();
        imagepng($im, null, 9);

        return (string) ob_get_clean();
    }

    /**
     * Writes the file under storage/app/attachments/{type}/{id}/ (same folder the screens use) and adds the row.
     * $by is an admin username (staff upload) or null with $partyId set (the party uploaded it in the portal).
     *
     * @param  array{portal?:bool,party_id?:int}  $opt
     */
    public static function attach(string $type, int $id, string $name, string $category, string $data, string $when, ?string $by, array $opt = []): int
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(pathinfo($name, PATHINFO_FILENAME))), '-');
        $path = "attachments/$type/$id/demo-$slug.$ext";
        Storage::disk('local')->put($path, $data);
        $mime = ['pdf' => 'application/pdf', 'png' => 'image/png', 'csv' => 'text/csv', 'jpg' => 'image/jpeg'][$ext] ?? 'application/octet-stream';
        $row = [
            'attachable_type' => $type, 'attachable_id' => $id, 'category' => $category, 'file_path' => $path, 'file_name' => $name, 'mime' => $mime,
            'size_kb' => max(1, (int) ceil(strlen($data) / 1024)), 'status' => 'Active', 'entry_id' => $by ? self::admin($by) : null,
            'portal' => (int) ($opt['portal'] ?? false), 'party_id' => $opt['party_id'] ?? null,
        ];
        $make = fn () => Attachment::create($row)->id;

        return $by ? self::act($when, $by, $make) : Demo::at($when, $make);
    }
}
