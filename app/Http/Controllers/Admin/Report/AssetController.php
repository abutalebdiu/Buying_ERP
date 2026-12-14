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
            'Title'         => 'title',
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

        $this->applySearch($request, $query, ['title']);
        $this->applyDateRange($request, $query, 'purchase_date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Asset List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('price');
        $data['assets'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'report.assets.inc.table', $data)) {
            return $response;
        }

        return view('report.assets.view', $data);
    }


    public function create()
    {
       // Gate::authorize('admin.asset.create');
        return view('report.assets.create');
    }

    /**
     * What a form may set. The rest — depreciation, disposal, who entered it — is written by the
     * application, never read from the page: a crafted form used to be able to reset
     * `depreciated_to` and have months charged twice.
     */
    private function validated(Request $request): array
    {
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
        ], [
            'funding.required' => 'Say how the asset was paid for.',
        ], ['funding' => 'how it was paid for', 'account_id' => 'account', 'payment_method_id' => 'payment method']);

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
        ];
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
        return view('report.assets.show', compact('asset'));
    }

    public function edit(Asset $asset)
    {
      //  Gate::authorize('admin.asset.edit');
        return view('report.assets.edit', compact('asset'));
    }

    public function update(Request $request, Asset $asset)
    {
      //  Gate::authorize('admin.asset.update');
        $data = $this->validated($request);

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

        $asset->delete();
        $notify[] = ['success', "Asset deleted successfully"];
        return back()->withNotify($notify);
    }
}
