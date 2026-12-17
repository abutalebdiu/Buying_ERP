<?php

namespace App\Traits;

use App\Exports\ListExport;
use App\Lib\ListColumns;
use App\Lib\ListSort;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server side of the generic ajax table.
 *
 * Opt-in per controller — it does not change the class hierarchy, so existing
 * controllers keep working exactly as they are. A typical index() becomes:
 *
 *     use AjaxTable;
 *
 *     public function index(Request $request)
 *     {
 *         $query = Expense::query()->with('category');
 *         // ... existing filters ...
 *
 *         $data['expenses'] = $this->paginateFor($request, $query);
 *
 *         if ($response = $this->ajaxTable($request, 'admin.expenses.inc.table', $data)) {
 *             return $response;
 *         }
 *
 *         return view('admin.expenses.view', $data);
 *     }
 */
trait AjaxTable
{
    /**
     * Page sizes a user may choose. "All" is capped rather than unbounded:
     * an uncapped All on a large table exhausts memory and times out.
     */
    public static array $perPageOptions = \App\Support\PerPage::OPTIONS;

    /** Hard ceiling applied when "All" is requested. */
    public static int $allCap = 5000;

    /**
     * Ceiling on an export. Higher than $allCap because an export is a
     * deliberate act and lands in a file rather than a rendered page, but still
     * bounded so one click cannot exhaust memory.
     */
    public static int $exportCap = 20000;

    /**
     * Variable name a bespoke PDF view expects its records under, e.g.
     * 'customerloans'. Only needed when $pdfView is used; report.list_pdf reads
     * $records directly.
     */
    public static ?string $pdfRecordsAs = null;

    /**
     * Extra data a bespoke PDF view needs beyond the records — a batched stock
     * or balance map, say. Merged into the view data for $pdfView only.
     */
    public static array $pdfExtra = [];

    /**
     * Resolve the requested page size, ignoring anything not on the whitelist
     * so `?pagination=999999` cannot be used to hammer the database.
     */
    protected function perPage(Request $request, int $default = 50): int
    {
        $requested = $request->input('pagination', $default);

        if (is_string($requested) && strcasecmp($requested, 'All') === 0) {
            return static::$allCap;
        }

        $requested = (int) $requested;

        return in_array($requested, static::$perPageOptions, true)
            ? $requested
            : $default;
    }

    /**
     * Paginate a query using the whitelisted page size, keeping the current
     * query string on the generated links.
     */
    protected function paginateFor(Request $request, $query, int $default = 50): LengthAwarePaginator
    {
        $this->applySort($request, $query);

        return $query->paginate($this->perPage($request, $default))->withQueryString();
    }

    /**
     * Render the table partial as JSON when the request is ajax.
     *
     * Returns null for a normal page load, so the caller falls through to its
     * usual full view:
     *
     *     if ($response = $this->ajaxTable($request, 'x.inc.table', $data)) return $response;
     */
    protected function ajaxTable(Request $request, string $partial, array $data = []): ?JsonResponse
    {
        if (! $request->ajax()) {
            return null;
        }

        return response()->json([
            'status'  => true,
            'message' => 'Data view',
            // Header cells that may be sorted become buttons (ListSort::headers); nothing else changes.
            'html'    => ListSort::headers(view($partial, $data)->render(), $this->sortState),
        ]);
    }

    /** What the last applySort() resolved: the whitelist, the column asked for and the direction. */
    protected ?array $sortState = null;

    /**
     * Columns this list may be sorted by, as label => spec, ADDED to what is derived from exportColumns().
     * A spec is a column of the model's table, or "relation.column" for a belongsTo; `false` removes a label.
     * Override in the controller to make a money column (a closure in exportColumns) sortable:
     *
     *     protected function sortableColumns(): array { return ['Expense Amount' => 'total_amount']; }
     */
    protected function sortableColumns(): array
    {
        return [];
    }

    /**
     * Click-to-sort (UX-01). Whitelist only: `?sort=` is looked up as a key of the resolved map and its SQL comes from
     * the map, never from the request; unknown values and a junk `?dir=` are ignored. Idempotent, so paginateFor() and
     * exportResponse() may both call it and the screen and its export keep the same order.
     */
    protected function applySort(Request $request, $query)
    {
        $specs = method_exists($this, 'exportColumns') ? $this->exportColumns() : [];
        $map   = ListSort::resolve($query, array_merge($specs, $this->sortableColumns()));
        $pick  = ListSort::pick($map, $request->input('sort'), $request->input('dir'));

        $this->sortState = ['map' => $map, 'key' => $pick[0] ?? null, 'dir' => $pick[1] ?? 'asc'];

        if ($pick) {
            ListSort::apply($query, $map, $pick[0], $pick[1]);
        }

        return $query;
    }

    /**
     * Free-text search across the given columns.
     *
     * Columns may be relation paths — 'customer.name' becomes a whereHas on
     * customer. Grouped in a closure so it cannot leak out and turn an existing
     * where() into an OR.
     *
     *     $this->applySearch($request, $query, ['invoice_no', 'customer.name']);
     */
    protected function applySearch(Request $request, $query, array $columns)
    {
        $term = trim((string) $request->input('search', ''));

        if ($term === '' || ! $columns) {
            return $query;
        }

        return $query->where(function ($q) use ($columns, $term) {
            foreach ($columns as $column) {
                if (! str_contains($column, '.')) {
                    $q->orWhere($column, 'like', "%{$term}%");
                    continue;
                }

                // 'customer.company_name' -> whereHas('customer', company_name like)
                $parts  = explode('.', $column);
                $field  = array_pop($parts);
                $q->orWhereHas(implode('.', $parts), fn ($r) => $r->where($field, 'like', "%{$term}%"));
            }
        });
    }

    /**
     * start_date / end_date filter.
     *
     * Only for tables that carry a real date column — pass the column name.
     * Either bound works on its own, so "everything since March" needs no end
     * date. Nothing is applied when neither is given.
     */
    protected function applyDateRange(Request $request, $query, string $column = 'date')
    {
        $start = $request->input('start_date');
        $end   = $request->input('end_date');

        if ($start && $end) {
            return $query->whereBetween($column, [$start, $end]);
        }

        if ($start) {
            return $query->whereDate($column, '>=', $start);
        }

        if ($end) {
            return $query->whereDate($column, '<=', $end);
        }

        return $query;
    }

    /**
     * Serve the listing as PDF or Excel, or return null for a normal page load.
     *
     * Takes the **same query** the screen uses, after every filter has been
     * applied, so an export can never show rows the table hides. Pagination is
     * deliberately not applied: an export is the whole filtered set, capped by
     * $exportCap so one click cannot exhaust memory.
     *
     *     if ($file = $this->exportResponse($request, $query, $columns, 'Expense List')) {
     *         return $file;
     *     }
     *
     * $pdfView keeps a listing's own hand-built PDF layout where one already
     * exists. It is handed the same $records, $columns, $title and $filters, so
     * it can use as much or as little of them as it likes — but it must
     * @include('report.inc.printed_by'), which report.list_pdf does for free.
     */
    protected function exportResponse(Request $request, $query, array $columns, string $title, array $filters = [], ?string $pdfView = null, array $excelFooter = []): ?Response
    {
        $wantsPdf   = $request->has('pdf');
        $wantsExcel = $request->has('excel');

        if (! $wantsPdf && ! $wantsExcel) {
            return null;
        }

        $this->applySort($request, $query);

        $records = $query->take(static::$exportCap)->get();
        $slug    = Str::slug($title, '_');

        // What the reader needs to know the export was filtered
        $filters = array_merge($this->activeFilters($request), $filters);

        if ($wantsExcel) {
            return Excel::download(new ListExport($records, $columns, $excelFooter), "{$slug}.xlsx");
        }

        $view = $pdfView ?? 'report.list_pdf';
        $data = compact('records', 'columns', 'title', 'filters');

        // A bespoke layout was written against its own variable name — pass the
        // records under that name too, so the existing view keeps working.
        if ($pdfView && ($alias = static::$pdfRecordsAs ?? null)) {
            $data[$alias] = $records;
            $data += static::$pdfExtra;
        }

        return Pdf::loadView($view, $data)
            ->setPaper('a4', count($columns) > 6 ? 'landscape' : 'portrait')
            ->download("{$slug}.pdf");
    }

    /**
     * The filters worth printing on an export, in plain language.
     */
    protected function activeFilters(Request $request): array
    {
        $filters = [];

        if ($term = trim((string) $request->input('search', ''))) {
            $filters['Search'] = $term;
        }

        $start = $request->input('start_date');
        $end   = $request->input('end_date');

        if ($start || $end) {
            $filters['Date'] = trim(($start ?: '…') . ' — ' . ($end ?: '…'));
        }

        return $filters;
    }
}
