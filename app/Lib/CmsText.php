<?php

namespace App\Lib;

use Illuminate\Support\Facades\File;

/**
 * The one place that decides what HTML an admin may store and the site may render.
 *
 * Two rules, and they are the whole of it:
 *
 *  1. **Entities are decoded BEFORE purifying, never after.** The old code in
 *     `FrontendController` did `htmlspecialchars_decode($purifier->purify($in))`,
 *     which is a complete bypass: HTMLPurifier leaves `&lt;script&gt;` alone
 *     because it is *text*, and the decode afterwards turns that text back into
 *     a live `<script>` tag. Typing `&lt;script&gt;alert(1)&lt;/script&gt;` into
 *     any CMS field put working script on the public site. Decode first and the
 *     purifier sees a tag and removes it.
 *
 *  2. **The field type decides whether HTML is meant at all.** `sections.json`
 *     already says: `textarea-nic` is the rich editor, everything else is a
 *     plain box. A plain field is stored as plain text — tags stripped, not
 *     escaped — so it can never carry markup whatever a future template does
 *     with it. Only a rich field keeps HTML, and only the purifier's HTML.
 *
 * Both ends go through here. Sanitising on the way in is what makes the stored
 * row safe; sanitising on the way out is what makes rows written before this
 * existed — or written straight to the database — safe too. `html()` memoises
 * per request, so a page that renders the same value twice purifies it once.
 */
class CmsText
{
    /**
     * The `sections.json` field types that are meant to hold HTML.
     *
     * `icon` fields are declared `text` and legitimately hold `<i class="fa …">`,
     * so the two section blades that render an icon purify on output instead —
     * a plain field still may not carry markup through the form.
     */
    public const HTML_TYPES = [
        'textarea-nic',
        'textarea-nic-optional',
        // `icon` exists in the element form and the element list for exactly one
        // purpose — holding `<i class="fa …"></i>`. No section declares it today,
        // but if one does, stripping the tag would be the wrong answer.
        'icon',
        'icon-optional',
    ];

    private static ?\HTMLPurifier $purifier = null;

    /** @var array<string,string> */
    private static array $memo = [];

    /**
     * Rich text: what an admin typed in the editor, with anything that can run
     * removed. Safe to render with `{!! … !!}`.
     */
    public static function html($value): string
    {
        $value = (string) $value;

        if ($value === '' || !str_contains($value, '<') && !str_contains($value, '&')) {
            return $value;
        }

        $key = md5($value);
        if (isset(self::$memo[$key])) {
            return self::$memo[$key];
        }

        // Decode first (see rule 1), then purify. Numeric and named entities
        // both, and ENT_QUOTES so `&#x3C;` and `&quot;` cannot smuggle a tag
        // or an attribute boundary past the purifier either.
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return self::$memo[$key] = self::purifier()->purify($decoded);
    }

    /**
     * Plain text: no markup at all, stored and rendered as the characters the
     * admin typed. Render with `{{ … }}`.
     */
    public static function plain($value): string
    {
        $value = (string) $value;

        if ($value === '') {
            return $value;
        }

        // Decoded first, for the same reason as html(): `&lt;b&gt;` is markup
        // somebody wrote, and strip_tags() would not see it.
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // A line break is content, not markup. Pasted feature lists are
        // `• one<br />• two`, and stripping the tags without this turns the
        // whole list into one run-on sentence — which matters, because the
        // product page splits that field on newlines to make its bullets.
        $value = preg_replace('#<\s*br\s*/?\s*>#i', "\n", $value);
        $value = preg_replace('#</\s*(p|div|li|tr|h[1-6]|blockquote|section|article)\s*>#i', "\n", $value);

        // Stripped, not escaped — `{{ }}` escapes it on the way out.
        $text = preg_replace("/\n{3,}/", "\n\n", strip_tags($value));

        return trim($text, "\n");
    }

    /** True when `sections.json` declares this field as the rich editor. */
    public static function isHtmlField($declaredType): bool
    {
        return is_string($declaredType) && in_array($declaredType, self::HTML_TYPES, true);
    }

    /** Clean one posted value according to the type `sections.json` declares for it. */
    public static function sanitize($value, $declaredType): string
    {
        return self::isHtmlField($declaredType) ? self::html($value) : self::plain($value);
    }

    /**
     * One line of a rich field for an admin list — the text, no markup, no
     * `{!! !!}`. An admin table showing raw HTML is both unreadable and a
     * second place for script to land.
     */
    public static function excerpt($value, int $limit = 80): string
    {
        // A space where the tag was, or `…catalog</h2><p>Spec…` reads as
        // "catalogSpec".
        $spaced = preg_replace('/<[^>]*>/', ' ', (string) $value);
        $text = trim(preg_replace('/\s+/u', ' ', self::plain($spaced)));

        return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit) . '…' : $text;
    }

    public static function purifier(): \HTMLPurifier
    {
        if (self::$purifier) {
            return self::$purifier;
        }

        $config = \HTMLPurifier_Config::createDefault();

        // Out of vendor/. HTMLPurifier writes its parsed definitions here, and
        // a composer update should not throw them away or fail on a read-only
        // vendor directory.
        $cache = storage_path('framework/cache/htmlpurifier');
        File::ensureDirectoryExists($cache);
        $config->set('Cache.SerializerPath', $cache);

        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');

        // `target="_blank"` on a link is a thing admins ask for and the default
        // doctype strips. `noopener` is added because `_blank` without it hands
        // the opened page a handle on ours.
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.TargetNoopener', true);
        $config->set('HTML.TargetNoreferrer', true);

        // No `javascript:`. The default list is wider than anything a product
        // description needs. `data:` stays because an editor paste can carry an
        // inline image, and HTMLPurifier's own data handler decodes the payload
        // and accepts it only if it really is a png/gif/jpeg.
        $config->set('URI.AllowedSchemes', [
            'http' => true, 'https' => true, 'mailto' => true, 'tel' => true, 'data' => true,
        ]);

        // An id attribute on CMS content can collide with the page's own
        // elements and break JS that looks one up by id.
        $config->set('Attr.EnableID', false);

        self::$purifier = new \HTMLPurifier($config);

        return self::$purifier;
    }

    /** For the harnesses: forget the per-request memo. */
    public static function flush(): void
    {
        self::$memo = [];
    }
}
