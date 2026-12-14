<?php

namespace App\Http\Controllers\Admin\Setting;


use Illuminate\Http\Request;
use App\Models\Setting\Extension;
use App\Http\Controllers\Controller;

class ExtensionController extends Controller
{
    use \App\Traits\AjaxTable;

    /**
     * Lookup table: ajax, search and pagination only. No date column, four rows.
     */
    public function index(Request $request)
    {
        $query = Extension::orderBy('name');

        $this->applySearch($request, $query, ['name', 'shortcode']);

        $extensions = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.extension.inc.table', compact('extensions'))) {
            return $response;
        }

        return view('admin.extension.index', compact('extensions'));
    }


    public function update(Request $request, $id)
    {
        $extension = Extension::findOrFail($id);
        $validationRule = [];
        foreach ($extension->shortcode as $key => $val) {
            $validationRule = array_merge($validationRule, [$key => 'required']);
        }
        $request->validate($validationRule);

        $shortcode = json_decode(json_encode($extension->shortcode), true);
        foreach ($shortcode as $key => $value) {
            $shortcode[$key]['value'] = $request->$key;
        }

        $extension->shortcode = $shortcode;
        $extension->save();
        $notify[] = ['success', $extension->name . ' updated successfully'];
        return back()->withNotify($notify);
    }

    public function status($id)
    {
        return Extension::changeStatus($id);
    }
}
