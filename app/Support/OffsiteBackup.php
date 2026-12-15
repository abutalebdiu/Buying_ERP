<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * A second copy of each backup somewhere other than this server, so a lost or broken server does not take
 * the backups with it. Two kinds of place, both without extra packages:
 *  - ftp: an FTP account on another server (FTPS, i.e. encrypted, by default), e.g. a second hosting account or a NAS;
 *  - s3:  any S3-compatible storage (Amazon S3, Cloudflare R2, Backblaze B2, Wasabi, DigitalOcean Spaces ...).
 * Passwords and secret keys are kept encrypted with the app key, never shown again on the page.
 */
class OffsiteBackup
{
    public const TARGETS = ['off' => 'Off: keep backups on this server only', 'ftp' => 'FTP / FTPS server', 's3' => 'S3-compatible storage'];

    /** key => [label, rules, type, default]. "secret" fields are encrypted and left unchanged when the box is empty. */
    public const SETTINGS = [
        'backup.offsite' => ['Copy each backup to', ['required', 'in:off,ftp,s3'], 'text', 'off'],
        'backup.offsite_keep' => ['Backups to keep there', ['required', 'integer', 'min:1', 'max:365'], 'number', '30'],
        'backup.ftp_host' => ['FTP server', ['nullable', 'required_if:backup_offsite,ftp', 'string', 'max:191', 'regex:/^[A-Za-z0-9.\-]+$/'], 'text', ''],
        'backup.ftp_port' => ['FTP port', ['nullable', 'integer', 'min:1', 'max:65535'], 'number', '21'],
        'backup.ftp_user' => ['FTP user name', ['nullable', 'required_if:backup_offsite,ftp', 'string', 'max:191'], 'text', ''],
        'backup.ftp_pass' => ['FTP password', ['nullable', 'string', 'max:191'], 'secret', ''],
        'backup.ftp_path' => ['Folder there', ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9_\-\/.]*$/', 'not_regex:/\.\./'], 'text', '/erp-backups'],
        'backup.ftp_ssl' => ['Encrypted (FTPS)', ['required', 'in:0,1'], 'boolean', '1'],
        'backup.s3_endpoint' => ['S3 endpoint', ['nullable', 'required_if:backup_offsite,s3', 'url:https', 'max:191'], 'text', 'https://s3.amazonaws.com'],
        'backup.s3_region' => ['Region', ['nullable', 'required_if:backup_offsite,s3', 'string', 'max:40', 'regex:/^[a-z0-9\-]+$/'], 'text', 'us-east-1'],
        'backup.s3_bucket' => ['Bucket', ['nullable', 'required_if:backup_offsite,s3', 'string', 'max:63', 'regex:/^[a-z0-9.\-]+$/'], 'text', ''],
        'backup.s3_key' => ['Access key ID', ['nullable', 'required_if:backup_offsite,s3', 'string', 'max:191'], 'text', ''],
        'backup.s3_secret' => ['Secret access key', ['nullable', 'string', 'max:191'], 'secret', ''],
        'backup.s3_prefix' => ['Folder in the bucket', ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9_\-\/.]*$/', 'not_regex:/\.\./'], 'text', 'erp-backups'],
    ];

    public static function setting(string $key): string
    {
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');
        $v = $v === null || $v === '' ? (string) (self::SETTINGS[$key][3] ?? '') : (string) $v;
        if ((self::SETTINGS[$key][2] ?? '') === 'secret' && $v !== '') {
            try {
                return Crypt::decryptString($v);
            } catch (\Throwable $e) {
                return '';
            }
        }

        return $v;
    }

    public static function hasSecret(string $key): bool
    {
        return (string) DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value') !== '';
    }

    public static function target(): string
    {
        return self::setting('backup.offsite');
    }

    /**
     * Sends one file. Returns null when it arrived, else the problem in plain words.
     * Older copies there beyond the number to keep are removed (only files this ERP names).
     */
    public static function send(string $path): ?string
    {
        try {
            return match (self::target()) {
                'ftp' => self::ftpSend($path),
                's3' => self::s3Send($path),
                default => __('No place is set for a second copy.'),
            };
        } catch (\Throwable $e) {
            return mb_substr($e->getMessage(), 0, 180);
        }
    }

    /** Sends a small test file and removes it again. Null when both worked. */
    public static function test(): ?string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'erpt');
        file_put_contents($tmp, 'Buying ERP backup test ' . now()->toDateTimeString());
        $name = 'erp-connection-test-' . now()->format('Ymd-His') . '.txt';
        try {
            return match (self::target()) {
                'ftp' => self::ftpSend($tmp, $name, true),
                's3' => self::s3Send($tmp, $name, true),
                default => __('Choose FTP or S3 first.'),
            };
        } catch (\Throwable $e) {
            return mb_substr($e->getMessage(), 0, 180);
        } finally {
            @unlink($tmp);
        }
    }

    /** Backup files are named "<database>-YYYYMMDD-HHMMSS.sql.gz"; only such names are ever removed there. */
    private static function ours(string $name): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_\-]+-\d{8}-\d{6}\.sql\.gz$/', $name);
    }

    // ------------------------------------------------------------------ FTP

    private static function ftpSend(string $path, ?string $name = null, bool $removeAfter = false): ?string
    {
        if (! function_exists('ftp_connect')) {
            return __('This server\'s PHP has no FTP support (the ftp extension). Ask the host to turn it on, or use S3.');
        }
        $host = self::setting('backup.ftp_host');
        $port = (int) self::setting('backup.ftp_port') ?: 21;
        $ssl = self::setting('backup.ftp_ssl') === '1';
        if ($ssl && ! function_exists('ftp_ssl_connect')) {
            return __('This server\'s PHP cannot make encrypted FTP (FTPS) connections.');
        }
        $c = $ssl ? @ftp_ssl_connect($host, $port, 30) : @ftp_connect($host, $port, 30);
        if (! $c) {
            return __('Could not reach the FTP server :h on port :p.', ['h' => $host, 'p' => $port]);
        }
        try {
            if (! @ftp_login($c, self::setting('backup.ftp_user'), self::setting('backup.ftp_pass'))) {
                return __('The FTP server refused the user name or password.');
            }
            ftp_pasv($c, true);
            $dir = '/' . trim(self::setting('backup.ftp_path'), '/');
            if ($dir !== '/' && ! @ftp_chdir($c, $dir)) {
                // Make the folder, one level at a time.
                $cur = '';
                foreach (array_filter(explode('/', $dir)) as $part) {
                    $cur .= '/' . $part;
                    if (! @ftp_chdir($c, $cur)) {
                        @ftp_mkdir($c, $cur);
                    }
                }
                if (! @ftp_chdir($c, $dir)) {
                    return __('The folder :d could not be made on the FTP server.', ['d' => $dir]);
                }
            }
            $name ??= basename($path);
            if (! @ftp_put($c, $name, $path, FTP_BINARY)) {
                return __('The file could not be written on the FTP server (is the disk full or the folder read-only?).');
            }
            $size = @ftp_size($c, $name);
            if ($size !== -1 && $size !== filesize($path)) {
                @ftp_delete($c, $name);

                return __('The copy on the FTP server is not the same size as the backup.');
            }
            if ($removeAfter) {
                @ftp_delete($c, $name);

                return null;
            }
            $keep = max(1, (int) self::setting('backup.offsite_keep'));
            $files = array_values(array_filter(array_map('basename', @ftp_nlist($c, '.') ?: []), fn ($f) => self::ours($f)));
            rsort($files);
            foreach (array_slice($files, $keep) as $old) {
                @ftp_delete($c, $old);
            }

            return null;
        } finally {
            @ftp_close($c);
        }
    }

    // ------------------------------------------------------------------ S3 (Signature Version 4, plain HTTPS)

    private static function s3Send(string $path, ?string $name = null, bool $removeAfter = false): ?string
    {
        $prefix = trim(self::setting('backup.s3_prefix'), '/');
        $key = ($prefix !== '' ? $prefix . '/' : '') . ($name ?? basename($path));
        $body = fopen($path, 'rb');
        $hash = hash_file('sha256', $path);
        [$code, $resp] = self::s3('PUT', $key, [], $body, filesize($path), $hash);
        fclose($body);
        if ($code !== 200) {
            return self::s3Error($code, $resp);
        }
        if ($removeAfter) {
            self::s3('DELETE', $key);

            return null;
        }
        // Keep only the newest copies (listing at most 1000 is plenty for daily backups).
        [$code, $resp] = self::s3('GET', '', ['list-type' => '2', 'prefix' => $prefix !== '' ? $prefix . '/' : '', 'max-keys' => '1000']);
        if ($code === 200 && preg_match_all('#<Key>([^<]+)</Key>#', $resp, $m)) {
            $files = array_values(array_filter($m[1], fn ($k) => self::ours(basename(html_entity_decode($k, ENT_XML1)))));
            rsort($files);
            foreach (array_slice($files, max(1, (int) self::setting('backup.offsite_keep'))) as $old) {
                self::s3('DELETE', html_entity_decode($old, ENT_XML1));
            }
        }

        return null;
    }

    private static function s3Error(int $code, string $resp): string
    {
        preg_match('#<Code>([^<]+)</Code>#', $resp, $c);
        $what = $c[1] ?? ($code ? 'HTTP ' . $code : 'no answer');

        return match (true) {
            in_array($what, ['InvalidAccessKeyId', 'SignatureDoesNotMatch'], true) => __('The storage refused the access key or secret (:w).', ['w' => $what]),
            $what === 'NoSuchBucket' => __('There is no bucket with that name at this endpoint.'),
            $what === 'AccessDenied' => __('The key is not allowed to write to this bucket.'),
            default => __('The storage did not take the file (:w).', ['w' => $what]),
        };
    }

    /** AWS Signature Version 4 for a request that signs host, x-amz-content-sha256 and x-amz-date. */
    public static function sign(string $method, string $host, string $uriPath, string $qs, string $payloadHash, string $now, string $region, string $access, string $secret): string
    {
        $date = substr($now, 0, 8);
        $headers = ['host' => $host, 'x-amz-content-sha256' => $payloadHash, 'x-amz-date' => $now];
        $canonHeaders = implode('', array_map(fn ($k, $v) => $k . ':' . trim($v) . "\n", array_keys($headers), $headers));
        $signed = implode(';', array_keys($headers));
        $canon = implode("\n", [$method, $uriPath, $qs, $canonHeaders, $signed, $payloadHash]);
        $scope = "$date/$region/s3/aws4_request";
        $toSign = "AWS4-HMAC-SHA256\n$now\n$scope\n" . hash('sha256', $canon);
        $k = hash_hmac('sha256', $date, 'AWS4' . $secret, true);
        $k = hash_hmac('sha256', $region, $k, true);
        $k = hash_hmac('sha256', 's3', $k, true);
        $k = hash_hmac('sha256', 'aws4_request', $k, true);

        return "AWS4-HMAC-SHA256 Credential=$access/$scope, SignedHeaders=$signed, Signature=" . hash_hmac('sha256', $toSign, $k);
    }

    /** One signed S3 request. Returns [HTTP status, response body]. */
    private static function s3(string $method, string $key, array $query = [], $body = null, int $size = 0, ?string $payloadHash = null): array
    {
        $endpoint = rtrim(self::setting('backup.s3_endpoint'), '/');
        $region = self::setting('backup.s3_region');
        $bucket = self::setting('backup.s3_bucket');
        $access = self::setting('backup.s3_key');
        $secret = self::setting('backup.s3_secret');
        $u = parse_url($endpoint);
        if (($u['scheme'] ?? '') !== 'https' || empty($u['host'])) {
            throw new \RuntimeException(__('The S3 endpoint has to start with https://'));
        }
        // Path-style addressing (https://endpoint/bucket/key) works with every S3-compatible service.
        $host = $u['host'] . (isset($u['port']) ? ':' . $u['port'] : '');
        $uriPath = '/' . rawurlencode($bucket) . ($key !== '' ? '/' . implode('/', array_map('rawurlencode', explode('/', $key))) : '/');
        ksort($query);
        $qs = implode('&', array_map(fn ($k, $v) => rawurlencode($k) . '=' . rawurlencode($v), array_keys($query), $query));

        $now = gmdate('Ymd\THis\Z');
        $payloadHash ??= hash('sha256', '');
        $auth = self::sign($method, $host, $uriPath, $qs, $payloadHash, $now, $region, $access, $secret);

        $ch = curl_init($u['scheme'] . '://' . $host . $uriPath . ($qs !== '' ? '?' . $qs : ''));
        $h = ['Authorization: ' . $auth, 'x-amz-content-sha256: ' . $payloadHash, 'x-amz-date: ' . $now];
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 900, CURLOPT_CONNECTTIMEOUT => 20]);
        if ($method === 'PUT') {
            curl_setopt_array($ch, [CURLOPT_UPLOAD => true, CURLOPT_INFILE => $body, CURLOPT_INFILESIZE => $size]);
            $h[] = 'Content-Type: application/octet-stream';
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $h);
        $resp = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($code === 0) {
            throw new \RuntimeException(__('Could not reach the storage: :e', ['e' => $err ?: 'no answer']));
        }

        return [$code, $resp];
    }
}
