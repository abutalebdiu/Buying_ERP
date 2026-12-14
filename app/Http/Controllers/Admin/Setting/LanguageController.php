<?php

namespace App\Http\Controllers\Admin\Setting;


use App\Constants\Status;
use Illuminate\Http\Request;
use App\Models\Setting\Frontend;
use App\Models\Setting\Language;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Pagination\LengthAwarePaginator;

class LanguageController extends Controller
{
    /** SEC-07: a language code becomes part of a file name, so it is letters only. */
    public const CODE_PATTERN = '/^[a-zA-Z]{2,3}(-[a-zA-Z]{2})?$/D';

    /** The one place a language code turns into a path; refuses anything else. */
    private function langFile(string $code): string
    {
        abort_unless(preg_match(self::CODE_PATTERN, $code) === 1, 404);

        return resource_path('lang/') . $code . '.json';
    }

    public function langManage($lang = false)
    {
        $languages = Language::orderBy('is_default', 'desc')->get();
        return view('admin.language.lang', compact('languages'));
    }

    public function langStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:40',
            'code' => ['required', 'string', 'max:40', 'regex:' . self::CODE_PATTERN, 'unique:languages'],
        ]);

        // $data = file_get_contents(resource_path('lang/') . 'en.json');
        $data = file_get_contents(resource_path('lang') . '/en.json');
        $path = $this->langFile(strtolower($request->code));

        File::put($path, $data);

        $language = new Language();

        if ($request->is_default) {
            $lang = $language->where('is_default', Status::YES)->first();
            if ($lang) {
                $lang->is_default = Status::NO;
                $lang->save();
            }
        }
        $language->name = $request->name;
        $language->code = strtolower($request->code);
        $language->is_default = $request->is_default ? Status::YES : Status::NO;
        $language->save();

        $notify[] = ['success', 'Language added successfully'];
        return back()->withNotify($notify);
    }

    public function langUpdate(Request $request, $id)
    {

        $request->validate([
            'name' => 'required',
        ]);

        $language = Language::findOrFail($id);

        if (!$request->is_default) {
            $defaultLang = Language::where('is_default', Status::YES)->where('id', '!=', $id)->exists();
            if (!$defaultLang) {
                $notify[] = ['error', 'You\'ve to set another language as default before unset this'];
                return back()->withNotify($notify);
            }
        }

        $language->name = $request->name;
        $language->is_default = $request->is_default ? Status::YES : Status::NO;
        $language->save();

        if ($request->is_default) {
            $lang = Language::where('is_default', Status::YES)->where('id', '!=', $language->id)->first();
            if ($lang) {
                $lang->is_default = Status::NO;
                $lang->save();
            }
        }

        $notify[] = ['success', 'Update successfully'];
        return back()->withNotify($notify);
    }

    public function langDelete($id)
    {
        $lang = Language::findOrFail($id);
        fileManager()->removeFile($this->langFile($lang->code));
        $lang->delete();
        $notify[] = ['success', 'Language deleted successfully'];
        return back()->withNotify($notify);
    }

    public function langEdit($id)
    {
        $lang = Language::findOrFail($id);
        $title = "Update " . $lang->name . " Keywords";
        $json = file_get_contents($this->langFile($lang->code));
        $list_lang = Language::all();

        if (empty($json)) {
            $notify[] = ['error', 'File not found'];
            return back()->withNotify($notify);
        }

        $json = json_decode($json, true);

        $perPage = getPaginate();
        $currentPage = request()->get('page', 1);
        $offset = ($currentPage - 1) * $perPage;

        $search = request()->search;
        if ($search) {
            $json = array_filter(
                $json,
                function ($key) use ($search) {
                    return stripos($key, $search) !== false;
                },
                ARRAY_FILTER_USE_KEY
            );
        }

        $items = array_slice($json, $offset, $perPage, true);

        $json = new LengthAwarePaginator(
            $items,
            count($json),
            $perPage,
            $currentPage,
            ['path' => url()->current()]
        );

        return view('admin.language.edit_lang', compact('title', 'json', 'lang', 'list_lang'));
    }

    public function langImport(Request $request)
    {
        $request->validate([
            'toLangid' => 'required|exists:languages,id',
            'id'       => 'required',
        ], [], ['toLangid' => 'language to import into']);

        $tolang = Language::findOrFail($request->toLangid);

        // A language whose file has not been written yet reads back as
        // `false`, and json_decode(false) is null — which went straight into
        // foreach and array_key_exists and crashed the screen. An empty set
        // is the right answer for a language with nothing in it yet.
        $read = function (string $code): array {
            $path = $this->langFile($code);

            return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        };

        if ($request->id != 999) {
            $fromLang = Language::findOrFail($request->id);
            $keywords = $read($fromLang->code);
        } else {
            $keywords = explode("\n", $this->getKeys());
        }

        $existing = $read($tolang->code);
        $newArr   = [];

        foreach ($keywords as $keyword) {
            $keyword = trim((string) $keyword);

            if ($keyword !== '' && !array_key_exists($keyword, $existing)) {
                $newArr[$keyword] = $keyword;
            }
        }

        if ($newArr) {
            file_put_contents(
                $this->langFile($tolang->code),
                json_encode(array_merge($existing, $newArr), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );
        }

        return 'success';
    }

    public function storeLanguageJson(Request $request, $id)
    {

        $lang = Language::findOrFail($id);


        $this->validate($request, [
            'key' => 'required',
            'value' => 'required',
        ]);

        $items = file_get_contents($this->langFile($lang->code));

        $reqKey = trim($request->key);

        if (array_key_exists($reqKey, json_decode($items, true))) {
            $notify[] = ['error', "Key already exist"];
            return back()->withNotify($notify);
        } else {
            $newArr[$reqKey] = trim($request->value);
            $itemData = json_decode($items, true);
            $result = array_merge($itemData, $newArr);
            file_put_contents($this->langFile($lang->code), json_encode($result));
            $notify[] = ['success', "Language key added successfully"];
            return back()->withNotify($notify);
        }
    }
    public function deleteLanguageJson(Request $request, $id)
    {
        $this->validate($request, [
            'key' => 'required',
            'value' => 'required',
        ]);

        $key = $request->key;
        $lang = Language::findOrFail($id);
        $data = file_get_contents($this->langFile($lang->code));

        $json_arr = json_decode($data, true);
        unset($json_arr[$key]);

        file_put_contents($this->langFile($lang->code), json_encode($json_arr));
        $notify[] = ['success', "Language key deleted successfully"];
        return back()->withNotify($notify);
    }

    public function updateLanguageJson(Request $request, $id)
    {
        $this->validate($request, [
            'key' => 'required',
            'value' => 'required',
        ]);

        $key = trim($request->key);
        $reqValue = $request->value;
        $lang = Language::findOrFail($id);

        $data = file_get_contents($this->langFile($lang->code));

        $json_arr = json_decode($data, true);

        $json_arr[$key] = $reqValue;

        file_put_contents($this->langFile($lang->code), json_encode($json_arr));

        $notify[] = ['success', 'Language key updated successfully'];
        return back()->withNotify($notify);
    }

    public function getKeys()
    {
        $langKeys = [];
        $dirname = resource_path('views');
        foreach ($this->getAllFiles($dirname) as $file) {
            $langKeys = array_merge($langKeys, $this->getLangKeys($file));
        }
        $frontendData = Frontend::where('data_keys', '!=', 'seo.data')->get();
        foreach ($frontendData as $frontend) {
            foreach ($frontend->data_values as $key => $frontendValue) {
                // data_values also holds nested arrays and integers; only a
                // plain string is a candidate translation key.
                if (!is_string($frontendValue)) {
                    continue;
                }

                if ($key != 'has_image' && !isImage($frontendValue) && !isHtml($frontendValue)) {
                    $langKeys[] = $frontendValue;
                }
            }
        }
        $langKeys = array_unique($langKeys);
        $keyText = '';
        foreach ($langKeys as $langKey) {
            $keyText .= "$langKey \n";
        }
        return rtrim($keyText, "\n");
    }

    private function getAllFiles($dir)
    {
        $root = $dir;

        $iter = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
            \RecursiveIteratorIterator::CATCH_GET_CHILD
        );

        $paths = array($root);
        foreach ($iter as $path => $dir) {
            if (!$dir->isDir() && substr($dir, -4) == '.php') {
                $files[] = $path;
            }
        }

        return $files;
    }

    private function getLangKeys($path)
    {
        $code = file_get_contents($path);
        $exp = explode("')", $code);
        $finalcode = '';
        foreach ($exp as $dd) {
            $finalcode .= $dd . "')

            ";
        }
        preg_match_all("/@lang\(\\'(.*)\\'\)/", $finalcode, $keys);
        return $this->fixMultiIssue($keys[1]);
    }

    private function fixMultiIssue($arr)
    {
        $res = array();
        foreach ($arr as $keys) {
            $exp = explode("')", $keys);
            foreach ($exp as $child) {
                if (!strpos($child, '@lang') && !strpos($child, '}') && !strpos($child, '<') && !strpos($child, '{') && !strpos($child, '>')) {
                    $res[] = $child;
                }
            }
        }
        return $res;
    }
}
