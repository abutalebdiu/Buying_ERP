<?php

use Carbon\Carbon;
use App\Lib\Captcha;
use App\Notify\Notify;
use App\Lib\ClientInfo;


use App\Lib\FileManager;
use App\Constants\Status;
use Illuminate\Support\Str;
use App\Models\Setting\Frontend;
use App\Models\Setting\Extension;
use Illuminate\Support\Facades\Cache;
use App\Models\Setting\GeneralSetting;
use Illuminate\Support\Facades\Session;

function getIpInfo()
{
    $ipInfo = ClientInfo::ipInfo();
    return $ipInfo;
}

function osBrowser()
{
    $osBrowser = ClientInfo::osBrowser();
    return $osBrowser;
}

function getRealIP()
{
    // SEC-09: the address Laravel resolves. X-Forwarded-For, Client-IP and
    // CF-Connecting-IP are read only when the sender is a trusted proxy
    // (TRUSTED_PROXIES); a visitor can no longer write their own address.
    $ip = request()->ip() ?: ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    if ($ip == '::1') {
        $ip = '127.0.0.1';
    }

    return $ip;
}

function gs($key = null)
{
    $general = Cache::get('GeneralSetting');

    if (!$general) {
        // AppServiceProvider::boot() calls gs() to share $general with every
        // view, so this runs before anything else — including before the
        // database exists. Letting the query throw takes the whole application
        // down during a migration, and made every test error in bootstrap.
        try {
            $general = GeneralSetting::first();
        } catch (\Throwable $e) {
            return null;
        }

        if ($general) {
            Cache::put('GeneralSetting', $general);
        }
    }

    // An unconditional `$general = GeneralSetting::first();` used to sit here,
    // which threw the cached row away and re-queried on every one of the 113
    // gs() call sites. GeneralSetting::saved() already forgets the cache, so
    // the re-read bought nothing.

    if ($key) {
        return @$general->$key;
    }

    return $general;
}

function appendQuery($key, $value)
{
    return request()->fullUrlWithQuery([$key => $value]);
}

function siteFavicon()
{
    return getImage(getFilePath('logoIcon') . '/favicon.png');
}

function siteLogo($type = null)
{
    $name = $type ? "/logo_$type.png" : '/logo.png';
    return getImage(getFilePath('logoIcon') . $name);
}

function getImage($image, $size = null)
{
    $clean = '';
    if (file_exists($image) && is_file($image)) {
        return asset($image) . $clean;
    }
    return asset('assets/images/default.png');
}

/**
 * Does this frontend value name an image file rather than a piece of text?
 *
 * LanguageController::getKeys() harvests translatable strings out of
 * frontends.data_values and must not offer image filenames for translation.
 * Both this and isHtml() were called there but had never been defined, so the
 * "Get Keys" button answered 500.
 */
function isImage($value)
{
    if (!is_string($value) || trim($value) === '') {
        return false;
    }

    return (bool) preg_match('/\.(jpe?g|png|gif|bmp|webp|svg|ico|avif)(\?.*)?$/i', trim($value));
}

/** Does this frontend value carry markup? Those are editor blobs, not labels. */
function isHtml($value)
{
    if (!is_string($value)) {
        return false;
    }

    return $value !== strip_tags($value);
}

function getFilePath($key)
{
    return fileManager()->$key()->path;
}

function fileManager()
{
    return new FileManager();
}

function getFileSize($key)
{
    return fileManager()->$key()->size;
}

function getContent($dataKeys, $singleQuery = false, $limit = null, $orderById = false)
{

    if ($singleQuery) {
        $content = Frontend::where('data_keys', $dataKeys)->orderBy('id', 'desc')->first();
    } else {

        $article = Frontend::when($limit != null, function ($q) use ($limit) {
            return $q->limit($limit);
        });
        if ($orderById) {
            $content = $article->where('data_keys', $dataKeys)->orderBy('id')->get();
        } else {
            $content = $article->where('data_keys', $dataKeys)->orderBy('id', 'desc')->get();
        }
    }
    return $content;
}

function verifyCaptcha()
{
    return Captcha::verify();
}

function notify($user, $templateName, $shortCodes = null, $sendVia = null, $createLog = true)
{
    $general = gs();
    $globalShortCodes = [
        'site_name' => $general->site_name,
        'site_currency' => $general->cur_text,
        'currency_symbol' => $general->cur_sym,
    ];

    if (gettype($user) == 'array') {
        $user = (object) $user;
    }

    $shortCodes = array_merge($shortCodes ?? [], $globalShortCodes);

    $notify = new Notify($sendVia);
    $notify->templateName = $templateName;
    $notify->shortCodes = $shortCodes;
    $notify->user = $user;
    $notify->createLog = $createLog;
    $notify->userColumn = isset($user->id) ? $user->getForeignKey() : 'user_id';
    $notify->send();
}

function verificationCode($length)
{
    if ($length == 0) {
        return 0;
    }

    $min = pow(10, $length - 1);
    $max = (int) ($min - 1) . '9';
    return random_int($min, $max);
}

function showEmailAddress($email)
{
    $endPosition = strpos($email, '@') - 1;
    return substr_replace($email, '***', 1, $endPosition);
}

function getNumber($length = 8)
{
    $characters = '1234567890';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

function urlPath($routeName, $routeParam = null)
{
    if ($routeParam == null) {
        $url = route($routeName);
    } else {
        $url = route($routeName, $routeParam);
    }
    $basePath = route('home');
    $path = str_replace($basePath, '', $url);
    return $path;
}

function menuActive($routeName)
{
    if ($routeName) {
        $class = 'mm-active';
        if (is_array($routeName)) {
            foreach ($routeName as $key => $value) {
                if (request()->routeIs($routeName)) {
                    return $class;
                }
            }
        } else {
            if (request()->routeIs($routeName)) {
                return $class;
            }
        }
    }
}

function getPaginate($paginate = 20)
{
    return $paginate;
}

function paginateLinks($data)
{
    return $data->appends(request()->all())->links();
}

function showDateTime($date, $format = 'Y-m-d h:i A')
{
    $lang = session()->get('lang');
    Carbon::setlocale($lang);
    return Carbon::parse($date)->translatedFormat($format);
}
function diffForHumans($date)
{
    $lang = session()->get('lang');
    Carbon::setlocale($lang);
    return Carbon::parse($date)->diffForHumans();
}

function showAmount($amount, $decimal = 2, $separate = true, $exceptZeros = false)
{
    $separator = '';
    if ($separate) {
        $separator = ',';
    }
    $printAmount = number_format($amount, $decimal, '.', $separator);
    if ($exceptZeros) {
        $exp = explode('.', $printAmount);
        if ($exp[1] * 1 == 0) {
            $printAmount = $exp[0];
        } else {
            $printAmount = rtrim($printAmount, '0');
        }
    }
    return $printAmount;
}

function fileUploader($file, $location, $size = null, $old = null, $thumb = null)
{

    $fileManager = new FileManager($file);
    $fileManager->path = $location;
    $fileManager->size = $size;
    $fileManager->old = $old;
    $fileManager->thumb = $thumb;
    $fileManager->upload();
    return $fileManager->filename;
}

function strLimit($title = null, $length = 10)
{
    return Str::limit($title, $length);
}

function keyToTitle($text)
{
    return ucfirst(preg_replace("/[^A-Za-z0-9 ]/", ' ', $text));
}

function getPageSections($arr = false)
{
    $jsonUrl = resource_path('views/') . 'sections.json';
    $sections = json_decode(file_get_contents($jsonUrl));
    if ($arr) {
        $sections = json_decode(file_get_contents($jsonUrl), true);
        ksort($sections);
    }
    return $sections;
}
function titleToKey($text)
{
    return strtolower(str_replace(' ', '_', $text));
}
function slug($string)
{
    return Illuminate\Support\Str::slug($string);
}

function loadCustomCaptcha($width = '100%', $height = 46, $bgColor = '#003')
{
    return Captcha::customCaptcha($width, $height, $bgColor);
}

function loadReCaptcha()
{
    return Captcha::reCaptcha();
}

function showMobileNumber($number)
{
    $length = strlen($number);
    return substr_replace($number, '***', 2, $length - 4);
}

function loadExtension($key)
{
    $extension = Extension::where('act', $key)->where('status', Status::ENABLE)->first();
    return $extension ? $extension->generateScript() : '';
}


if (!function_exists('statusButton')) {
    function statusButton($status)
    {
        switch ($status) {
            case 'Active':
                $color = 'success';
                break;
            case 'Paid':
                $color = 'success';
                break;
            case 'Approved':
                $color = 'success';
                break;
            case 'Settled':
                $color = 'success';
                break;
            case 'Unpaid':
                $color = 'danger';
                break;
            case 'Inactive':
                $color = 'danger';
                break;
            case 'Pending':
                $color = 'warning';
                break;
            case 'Deleted':
                $color = 'danger';
                break;
            default:
                $color = 'warning';
        }


        return $color;
    }
}

function bn2en($number)
{
    $bn = ["১", "২", "৩", "৪", "৫", "৬", "৭", "৮", "৯", "০"];
    $en = ["1", "2", "3", "4", "5", "6", "7", "8", "9", "0"];

    $converted = str_replace($bn, $en, $number);

    return $converted;
}


function en2bn($number)
{
    $bn = ["১", "২", "৩", "৪", "৫", "৬", "৭", "৮", "৯", "০"];
    $en = ["1", "2", "3", "4", "5", "6", "7", "8", "9", "0"];

    return str_replace($en, $bn, $number ?? '');
}

/**
 * Can the signed-in admin reach any of these routes?
 *
 * The same check `AdminPermissionMiddleware` runs, for deciding whether to draw
 * a link at all. **Not** `@can()` — this application defines no Gates (see C2
 * in docs/audit-2026-11-30.md), so `@can()` is false for everybody including
 * the super admin.
 *
 * Several names means "any of them", so a dropdown can ask about its children
 * and hide itself when all of them are refused.
 */
function adminCan(string ...$routeNames): bool
{
    if (!auth('admin')->check()) {
        return false;
    }

    foreach ($routeNames as $name) {
        if (\App\Models\Role::hasPermission($name)) {
            return true;
        }
    }

    return false;
}


/**
 * asset() with the file's modification time as ?v=.
 *
 * public/.htaccess lets browsers keep CSS and JS for a long time (UX-05); the ?v= is
 * what makes that safe, because editing the file changes the URL. Use it for every
 * stylesheet and script a layout loads. A path that is not a file on disk is returned
 * unversioned (never a fatal error in a view).
 */
function assetv(string $path): string
{
    $file = public_path($path);
    $time = is_file($file) ? @filemtime($file) : false;

    return asset($path) . ($time ? '?v=' . $time : '');
}

/**
 * Does a rendered screen need a library? True when its own text mentions $needle, or when it
 * loads a local script whose source does (document-form.js calls select2 without the page
 * ever saying so). Used by the admin and employee layouts to load select2 and nicEdit only
 * where something calls them (UX-05). Results are kept for the request.
 */
function pageUsesAsset(string $html, string $needle): bool
{
    if (stripos($html, $needle) !== false) {
        return true;
    }
    if (!preg_match_all('/<script\b[^>]*\bsrc=["\']([^"\']+)["\']/i', $html, $matches)) {
        return false;
    }

    static $memo = [];
    foreach ($matches[1] as $src) {
        $path = (string) parse_url($src, PHP_URL_PATH);
        $at = strpos($path, '/assets/');
        if ($at === false || str_contains($path, '..')) {
            continue;
        }
        $file = public_path(substr($path, $at + 1));
        $key = $file . '|' . $needle;
        if (!array_key_exists($key, $memo)) {
            $memo[$key] = is_file($file) && stripos((string) file_get_contents($file), $needle) !== false;
        }
        if ($memo[$key]) {
            return true;
        }
    }

    return false;
}
