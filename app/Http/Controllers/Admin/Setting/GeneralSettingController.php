<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Lib\CmsText;
use App\Constants\Status;
use Illuminate\Http\Request;


use App\Rules\FileTypeValidate;
use App\Models\Setting\Frontend;
use App\Http\Controllers\Controller;
use Intervention\Image\ImageManager;
use App\Models\Setting\GeneralSetting;
use Intervention\Image\Drivers\Gd\Driver;

class GeneralSettingController extends Controller
{
    public function index()
    {
        return view('admin.setting.general');
    }

    public function update(Request $request)
    {
        $request->validate([
            'site_name' => 'required|string|max:40',
            'cur_text' => 'required|string|max:40',
            'cur_sym' => 'required|string|max:40',
            'rex_no' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-]+$/'],
        ], ['rex_no.regex' => 'The REX number has only letters, digits and dashes.']);

       
        $general = gs();
        $general->site_name = $request->site_name;
        $general->address   = $request->address;
        $general->phone     = $request->phone;
        $general->cur_text  = $request->cur_text;
        $general->cur_sym   = $request->cur_sym;
        $general->rex_no    = $request->rex_no ? strtoupper(trim($request->rex_no)) : null;
        $general->save();

       
        $notify[] = ['success', 'General setting updated successfully'];
        return back()->withNotify($notify);
    }

    public function systemConfiguration()
    {
        return view('admin.setting.configuration');
    }

    public function systemConfigurationSubmit(Request $request)
    {
        $general = gs();
        $general->ev = $request->ev ? Status::ENABLE : Status::DISABLE;
        $general->en = $request->en ? Status::ENABLE : Status::DISABLE;
        $general->sv = $request->sv ? Status::ENABLE : Status::DISABLE;
        $general->sn = $request->sn ? Status::ENABLE : Status::DISABLE;
        $general->force_ssl = $request->force_ssl ? Status::ENABLE : Status::DISABLE;
        $general->secure_password = $request->secure_password ? Status::ENABLE : Status::DISABLE;
        $general->registration = $request->registration ? Status::ENABLE : Status::DISABLE;
        $general->agree = $request->agree ? Status::ENABLE : Status::DISABLE;
        $general->multi_language = $request->multi_language ? Status::ENABLE : Status::DISABLE;

        // ACC-03: the rate offered for damage and stock adjustments when none is typed. Only changed when sent.
        if ($request->has('stock_valuation_basis')) {
            $request->validate(['stock_valuation_basis' => 'required|in:fifo,purchase_price']);
            $general->stock_valuation_basis = $request->stock_valuation_basis;
        }

        $general->save();
        $notify[] = ['success', 'System configuration updated successfully'];
        return back()->withNotify($notify);
    }

    public function logoIcon()
    {
        return view('admin.setting.logo_icon');
    }

    public function logoIconUpdate(Request $request)
    {

        $request->validate([
            'logo' => ['image', new FileTypeValidate(['jpg', 'jpeg', 'png'])],
            'favicon' => ['image', new FileTypeValidate(['png'])],
        ]);

        if ($request->hasFile('logo_dark')) {
            try {
                $path = getFilePath('logoIcon');
                if (!file_exists($path)) {
                    mkdir($path, 0755, true);
                }
                $manager = new ImageManager(new Driver());
                $manager->decodeSplFileInfo($request->logo_dark)->save($path . '/logo_dark.png');
            } catch (\Exception $exp) {
                $notify[] = ['error', 'Couldn\'t upload the logo'];
                return back()->withNotify($notify);
            }
        }

        if ($request->hasFile('logo')) {
            try {
                $path = getFilePath('logoIcon');
                if (!file_exists($path)) {
                    mkdir($path, 0755, true);
                }
                $manager = new ImageManager(new Driver());
                $manager->decodeSplFileInfo($request->logo)->save($path . '/logo.png');
            } catch (\Exception $exp) {
                $notify[] = ['error', 'Couldn\'t upload the logo'];
                return back()->withNotify($notify);
            }
        }

        if ($request->hasFile('favicon')) {
            try {
                $path = getFilePath('logoIcon');
                if (!file_exists($path)) {
                    mkdir($path, 0755, true);
                }
                $size = explode('x', getFileSize('favicon'));
                $manager = new ImageManager(new Driver());
                $manager->decodeSplFileInfo($request->favicon)->resize($size[0], $size[1])->save($path . '/favicon.png');
            } catch (\Exception $exp) {
                $notify[] = ['error', 'Couldn\'t upload the favicon'];
                return back()->withNotify($notify);
            }
        }
        $notify[] = ['success', 'Logo & favicon updated successfully'];
        return back()->withNotify($notify);
    }

    /**
     * Where the site's custom stylesheet lives.
     *
     * Both methods used the relative path 'assets/web/css/custom.css', which
     * resolves against the project root — but the file is served from public/.
     * The read was wrapped in @ so it silently returned false and the textarea
     * always came up empty, and the write fopen()'d a directory that does not
     * exist, so saving CSS was a 500 every time.
     */
    private function customCssPath(): string
    {
        return public_path('assets/web/css/custom.css');
    }

    public function customCss()
    {
        $file = $this->customCssPath();
        $fileContent = is_file($file) ? (string) file_get_contents($file) : '';

        return view('admin.setting.custom_css', compact('fileContent'));
    }

    public function customCssSubmit(Request $request)
    {
        $request->validate([
            'css' => 'nullable|string|max:200000',
        ]);

        $file = $this->customCssPath();
        $dir  = dirname($file);

        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return back()->withErrors(['css' => 'Could not create ' . $dir]);
        }

        if (file_put_contents($file, (string) $request->css) === false) {
            return back()->withErrors(['css' => 'Could not write ' . $file . ' — check its permissions.']);
        }

        $notify[] = ['success', 'CSS updated successfully'];
        return back()->withNotify($notify);
    }

    public function maintenanceMode()
    {
        $maintenance = Frontend::where('data_keys', 'maintenance.data')->firstOrFail();
        return view('admin.setting.maintenance', compact('maintenance'));
    }

    public function maintenanceModeSubmit(Request $request)
    {
        $request->validate([
            'description' => 'required',
        ]);
        $general = GeneralSetting::first();
        $general->maintenance_mode = $request->status ? Status::ENABLE : Status::DISABLE;
        $general->save();

        $maintenance = Frontend::where('data_keys', 'maintenance.data')->firstOrFail();
        $maintenance->data_values = [
            // `maintenance.blade.php` echoes this raw to every visitor, and it
            // used to arrive here straight off the request — no purify, not
            // even the broken one the CMS form had.
            'description' => CmsText::html($request->description),
        ];
        $maintenance->save();

        $notify[] = ['success', 'Maintenance mode updated successfully'];
        return back()->withNotify($notify);
    }

    public function cookie()
    {
        $cookie = Frontend::where('data_keys', 'cookie.data')->firstOrFail();
        return view('admin.setting.cookie', compact('cookie'));
    }

    public function cookieSubmit(Request $request)
    {
        $request->validate([
            'short_desc' => 'required|string|max:255',
            'description' => 'required',
        ]);
        $cookie = Frontend::where('data_keys', 'cookie.data')->firstOrFail();
        $cookie->data_values = [
            // The banner renders `short_desc` escaped and `description` raw.
            'short_desc' => CmsText::plain($request->short_desc),
            'description' => CmsText::html($request->description),
            'status' => $request->status ? Status::ENABLE : Status::DISABLE,
        ];
        $cookie->save();
        $notify[] = ['success', 'Cookie policy updated successfully'];
        return back()->withNotify($notify);
    }
}
