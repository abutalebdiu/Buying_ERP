<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\System\DataImport;
use App\Support\Board;
use App\Support\Import;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * CSV imports (design 7.16, step S54): upload a file made from a template, see every problem by row, then import
 * the whole file at once. One bad row stops the whole file, so nothing is half imported. The file stays on the
 * server (storage/app/imports, not public) until the import is deleted; an imported one is kept as a record.
 */
class DataImportController extends Controller
{
    use \App\Traits\AjaxTable;

    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'What' => 'type',
            'File' => 'original_name',
            'Rows' => 'rows_total',
            'Rows Imported' => 'rows_ok',
            'Stage' => 'stage',
            'Uploaded By' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = DataImport::query()->with(['entryuser:id,name', 'importedBy:id,name'])
            ->when(isset(Import::TYPES[(string) $request->input('type')]), fn ($q) => $q->where('type', $request->input('type')))
            ->when(isset(Import::STAGES[(string) $request->input('stage')]), fn ($q) => $q->where('stage', $request->input('stage')))
            ->latest();

        $this->applySearch($request, $query, ['original_name', 'type']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Data Import List')) {
            return $file;
        }

        $data['dataimports'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.system.dataimports.inc.table', $data)) {
            return $response;
        }

        $data['total'] = DataImport::count();

        return view('admin.system.dataimports.view', $data);
    }

    public function create()
    {
        return view('admin.system.dataimports.create');
    }

    /** Takes the file, checks every row and keeps the result. Nothing is imported yet. */
    public function store(Request $request)
    {
        $request->validate([
            'type' => ['required', Rule::in(array_keys(Import::TYPES))],
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt', 'mimetypes:text/plain,text/csv,application/csv,text/x-csv,application/vnd.ms-excel'],
        ], [
            'file.mimes' => __('The file must be a CSV file (.csv). In Excel use Save As > CSV UTF-8.'),
            'file.mimetypes' => __('The file must be a CSV file (.csv). In Excel use Save As > CSV UTF-8.'),
        ], ['type' => __('What to Import'), 'file' => __('CSV File')]);

        $type = (string) $request->input('type');
        $upload = $request->file('file');
        $name = Str::limit(preg_replace('/[^\w.\- ]+/u', '_', (string) $upload->getClientOriginalName()), 150, '');
        $path = $upload->storeAs(Import::DIR, Str::uuid() . '.csv', 'local');

        [$rows, $problem] = Import::read(Storage::disk('local')->path($path), $type);
        [$records, $errors] = $problem ? [[], [$problem]] : Import::check($type, $rows);

        $import = DataImport::create([
            'type' => $type, 'file_path' => $path, 'original_name' => $name ?: 'file.csv', 'rows_total' => count($rows), 'rows_ok' => 0,
            'errors' => $errors ? json_encode(array_slice($errors, 0, 500)) : null, 'stage' => $errors ? 'has_errors' : 'checked',
            'entry_id' => auth('admin')->id(), 'status' => 'Active',
        ]);
        Import::audit((object) $import->getAttributes(), 'created');

        return to_route('admin.dataimport.show', $import->id)->withNotify([$errors
            ? ['warning', __('The file has :n problem(s). Fix them in the file and upload it again.', ['n' => count($errors)])]
            : ['success', __('All :n row(s) are fine. Check the preview, then press Import.', ['n' => count($rows)])]]);
    }

    public function show(DataImport $dataimport)
    {
        $path = $dataimport->file_path ? Storage::disk('local')->path($dataimport->file_path) : null;
        [$rows] = $path && is_file($path) ? Import::read($path, $dataimport->type) : [[], null];
        $errors = json_decode((string) $dataimport->errors, true) ?: [];
        $columns = array_keys(Import::TYPES[$dataimport->type ?? ''][1] ?? []);

        return view('admin.system.dataimports.show', ['dataimport' => $dataimport, 'preview' => array_slice($rows, 0, 50),
            'errors_list' => $errors, 'columns' => $columns, 'fileGone' => ! ($path && is_file($path))]);
    }

    /** Imports a checked file: checks it again first, then saves every row together or none. */
    public function run(DataImport $dataimport)
    {
        $lock = \Illuminate\Support\Facades\Cache::lock('data-import-' . $dataimport->id, 120);
        if (! $lock->get()) {
            return back()->withNotify([['error', __('This file is being imported right now.')]]);
        }
        try {
            $row = DB::table('data_imports')->where('id', $dataimport->id)->whereNull('deleted_at')->first();
            if (! $row || $row->stage === 'imported') {
                return back()->withNotify([['error', __('This file has already been imported.')]]);
            }
            [$rows, $records, $errors] = Import::recheck($row);
            if ($errors) {
                return back()->withNotify([['error', __('The file has :n problem(s), so nothing was imported.', ['n' => count($errors)])]]);
            }
            try {
                $n = Import::save($row->type, $records, (int) auth('admin')->id());
            } catch (\Throwable $e) {
                report($e);

                return back()->withNotify([['error', __('Nothing was imported: :e', ['e' => Str::limit($e->getMessage(), 150)])]]);
            }
            DB::table('data_imports')->where('id', $row->id)->update([
                'rows_ok' => $n, 'stage' => 'imported', 'imported_at' => now(), 'imported_by' => auth('admin')->id(),
                'edit_id' => auth('admin')->id(), 'updated_at' => now(),
            ]);
            $fresh = DB::table('data_imports')->where('id', $row->id)->first();
            Import::audit($fresh, 'imported');
            Board::log('import', 'in', $row->type . ' from ' . $row->original_name, 200, null);
        } finally {
            $lock->release();
        }

        return to_route('admin.dataimport.show', $dataimport->id)->withNotify([['success', __(':n row(s) imported.', ['n' => $n])]]);
    }

    /** The empty file to fill in, with one example row. */
    public function template(string $type)
    {
        abort_unless(isset(Import::TYPES[$type]), 404);

        return response(Import::template($type), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="import-' . str_replace('_', '-', $type) . '-template.csv"',
        ]);
    }

    /** Removes an upload that was not imported, with its file. An imported one stays as the record. */
    public function destroy(DataImport $dataimport)
    {
        if ($dataimport->stage === 'imported') {
            return back()->withNotify([['error', __('An imported file is kept as a record and cannot be deleted.')]]);
        }
        if ($dataimport->file_path && str_starts_with($dataimport->file_path, Import::DIR . '/')) {
            Storage::disk('local')->delete($dataimport->file_path);
        }
        $dataimport->update(['deleted_id' => auth('admin')->id()]);
        $dataimport->delete();

        return to_route('admin.dataimport.index')->withNotify([['success', __('The upload was removed.')]]);
    }
}
