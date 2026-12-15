<?php

namespace App\Http\Controllers\Admin\Website;

use App\Http\Controllers\Controller;
use App\Lib\AiCrawlers;
use App\Lib\Seo;
use App\Lib\Tracking;
use App\Models\Setting\GeneralSetting;
use Illuminate\Http\Request;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class SeoController extends Controller
{
    public function index()
    {
        return view('admin.website_seo.index', [
            'settings' => Seo::settings(),
            'shareImage' => Seo::defaultImage(),
        ]);
    }

    public function update(Request $request)
    {
        // Pasting the whole meta tag is the natural mistake, so take the code out of it.
        $request->merge(collect(Tracking::FIELDS)->keys()
            ->mapWithKeys(fn ($key) => [$key => Tracking::clean((string) $request->input($key))])->all());

        $rules = [
            'pages'               => 'nullable|array',
            'pages.*.title'       => 'nullable|string|max:120',
            'pages.*.description' => 'nullable|string|max:300',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
        $names = [];
        foreach (Tracking::FIELDS as $key => [$label, $pattern]) {
            $rules[$key] = ['nullable', 'string', 'regex:' . $pattern];
            $names[$key] = $label;
        }
        foreach (array_keys(AiCrawlers::GROUPS) as $key) {
            $rules[$key] = 'nullable|in:allow,block';
        }
        $request->validate($rules, [], $names);

        $settings = Seo::settings();

        foreach (array_keys(Tracking::FIELDS) as $key) {
            $settings[$key] = $request->input($key) ?: null;
        }

        // Allowed is the normal state, so only a refusal is stored.
        foreach (array_keys(AiCrawlers::GROUPS) as $key) {
            $settings[$key] = $request->input($key) === 'block' ? 'block' : null;
        }

        $pages = [];
        foreach (array_keys(Seo::PAGES) as $route) {
            // Route names contain dots, so the form sends them with a dash.
            $input = (array) $request->input('pages.' . str_replace('.', '-', $route), []);
            $page = array_filter([
                'title'       => trim(strip_tags((string) ($input['title'] ?? ''))),
                'description' => trim(strip_tags((string) ($input['description'] ?? ''))),
            ]);
            if ($page) {
                $pages[$route] = $page;
            }
        }
        $settings['pages'] = $pages;

        $old = basename((string) ($settings['image'] ?? ''));

        if ($request->hasFile('image')) {
            $name = 'share-' . uniqid() . '.jpg';
            $folder = public_path('assets/images/seo');
            if (!is_dir($folder)) {
                mkdir($folder, 0755, true);
            }
            (new ImageManager(new Driver()))->decodePath($request->file('image')->getPathname())
                ->cover(1200, 630)->encodeUsingFormat(Format::JPEG, quality: 85)->save($folder . '/' . $name);
            $settings['image'] = $name;
        } elseif ($request->boolean('remove_image')) {
            $settings['image'] = null;
        }

        $general = GeneralSetting::firstOrFail();
        $general->web_seo = array_filter($settings);
        $general->save();

        // Only files this screen made are ever removed.
        if ($old !== '' && $old !== ($settings['image'] ?? '') && str_starts_with($old, 'share-')) {
            @unlink(public_path('assets/images/seo/' . $old));
        }

        return back()->withNotify([['success', 'SEO settings saved']]);
    }
}
