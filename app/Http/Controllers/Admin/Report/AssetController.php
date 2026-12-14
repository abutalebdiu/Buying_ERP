<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Models\Report\Asset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssetController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'            => null,
            'Code'          => 'code',
            'Title'         => 'title',
            'Location'      => 'location',
            'Price'         => fn ($a) => number_format($a->price, 2),
            'Purchase Date' => 'purchase_date',
            'Expired Date'  => 'expired_date',
            'QTY'           => 'qty',
            'Status'        => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Asset::query()
            ->latest();

        $this->applySearch($request, $query, ['title', 'code', 'location']);
        $this->applyDateRange($request, $query, 'purchase_date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Asset List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('price');
        $data['assets'] = $this->paginateFor($request, $query);
        // Who has each asset on this page now.
        $data['holders'] = \Illuminate\Support\Facades\DB::table('asset_custodies as c')->join('employees as e', 'e.id', '=', 'c.employee_id')
            ->whereNull('c.deleted_at')->whereNull('c.returned_on')->whereIn('c.asset_id', $data['assets']->pluck('id')->all() ?: [0])
            ->get(['c.asset_id', 'c.qty', 'e.name'])->groupBy('asset_id');

        if ($response = $this->ajaxTable($request, 'report.assets.inc.table', $data)) {
            return $response;
        }

        return view('report.assets.view', $data);
    }


    public function create()
    {
       // Gate::authorize('admin.asset.create');
        return view('report.assets.create', $this->placeChoices());
    }

    /**
     * What a form may set. The rest — depreciation, disposal, who entered it — is written by the
     * application, never read from the page: a crafted form used to be able to reset
     * `depreciated_to` and have months charged twice.
     */
    /** Categories, branches and cost centers to pick from: active ones and the asset's own. */
    private function placeChoices(?Asset $asset = null): array
    {
        $live = fn (string $table, string $col) => \Illuminate\Support\Facades\DB::table($table)->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', (int) $asset?->$col));

        return [
            'categories' => $live('asset_categories', 'asset_category_id')->orderBy('name')->get(['id', 'name']),
            'branches' => $live('branches', 'branch_id')->orderBy('name')->get(['id', 'name']),
            'costCenters' => $live('cost_centers', 'cost_center_id')->orderBy('code')->get(['id', 'code', 'name', 'branch_id']),
        ];
    }

    private function validated(Request $request, ?Asset $asset = null): array
    {
        $request->merge(['code' => filled($request->code) ? strtoupper(trim((string) $request->code)) : null]);
        $live = fn (string $table) => \Illuminate\Validation\Rule::exists($table, 'id')->whereNull('deleted_at');
        $placeRules = [
            'code'              => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_\/]+$/', \Illuminate\Validation\Rule::unique('assets', 'code')->ignore($asset?->id)],
            'asset_category_id' => ['nullable', 'integer', $live('asset_categories')],
            'branch_id'         => ['nullable', 'integer', $live('branches')],
            'cost_center_id'    => ['nullable', 'integer', $live('cost_centers')],
            'location'          => 'nullable|string|max:191',
        ];

        $request->merge(['price' => bn2en($request->price)]);

        $data = $request->validate([
            'title'             => 'required|string|max:255',
            'description'       => 'nullable|string',
            'price'             => 'required|numeric|min:0',
            'qty'               => 'required|integer|min:1',
            // The books need a date to put the cost on, and it has to fall in an open year.
            'purchase_date'     => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'expired_date'      => 'nullable|date',
            'funding'           => 'required|in:account,capital',
            'payment_method_id' => 'required_if:funding,account|nullable|exists:payment_methods,id',
            'account_id'        => 'required_if:funding,account|nullable|exists:accounts,id',
        ] + $placeRules, [
            'funding.required' => 'Say how the asset was paid for.',
            'code.regex' => __('The asset code may use letters, numbers, dash, underscore and slash only.'),
            'code.unique' => __('Another asset already has this code.'),
        ], ['funding' => 'how it was paid for', 'account_id' => 'account', 'payment_method_id' => 'payment method',
            'code' => 'asset code', 'asset_category_id' => 'category', 'branch_id' => 'branch', 'cost_center_id' => 'department']);

        $place = array_map(fn ($v) => $v === '' ? null : $v, array_intersect_key($data, $placeRules) + array_fill_keys(array_keys($placeRules), null));
        if (! empty($place['cost_center_id'])) {
            $cc = \Illuminate\Support\Facades\DB::table('cost_centers')->where('id', $place['cost_center_id'])->first();
            if (empty($place['branch_id'])) {
                $place['branch_id'] = $cc->branch_id;
            } elseif ($cc->branch_id && (int) $cc->branch_id !== (int) $place['branch_id']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['cost_center_id' => __('This department belongs to another branch.')]);
            }
        }
        $place['code'] = $place['code'] ?: ($asset?->code ?: \App\Support\Hr::nextAssetCode());
        // Fewer than are out with people cannot be recorded.
        $held = $asset ? \App\Support\Hr::heldQty($asset->id) : 0;
        if ($held && (int) $data['qty'] < $held) {
            throw \Illuminate\Validation\ValidationException::withMessages(['qty' => __(':n of this asset are with people now, so the quantity cannot be less than that.', ['n' => $held])]);
        }

        $paid = $data['funding'] === 'account';

        return [
            'title'             => $data['title'],
            'description'       => $data['description'] ?? null,
            'price'             => $data['price'],
            'qty'               => $data['qty'],
            'purchase_date'     => $data['purchase_date'],
            'expired_date'      => $data['expired_date'] ?? null,
            // How the cost reaches the books: out of an account, or the owner's contribution.
            'account_id'        => $paid ? $data['account_id'] : null,
            'payment_method_id' => $paid ? $data['payment_method_id'] : null,
            'funded_by_capital' => $paid ? 0 : 1,
        ] + $place;
    }

    public function store(Request $request)
    {
      //  Gate::authorize('admin.asset.store');
        $data = $this->validated($request);

        Asset::create($data + [
            'entry_id' => auth('admin')->user()->id,
            'status'   => 'Active',
        ]);

        $notify[] = ['success', 'Asset successfully Added'];
        return to_route('admin.asset.index')->withNotify($notify);
    }
    public function show(Asset $asset)
    {
      //  Gate::authorize('admin.asset.show');
        return view('report.assets.show', compact('asset') + [
            'place' => \Illuminate\Support\Facades\DB::table('assets as a')->leftJoin('asset_categories as c', 'c.id', '=', 'a.asset_category_id')
                ->leftJoin('branches as b', 'b.id', '=', 'a.branch_id')->leftJoin('cost_centers as cc', 'cc.id', '=', 'a.cost_center_id')
                ->where('a.id', $asset->id)->first(['c.name as category', 'b.name as branch', 'cc.code as cc_code', 'cc.name as cc_name']),
        ]);
    }

    public function edit(Asset $asset)
    {
      //  Gate::authorize('admin.asset.edit');
        return view('report.assets.edit', compact('asset') + $this->placeChoices($asset));
    }

    public function update(Request $request, Asset $asset)
    {
      //  Gate::authorize('admin.asset.update');
        $data = $this->validated($request, $asset);

        // Depreciation and a sale are built on the cost. Once either exists, the cost, the date and how
        // it was paid for are fixed; the name, the description and the expiry date can still be corrected.
        if ($asset->isCommitted()) {
            $held = [
                'price'             => round((float) $asset->price, 2),
                'qty'               => (int) $asset->qty,
                'purchase_date'     => substr((string) $asset->purchase_date, 0, 10),
                'account_id'        => $asset->account_id ? (int) $asset->account_id : null,
                'payment_method_id' => $asset->payment_method_id ? (int) $asset->payment_method_id : null,
                'funded_by_capital' => (int) $asset->funded_by_capital,
            ];
            $sent = [
                'price'             => round((float) $data['price'], 2),
                'qty'               => (int) $data['qty'],
                'purchase_date'     => substr((string) $data['purchase_date'], 0, 10),
                'account_id'        => $data['account_id'] ? (int) $data['account_id'] : null,
                'payment_method_id' => $data['payment_method_id'] ? (int) $data['payment_method_id'] : null,
                'funded_by_capital' => (int) $data['funded_by_capital'],
            ];

            if ($held !== $sent) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'price' => 'Depreciation has been charged against this asset, or it has been disposed of, so its cost, '
                        . 'date and how it was paid for can no longer change.',
                ]);
            }
        }

        $asset->update($data + [
            'edit_id' => auth('admin')->user()->id,
            'edit_at' => now(),
        ]);

        $notify[] = ['success', 'Asset successfully Updated'];
        return to_route('admin.asset.index')->withNotify($notify);
    }

    public function destroy(Asset $asset)
    {
      //  Gate::authorize('admin.asset.destroy');
        // Its depreciation entries and any sale stand on it; removing the asset would leave them in the books
        // against nothing.
        if ($asset->isCommitted()) {
            return back()->withNotify([['error', 'This asset has depreciation charged against it, or has been disposed of, so it cannot be deleted.']]);
        }

        // Someone still has it: take it back first, so the handover record does not point at nothing.
        if ($held = \App\Support\Hr::heldQty($asset->id)) {
            return back()->withNotify([['error', __(':n of this asset are still with people. Take them back before deleting it.', ['n' => $held])]]);
        }

        $asset->delete();
        $notify[] = ['success', "Asset deleted successfully"];
        return back()->withNotify($notify);
    }
}
