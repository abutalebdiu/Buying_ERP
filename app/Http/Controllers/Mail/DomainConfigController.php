<?php

namespace App\Http\Controllers\Mail;

use Illuminate\Http\Request;

use App\Models\Mail\DomainConfig;
use App\Http\Controllers\Controller;

class DomainConfigController extends Controller
{
    use \App\Traits\AjaxTable;


    /**
     * Lookup table: ajax, search and pagination only.
     *
     * No PDF/Excel and no date range — this table has neither a business date
     * column nor the row count to make either worth the routes and permissions.
     * Say the word and both are four lines away.
     */
    public function index(Request $request)
    {
        $query = DomainConfig::query()
            ->latest();

        $this->applySearch($request, $query, ['title', 'domain', 'email']);

        $data['domainconfigs'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'mail_vendor.domainconfigs.inc.table', $data)) {
            return $response;
        }

        return view('mail_vendor.domainconfigs.index', $data);
    }


    public function destroy(string $id)
    {
        $domainconfig = DomainConfig::findOrFail($id);
        $domainconfig->delete();

        return redirect()->route('admin.domainconfig.index');
    }
}
