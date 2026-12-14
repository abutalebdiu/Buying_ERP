<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\CertificateRequest;
use App\Models\Crm\Certificate;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Certificates — made by `php artisan erp:make-crud certificates --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CertificateController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Party Type' => 'holder_type',
            'Party' => 'holder.code',
            'Type' => 'type',
            'Number' => 'number',
            'Issued On' => 'issued_on',
            'Expires On' => 'expires_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Certificate::query()
            ->with(['entryuser:id,name', 'holder'])
            ->latest();

        $this->applySearch($request, $query, ['number']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Certificate List')) {
            return $file;
        }

        $data['certificates'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.certificates.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Certificate::count();

        return view('admin.crm.certificates.view', $data);
    }

    public function create()
    {
        return view('admin.crm.certificates.create', $this->lookups());
    }

    public function store(CertificateRequest $request)
    {
        Certificate::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Certificate successfully added'];

        return $this->backTo('admin.certificate.index')->withNotify($notify);
    }

    public function show(Certificate $certificate)
    {
        $related = [];

        return view('admin.crm.certificates.show', compact('certificate', 'related'));
    }

    public function edit(Certificate $certificate)
    {
        return view('admin.crm.certificates.edit', array_merge(compact('certificate'), $this->lookups($certificate)));
    }

    public function update(CertificateRequest $request, Certificate $certificate)
    {
        $certificate->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Certificate successfully updated'];

        return $this->backTo('admin.certificate.index')->withNotify($notify);
    }

    public function destroy(Certificate $certificate)
    {
        try {
            $certificate->update(['deleted_id' => auth('admin')->id()]);
            $certificate->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Certificate is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Certificate deleted successfully'];

        return $this->backTo('admin.certificate.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Certificate $item = null): array
    {
        return [
            'holderOptions' => DB::table('users')
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->holder_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
        ];
    }

    /** After saving, go back to the page the form was opened from, if it is a page of this admin panel. */
    protected function backTo(string $route)
    {
        $to = (string) request('return_to');

        if (str_starts_with($to, '/admin/') && ! str_contains($to, '//')) {
            return redirect($to);
        }

        return to_route($route);
    }
}
