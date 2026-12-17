<?php

namespace App\Http\Controllers\Admin\Order;

use App\Models\User;
use App\Lib\PartyBalanceSheet;
use App\Models\Account\OrderReturnPayment;
use App\Http\Requests\PartyRequest;
use App\Models\UserInfo;
use App\Constants\Status;
use App\Models\Order\Order;
use Illuminate\Http\Request;
use App\Models\NotificationLog;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Order\OrderReturn;
use App\Models\Account\Settlement;
use App\Http\Controllers\Controller;
use App\Models\Account\OrderPayment;
use Illuminate\Support\Facades\Auth;
use App\Models\Account\CustomerAdvance;
use Illuminate\Support\Facades\Validator;
use App\Models\Account\CustomerDuePayment;

class ManageCustomerController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(array $receivables = []): array
    {
        $due     = $receivables['receivable'] ?? [];
        $advance = $receivables['advance'] ?? [];

        return [
            'SL'           => null,
            'Company Name' => 'company_name',
            'Name'         => 'name',
            'Email'        => 'email',
            'Phone'        => 'mobile',
            'Address'      => 'address',
            'Orders'       => fn ($u) => 0 + $u->orders_count,
            'Opening'      => fn ($u) => number_format((float) $u->opening, 2),
            'Receivable'   => fn ($u) => number_format((float) ($due[$u->id] ?? 0), 2),
            'Advance'      => fn ($u) => number_format((float) ($advance[$u->id] ?? 0), 2),
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Short Form' => 'short_company_name',
            'Term' => 'term',
            'Sub. Amount' => 'amount',
            'Opening Due' => 'opening_due',
        ];
    }

    public function allUsers(Request $request)
    {
        return $this->customerScreen($request, null, 'All Customers', 'admin.customers.all');
    }

    public function activeUsers(Request $request)
    {
        return $this->customerScreen($request, 'active', 'Active Customers', 'admin.customers.active');
    }

    public function bannedUsers(Request $request)
    {
        return $this->customerScreen($request, 'banned', 'Banned Customers', 'admin.customers.banned');
    }

    /**
     * The three customer screens differ only by scope, so they share one body —
     * otherwise the ajax, export and pagination wiring would drift apart three
     * ways. Mirrors ManageSupplierController::supplierScreen().
     */
    protected function customerScreen(Request $request, ?string $scope, string $title, string $listRoute)
    {
        $query = User::query()->where('type', 'customer');

        if ($scope) {
            $query->$scope();
        }


        if ($request->company_name) {
            $query->where('company_name', 'like', '%' . $request->company_name . '%');
        }

        if ($request->name) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->mobile) {
            $query->where('mobile', 'like', '%' . $request->mobile . '%');
        }

        // One box that searches the same columns the three named filters cover.
        $this->applySearch($request, $query, ['company_name', 'name', 'email', 'mobile', 'address']);
        // users has no business date column — no date range on this screen.

        // withCount replaces $user->orders->count() in the row, which loaded every
        // order of every customer just to count them.
        $query->withCount('orders');

        if ($request->has('pdf') || $request->has('excel')) {
            $records = (clone $query)->orderBy('id', 'ASC')->take(static::$exportCap)->get();

            // receivable() costs 8 SUM queries per customer; batch the whole set.
            $data['users']       = $records;
            $data['receivables'] = User::receivableMapFor($records->pluck('id')->all());

            // Keeps the existing hand-built customer PDF; Excel comes from the map.
            static::$pdfRecordsAs = 'users';

            $footer = [
                'Address'    => 'Total',
                'Orders'     => (string) $records->sum('orders_count'),
                'Opening'    => number_format((float) $records->sum('opening'), 2),
                'Receivable' => number_format((float) array_sum($data['receivables']['receivable']), 2),
                'Advance'    => number_format((float) array_sum($data['receivables']['advance']), 2),
            ];

            if ($file = $this->exportResponse(
                $request, (clone $query)->orderBy('id', 'ASC'),
                $this->exportColumns($data['receivables']), $title, [],
                'admin.customers.customer_list_pdf', $footer
            )) {
                return $file;
            }
        }

        // Totals of every customer the filters match, not only this page.
        $all = (clone $query)->get();
        $sum = User::receivableMapFor($all->pluck('id')->all());

        $data['totals'] = [
            'opening' => (float) $all->sum('opening_due'),
            'due'     => (float) array_sum($sum['receivable']),
            'advance' => (float) array_sum($sum['advance']),
            'orders'  => (int) $all->sum('orders_count'),
        ];

        $data['users'] = $this->paginateFor($request, $query->orderBy('id', 'asc'));

        // receivable() costs 8 SUM queries per customer and
        // customeradvancebalance() 2 more; rendering them per row made this
        // screen 2,610 queries. One batched call covers the whole page.
        $data['receivables'] = User::receivableMapFor($data['users']->pluck('id')->all());

        $data['title']     = $title;
        $data['listRoute'] = $listRoute;

        if ($response = $this->ajaxTable($request, 'admin.customers.partials.__customer_table', $data)) {
            return $response;
        }

        return view('admin.customers.list', $data);
    }

    public function list()
    {
        // was User::active() with no type filter — the customer autocomplete
        // returned suppliers too. The search also hit users.username, a column
        // this schema has never had: every search returned SQLSTATE 42S22.
        $query = User::active()->where('type', 'customer');

        if (request()->search) {
            $query->where(function ($q) {
                $q->where('email', 'like', '%' . request()->search . '%')
                    ->orWhere('name', 'like', '%' . request()->search . '%')
                    ->orWhere('company_name', 'like', '%' . request()->search . '%')
                    ->orWhere('mobile', 'like', '%' . request()->search . '%');
            });
        }
        $users = $query->orderBy('id', 'desc')->paginate(getPaginate());
        return response()->json([
            'success' => true,
            'users' => $users,
            'more' => $users->hasMorePages()
        ]);
    }

    /**
     * Each tab owns exactly one partial, so a tab request fetches only that
     * one's rows instead of loading them all every time.
     */
    private const STATEMENT_TABS = [
        'orders'                     => 'admin.customers.partials.__order_list',
        'paymentHistory'             => 'admin.customers.partials.__payment_history',
        'v-pills-customerduepayment' => 'admin.customers.partials.__due_payment_history',
        'returns'                    => 'admin.partials.statement_returns',
        'transactionHistory'         => 'admin.partials.statement_transactions',
    ];

    /** Load one tab's rows on their own. */
    private function statementTabData(string $tab, User $customer): array
    {
        $id = $customer->id;

        return match ($tab) {
            'orders' => ['orders' => Order::with('orderdetail', 'reference')
                ->where('customer_id', $id)->orderBy('date')->orderBy('id')->get()],
            'paymentHistory' => ['orderpayments' => OrderPayment::with('order', 'paymentmethod', 'account', 'entryuser')
                ->where('customer_id', $id)->orderBy('date')->orderBy('id')->get()],
            'v-pills-customerduepayment' => ['customerduepayments' => CustomerDuePayment::with('paymentmethod', 'account', 'entryuser')
                ->where('customer_id', $id)->orderBy('date')->orderBy('id')->get()],
            'returns' => [
                'returns'       => OrderReturn::with('order')->where('customer_id', $id)->orderBy('created_at')->get(),
                'refunds'       => OrderReturnPayment::where('customer_id', $id)->orderBy('date')->orderBy('id')->get(),
                'amountColumn'  => 'totalamount',
                'returnRoute'   => 'admin.orderreturn.show',
                'refundHeading' => 'Refunds paid to customer',
            ],
            'transactionHistory' => ['transactionhistories' => PartyBalanceSheet::transactions($customer, 'customer')],
        };
    }

    public function statement($id)
    {
        $customer = User::where('type', 'customer')->findOrFail($id);

        // A tab request needs only its own rows — not the summary, and not the
        // other tables.
        if (request()->ajax() && request('tab')) {
            $partial = self::STATEMENT_TABS[request('tab') ?? ''] ?? null;

            abort_if(! $partial, 404);

            return view($partial, $this->statementTabData(request('tab'), $customer))->render();
        }

        $data = [
            'customer' => $customer,
            'sheet'    => PartyBalanceSheet::customer($customer),
        ];

        // Only the first tab renders inline; the rest arrive over ajax.
        $data += $this->statementTabData('orders', $customer);

        return view('admin.customers.statement', $data);
    }

    public function delete($id)
    {
        $user = User::findOrFail($id);

        // users has no soft delete, so this is permanent. A customer carrying
        // orders, payments or a due history is referenced by rows that would be
        // orphaned, and those rows are the ledger — refuse rather than strand
        // them. Ban the customer instead to take them out of circulation.
        $blockers = [
            'order'             => Order::where('customer_id', $id)->count(),
            'payment'           => OrderPayment::where('customer_id', $id)->count(),
            'due payment'       => CustomerDuePayment::where('customer_id', $id)->count(),
            'advance'           => CustomerAdvance::where('customer_id', $id)->count(),
            'return'            => OrderReturn::where('customer_id', $id)->count(),
        ];

        $held = array_filter($blockers);

        if ($held) {
            $parts = [];
            foreach ($held as $what => $count) {
                $parts[] = $count.' '.$what.($count > 1 ? 's' : '');
            }

            $notify[] = ['error', 'This customer cannot be deleted — '
                .implode(', ', $parts).' still reference them. Ban the customer instead.'];

            return back()->withNotify($notify);
        }

        $user->delete();

        $notify[] = ['success', 'Customer deleted'];
        return back()->withNotify($notify);
    }
    
    

    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(PartyRequest $request)
    {
        $user = new User();
        $user->type               = 'customer';
        $user->name               = $request->name;
        $user->company_name       = $request->company_name;
        $user->mobile             = $request->mobile;
        $user->email              = $request->email;
        // Nobody signs in with a guessable default.
        $user->password           = bcrypt($request->password ?: \Illuminate\Support\Str::random(24));
        $user->address            = $request->address;
        $user->short_company_name = $request->short_company_name;
        $user->subscribe          = $request->subscribe;
        $user->term               = $request->term;
        $user->amount             = $request->amount;
        $user->opening            = $request->opening ?? 0;
        $user->opening_due        = $request->opening ?? 0;
        $user->save();

        $notify[] = ['success', 'Customer successfully added'];
        return to_route('admin.customers.all')->withNotify($notify);
    }

    public function detail($id)
    {
        $user  = User::where('type', 'customer')->findOrFail($id);
        $stats = \App\Lib\CustomerStatistics::build($user);

        return view('admin.customers.detail', compact('user', 'stats'));
    }

    public function update(PartyRequest $request, $id)
    {
        $user = User::where('type', 'customer')->findOrFail($id);

        $user->company_name       = $request->company_name;
        $user->short_company_name = $request->short_company_name;
        $user->mobile             = $request->mobile;
        $user->name               = $request->name;
        $user->email              = $request->email;
        $user->address            = $request->address;
        $user->subscribe          = $request->subscribe;
        $user->term               = $request->term;
        $user->amount             = $request->amount;
        $user->opening            = $request->opening ?? 0;
        $user->opening_due        = $request->opening ?? 0;
        $user->save();

        \App\Lib\CustomerBalance::refresh((int) $user->id);

        $notify[] = ['success', 'Customer updated successfully'];
        return to_route('admin.customers.all')->withNotify($notify);
    }

    public function login($id)
    {
        $user = User::where('type', 'customer')->findOrFail($id);
        Auth::loginUsingId($user->id);
        return to_route('user.home');
    }

    public function status(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->status == Status::USER_ACTIVE) {
            $request->validate(['reason' => 'required|string|max:255']);
            $user->status     = Status::USER_BAN;
            $user->ban_reason = $request->reason;
            $notify[]         = ['success', 'Customer banned successfully'];
        } else {
            $user->status     = Status::USER_ACTIVE;
            $user->ban_reason = null;
            $notify[]         = ['success', 'Customer unbanned successfully'];
        }

        $user->save();
        return back()->withNotify($notify);
    }

    public function showNotificationSingleForm($id)
    {
        $user    = User::findOrFail($id);
        $general = gs();

        if (!$general->en && !$general->sn) {
            $notify[] = ['warning', 'Notification options are disabled currently'];
            return to_route('admin.customers.detail', $user->id)->withNotify($notify);
        }

        return view('admin.customers.notification_single', compact('user'));
    }

    public function sendNotificationSingle(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string',
            'subject' => 'required|string',
        ]);

        $user = User::findOrFail($id);

        notify($user, 'DEFAULT', [
            'subject' => $request->subject,
            'message' => $request->message,
        ]);

        $notify[] = ['success', 'Notification sent successfully'];
        return back()->withNotify($notify);
    }

    public function showNotificationAllForm()
    {
        $general = gs();

        if (!$general->en && !$general->sn) {
            $notify[] = ['warning', 'Notification options are disabled currently'];
            return to_route('admin.dashboard')->withNotify($notify);
        }

        $notifyToUser = User::notifyToUser();
        $users        = User::active()->where('type', 'customer')->count();

        return view('admin.customers.notification_all', compact('users', 'notifyToUser'));
    }

    public function sendNotificationAll(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message'                      => 'required',
            'subject'                      => 'required',
            'start'                        => 'required|integer|gte:0',
            'batch'                        => 'required|integer|gt:0',
            'being_sent_to'                => 'required',
            'user'                         => 'required_if:being_sent_to,selectedUsers',
            'number_of_top_deposited_user' => 'required_if:being_sent_to,topDepositedUsers|integer|gte:0',
            'number_of_days'               => 'required_if:being_sent_to,notLoginUsers|integer|gte:0',
        ], [
            'number_of_days.required_if'               => 'Number of days field is required',
            'number_of_top_deposited_user.required_if' => 'Number of top deposited user field is required',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->all()]);
        }

        // being_sent_to reaches a dynamic scope call, so it has to be one of the
        // groups the form actually offers — not any method name a crafted
        // request can supply.
        $scope = $request->being_sent_to;

        if (!array_key_exists($scope ?? '', User::notifyToUser())) {
            return response()->json(['error' => ['Invalid recipient group']]);
        }

        $users = User::oldest()->active()->where('type', 'customer')->$scope()
            ->skip($request->start)->limit($request->batch)->get();

        foreach ($users as $user) {
            notify($user, 'DEFAULT', [
                'subject' => $request->subject,
                'message' => $request->message,
            ]);
        }

        return response()->json(['total_sent' => $users->count()]);
    }

    public function notificationLog($id)
    {
        $user = User::findOrFail($id);
        $logs = NotificationLog::where('user_id', $id)->with('user')
            ->orderBy('id', 'desc')->paginate(getPaginate());

        return view('admin.reports.notification_history', compact('logs', 'user'));
    }
}
