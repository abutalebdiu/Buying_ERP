<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Models\Setting\DocumentTerm;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The terms library. Editing or deleting a term here never changes documents
 * already saved — each holds its own copy.
 */
class DocumentTermController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.setting.document_terms', [
            'terms' => DocumentTerm::orderBy('sort_order')->orderBy('id')->paginate(\App\Lib\PageOf::perPage($request))->withQueryString(),
            'types' => DocumentTerm::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        DocumentTerm::create($this->data($request));

        return back()->withNotify([['success', 'Term added successfully']]);
    }

    public function update(Request $request, DocumentTerm $documentterm)
    {
        $documentterm->update($this->data($request));

        return back()->withNotify([['success', 'Term updated successfully']]);
    }

    public function destroy(DocumentTerm $documentterm)
    {
        $documentterm->delete();

        return back()->withNotify([['success', 'Term deleted successfully']]);
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'title'        => 'required|string|max:100',
            'body'         => 'required|string|max:2000',
            'applies_to'   => 'required|array',
            'applies_to.*' => ['required', Rule::in(array_keys(DocumentTerm::TYPES))],
            'sort_order'   => 'nullable|integer|min:0|max:9999',
        ], [], ['body' => 'term text', 'applies_to' => 'document type']);

        return [
            'applies_to' => array_values($data['applies_to']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_default' => $request->boolean('is_default'),
            'status'     => $request->boolean('status'),
        ] + $data;
    }
}
