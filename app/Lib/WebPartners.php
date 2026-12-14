<?php

namespace App\Lib;

use App\Models\Setting\Frontend;
use Illuminate\Support\Str;

/** Technology partners (the `partners_section` CMS section) for the public site. */
class WebPartners
{
    public static function content(): ?object
    {
        return Frontend::where('data_keys', 'partners_section.content')->latest('id')->first()?->data_values;
    }

    /** @return array<int, array{name:?string,tagline:?string,logo:?string,url:?string}> */
    public static function items(): array
    {
        return Frontend::where('data_keys', 'partners_section.element')->orderBy('id')->get()->map(function ($row) {
            $d = $row->data_values;
            $logo = @$d->logo && is_file(public_path('assets/images/frontend/partners_section/' . $d->logo))
                ? asset('assets/images/frontend/partners_section/' . $d->logo)
                : null;
            $url = trim((string) @$d->url);

            return [
                'name' => @$d->name,
                'tagline' => @$d->tagline,
                'logo' => $logo,
                'url' => $url === '' ? null : (Str::startsWith($url, ['http://', 'https://', '#', 'mailto:', 'tel:']) ? $url : url($url)),
            ];
        })->all();
    }
}
