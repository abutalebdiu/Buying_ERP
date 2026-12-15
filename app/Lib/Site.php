<?php

namespace App\Lib;

use App\Models\Setting\Frontend;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Reads the export website's content (Website → Edit Website Content) for the
 * public pages, in English or Bangla.
 *
 * Every text field has an optional Bangla twin named `<field>_bn`. When the
 * visitor switches to Bangla and the twin is filled, it is shown; otherwise the
 * English text is, so a half-translated site never shows empty boxes.
 */
class Site
{
    /** The illustrations a product group can use when it has no photo (see web.partials.garment). */
    public const ICONS = ['tshirt', 'shirt', 'sweater', 'denim', 'jacket', 'kids', 'active', 'home', 'dress', 'under'];

    private static array $contentCache = [];

    public static function isBn(): bool
    {
        return app()->getLocale() === 'bn';
    }

    /** A field in the visitor's language; null when neither language has it. */
    public static function t($data, string $field): ?string
    {
        if (!$data) {
            return null;
        }
        $data = (object) $data;
        if (self::isBn()) {
            $bn = trim((string) ($data->{$field . '_bn'} ?? ''));
            if ($bn !== '') {
                return $bn;
            }
        }
        $value = $data->{$field} ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    /** A multi-line field as a list of lines, with any bullet the editor typed removed. */
    public static function lines($data, string $field): array
    {
        $text = (string) self::t($data, $field);
        $lines = preg_split('/\r\n|\r|\n|<br\s*\/?>/i', strip_tags($text, '<br>')) ?: [];

        return array_values(array_filter(array_map(fn ($l) => trim(preg_replace('/^[\s•·▪●\-\*]+/u', '', $l)), $lines)));
    }

    /** Paragraphs of a plain multi-line field. */
    public static function paragraphs($data, string $field): array
    {
        $text = trim((string) self::t($data, $field));

        return $text === '' ? [] : array_values(array_filter(array_map('trim', preg_split('/\n\s*\n|\r\n\s*\r\n/', $text))));
    }

    public static function content(string $section): ?object
    {
        return self::$contentCache[$section] ??= Frontend::where('data_keys', $section . '.content')->latest('id')->first()?->data_values ?: null;
    }

    public static function elements(string $section): Collection
    {
        return Frontend::where('data_keys', $section . '.element')->orderBy('id')->get();
    }

    public static function settings(): ?object
    {
        return self::content('site_settings');
    }

    public static function name(): string
    {
        return trim((string) self::t(self::settings(), 'company_name')) ?: (string) (gs('site_name') ?: config('app.name'));
    }

    /** The company's name in English, for titles and structured data. */
    public static function englishName(): string
    {
        return trim((string) @self::settings()->company_name) ?: (string) (gs('site_name') ?: config('app.name'));
    }

    /** An uploaded section picture, or null when none is there. */
    public static function image(string $section, ?string $file): ?string
    {
        $file = basename((string) $file);
        if ($file === '' || !is_file(public_path('assets/images/frontend/' . $section . '/' . $file))) {
            return null;
        }

        return asset('assets/images/frontend/' . $section . '/' . $file);
    }

    public static function logo(): ?string
    {
        return self::image('site_settings', @self::settings()->logo);
    }

    /** Product groups (knitwear, woven, …) in tree order, in the visitor's language. */
    public static function categories(): Collection
    {
        $rows = self::elements('product_categories')->keyBy('id');

        return ProductCategories::tree()->map(function ($c) use ($rows) {
            $data = @$rows[$c['id']]->data_values;
            $icon = (string) @$data->icon;

            return $c + [
                'name' => self::t($data, 'title') ?: $c['title'],
                'text' => (string) self::t($data, 'description'),
                'icon' => in_array($icon, self::ICONS, true) ? $icon : 'tshirt',
                'image' => self::image('product_categories', @$data->image ?: @$data->logo),
            ];
        })->values();
    }

    /** Product lines shown on the website. */
    public static function products(): Collection
    {
        $categories = self::categories()->keyBy('id');

        return self::elements('products')->map(function ($row) use ($categories) {
            $d = $row->data_values;
            $category = $categories[(int) @$d->category_id] ?? null;

            return [
                'id' => $row->id,
                'name' => (string) (self::t($d, 'name') ?: @$d->title),
                'name_en' => (string) (@$d->name ?: @$d->title),
                'description' => strip_tags((string) self::t($d, 'description')),
                'fabrics' => (string) self::t($d, 'fabrics'),
                'sizes' => (string) @$d->sizes,
                'moq' => (string) self::t($d, 'moq'),
                'lead_time' => (string) self::t($d, 'lead_time'),
                'features' => self::lines($d, 'features'),
                'image' => self::image('products', @$d->image),
                'category_id' => $category['id'] ?? 0,
                'category' => $category['name'] ?? '',
                'icon' => $category['icon'] ?? 'tshirt',
                'seo_title' => trim((string) @$d->seo_title),
                'meta_description' => trim((string) @$d->meta_description),
                'url' => route('products.show', $row->id),
                'updated_at' => $row->updated_at,
            ];
        })->filter(fn ($p) => $p['name'] !== '')->values();
    }

    /** WhatsApp link for the floating button, with an optional first message. */
    public static function whatsapp(?string $message = null): ?string
    {
        return WhatsApp::link(@self::settings()->whatsapp, $message ?: 'Hello, I would like to discuss an order.');
    }

    public static function phoneHref(?string $phone): string
    {
        return 'tel:' . preg_replace('/[^0-9+]/', '', (string) $phone);
    }

    public static function excerpt(?string $text, int $limit = 140): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text))), $limit);
    }
}
