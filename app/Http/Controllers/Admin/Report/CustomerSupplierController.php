<?php

namespace App\Http\Controllers\Admin\Report;

use App\Http\Controllers\Controller;
use App\Lib\PartyPeriodFigures;
use App\Models\Account\PurchaseReturnPayment;
use App\Models\Order\Order;
use App\Models\Order\OrderReturn;
use App\Models\Order\PurchaseReturn;
use App\Models\Order\Purchse;
use App\Models\User;
use Illuminate\Http\Request;
use App\Traits\ProcessByDate;
use App\Traits\CustomerCalculateTrait;
use App\Traits\SupplierCalculationTrait;
use App\Traits\PrintTrait;

class CustomerSupplierController extends Controller
{
    use ProcessByDate, CustomerCalculateTrait, SupplierCalculationTrait, PrintTrait;

    public function __construct()
    {
        // Both CustomerCalculateTrait and SupplierCalculationTrait declare a
        // constructor, so the class has to declare one too or PHP reports the
        // collision. This body was left empty, which meant $from and $to stayed
        // null and every whereBetween() in those traits matched nothing — the
        // whole report read zero. RegisterReportController already does this.
        [$this->from, $this->to] = $this->processByDateRange(request());
    }

    public function customersupplier(Request $request)
    {
        $data['range_date'] = $this->processByDateRange($request)[0] . 'to' . $this->processByDateRange($request)[1];
        $data['all_contacts'] = $this->getContacts($request);
        $data['users'] = $this->getUsers($request);
        $data['report_title'] = 'Customer & Supplier Report';
        $data['ordersAreSales'] = \App\Support\Finance::ordersPostSales();
        $data['report_filters'] = array_filter([
            'Type'    => isset(self::TYPES[(string) $request->type]) ? ($request->type === 'customer' ? 'Customers and buyers' : 'Suppliers') : null,
            'Contact' => $request->filled('contact') && $request->contact !== 'all' ? $data['users']->firstWhere('id', (int) $request->contact)?->name : null,
        ]);

        if(isset($request->print_type) && $request->print_type != ''){
            return $this->print($request, 'customersupplier', $data);
        }

        return view('report.customersupplier.index', $data);
    }

    /** Who can appear here: the parties the old purchase and sale screens deal with. Hotels, labs, forwarders … are not. */
    public const TYPES = ['customer' => ['customer', 'buyer'], 'supplier' => ['supplier']];

    protected function getUsers($request)
    {
        return $this->contactsOf(null)->orderBy('name')->get(['id', 'name', 'type']);
    }

    /** Parties of these types, plus anyone a purchase or sale was actually written to (a factory on an old purchase). */
    private function contactsOf(?string $kind)
    {
        $types = self::TYPES[(string) $kind] ?? array_merge(...array_values(self::TYPES));

        return User::query()->where(fn ($q) => $q->whereIn('type', $types)
            ->when($kind !== 'customer', fn ($w) => $w->orWhereIn('id', Purchse::query()->select('supplier_id')))
            ->when($kind !== 'supplier', fn ($w) => $w->orWhereIn('id', Order::query()->select('customer_id'))));
    }

    public function getContacts($request)
    {
        $query = $this->contactsOf(isset(self::TYPES[(string) $request->type]) ? $request->type : null)->orderBy('name');

        if ($request->filled('contact') && $request->contact !== 'all') {
            $query->where('id', $request->contact);
        }

        $contacts = $query->get();


        // One batch for every contact (PERF-02): a fixed number of grouped queries instead of about fifteen per
        // contact. The per-contact helpers below are the original definition of each figure and are what
        // verify_party_period_figures.php compares this against; the due figure reads the window the traits hold.
        [$from, $to] = $this->processByDateRange($request);
        $figures = PartyPeriodFigures::for($contacts, $from, $to, $this->from, $this->to);

        $data = [];

        foreach ($contacts as $contact) {
            $data[] = ['id' => $contact->id, 'name' => $contact->name, 'type' => $contact->type] + $figures[$contact->id];
        };

        return $data;
    }


    protected function getTotalPurchase($request, $id)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];
        return $this->wherePeriod(Purchse::where('supplier_id', $id), $from, $to)->sum('totalamount');
    }

    protected function getPurchesReturn($request, $id)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];
        // A return has no business date of its own; it counts when it was entered (as ProfitLoss does).
        return PurchaseReturn::where('supplier_id', $id)->whereBetween('created_at', [$from, $to])->sum('amount');
    }

    protected function getSale($request, $id)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];

        return $this->wherePeriod(Order::countedAsSales()->where('customer_id', $id), $from, $to)->sum('totalamount');
    }

    protected function getSaleReturn($request, $id)
    {
        $from = $this->processByDateRange($request)[0];
        $to = $this->processByDateRange($request)[1];
        // A return has no business date of its own; it counts when it was entered (as ProfitLoss does).
        return OrderReturn::where('customer_id', $id)->whereBetween('created_at', [$from, $to])->sum('totalamount');
    }

    protected function openingDue($request, $id)
    {
        // Extract the date range from the request
        [$from, $to] = $this->processByDateRange($request);

        // Retrieve the user's 'opening' field where the 'created_at' is within the specified date range
        $due = User::where('id', $id)
                ->whereBetween('created_at', [$from, $to])
                ->pluck('opening')
                ->first();

        return $due;
    }




    protected function getTotalDue($request, $id)
    {
        $user = User::findOrFail($id);

        if($user->type == 'customer') {
            return $this->getCustomerDue($request, $id);
        } elseif($user->type == 'supplier') {
            return $this->getSupplierDue($request, $id);
        }

        return 0;
    }
}

