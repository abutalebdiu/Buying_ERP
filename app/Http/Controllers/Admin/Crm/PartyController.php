<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\PartyRequest;
use App\Models\Crm\BuyerBrand;
use App\Models\Crm\BuyerVisit;
use App\Models\Crm\Certificate;
use App\Models\Crm\Communication;
use App\Models\Crm\Opportunity;
use App\Models\Crm\PartyAddress;
use App\Models\Crm\PartyBankAccount;
use App\Models\Crm\PartyContact;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Parties of every type (buyers, factories, forwarders ...) with their contacts, addresses,
 * bank accounts, certificates and CRM history on one page.
 * Parties are rows of `users`; customers and suppliers keep their own screens for balances,
 * so this screen never deletes a party and never touches opening balances.
 */
class PartyController extends Controller
{
    use \App\Traits\AjaxTable;

    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Type' => 'type',
            'Company' => 'company_name',
            'Contact Person' => 'name',
            'Mobile' => 'mobile',
            'Email' => 'email',
            'Country' => 'country.name',
        ];
    }

    protected function baseQuery(Request $request)
    {
        return User::query()
            ->with(['country:id,name', 'currency:id,code'])
            ->when(array_key_exists((string) $request->type, PartyRequest::TYPES), fn ($q) => $q->where('type', $request->type))
            ->latest('id');
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery($request);
        $this->applySearch($request, $query, ['code', 'company_name', 'short_company_name', 'name', 'mobile', 'email']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Party List')) {
            return $file;
        }

        $data['parties'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.parties.inc.table', $data)) {
            return $response;
        }

        $data['counts'] = User::query()->select('type', DB::raw('count(*) as total'))->groupBy('type')->pluck('total', 'type');
        $data['types'] = PartyRequest::TYPES;

        return view('admin.crm.parties.view', $data);
    }

    public function create(Request $request)
    {
        return view('admin.crm.parties.create', $this->lookups());
    }

    public function store(PartyRequest $request)
    {
        $party = new User();
        $this->fill($party, $request);
        // Parties do not sign in from here; nobody gets a guessable password.
        $party->password = bcrypt(Str::random(32));
        $party->save();

        $notify[] = ['success', 'Party successfully added'];

        return to_route('admin.party.show', $party->id)->withNotify($notify);
    }

    public function show(User $party)
    {
        $party->load(['country:id,name', 'currency:id,code,name', 'paymentTerm:id,code,name', 'branch:id,code,name']);
        $morph = User::class;

        $related = [
            'contacts' => PartyContact::where('user_id', $party->id)->latest('id')->get(),
            'addresses' => PartyAddress::with(['country:id,name', 'port:id,code,name'])->where('user_id', $party->id)->latest('id')->get(),
            'banks' => PartyBankAccount::with(['currency:id,code', 'verifiedBy:id,name'])->where('user_id', $party->id)->latest('id')->get(),
            'certificates' => Certificate::where('holder_type', $morph)->where('holder_id', $party->id)->orderBy('expires_on')->get(),
            'brands' => BuyerBrand::where('buyer_id', $party->id)->latest('id')->get(),
            'opportunities' => Opportunity::with('currency:id,code')->where('buyer_id', $party->id)->latest('id')->get(),
            'communications' => Communication::with('owner:id,name')->where('related_type', $morph)->where('related_id', $party->id)->latest('happened_at')->get(),
            'visits' => BuyerVisit::where('buyer_id', $party->id)->latest('arrive_on')->get(),
        ];

        return view('admin.crm.parties.show', compact('party', 'related', 'morph') + ['types' => PartyRequest::TYPES]);
    }

    public function edit(User $party)
    {
        return view('admin.crm.parties.edit', array_merge(['item' => $party], $this->lookups($party)));
    }

    public function update(PartyRequest $request, User $party)
    {
        $this->fill($party, $request);
        if ($request->has('status')) {
            $party->status = (int) $request->status;
        }
        $party->save();

        $notify[] = ['success', 'Party successfully updated'];

        return to_route('admin.party.show', $party->id)->withNotify($notify);
    }

    /**
     * A second person confirms a bank account before money is sent to it (maker-checker):
     * whoever added or last changed the account cannot verify it. Any later change to the
     * bank details clears the mark again (App\Traits\ResetsBankVerification).
     */
    public function verifyBank(PartyBankAccount $account)
    {
        $me = auth('admin')->id();
        if (in_array($me, array_filter([$account->entry_id, $account->edit_id]))) {
            $notify[] = ['error', 'Another user has to verify a bank account that you added or changed'];

            return back()->withNotify($notify);
        }

        $account->verified_by = $me;
        $account->saveQuietly();

        $notify[] = ['success', 'Bank account verified'];

        return to_route('admin.party.show', $account->user_id)->withNotify($notify);
    }

    /**
     * Portal access for a buyer or factory: turn on with a password staff set, change the
     * password, or turn off. The party signs in at /user/login with its email or mobile.
     */
    public function portal(\Illuminate\Http\Request $request, User $party)
    {
        abort_unless(in_array($party->type, ['buyer', 'factory'], true), 404);

        $action = $request->validate(['action' => ['required', 'in:on,password,off']])['action'];

        if ($action === 'off') {
            $party->forceFill(['portal_on_at' => null, 'portal_on_by' => null, 'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(40)),
                'remember_token' => null])->save();
            \App\Support\Security::audit('users', $party->id, 'portal_off', ['portal' => 'off']);

            return back()->withNotify([['success', 'Portal access turned off']]);
        }

        if ($action === 'password' && ! $party->portal_on_at) {
            return back()->withNotify([['error', 'Turn the portal on first']]);
        }
        if (! $party->email && ! $party->mobile) {
            return back()->withNotify([['error', 'Add an email or mobile to the party first; it is the portal user name']]);
        }
        foreach (['email', 'mobile'] as $field) {
            if ($party->{$field} && User::where($field, $party->{$field})->where('id', '!=', $party->id)->exists()) {
                return back()->withNotify([['error', 'Another party has the same ' . $field . '; change one of them first so the sign-in is not mixed up']]);
            }
        }

        $request->validate([
            'portal_password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->max(100)->letters()->numbers()],
        ], [], ['portal_password' => 'Password']);

        $fill = ['password' => \Illuminate\Support\Facades\Hash::make($request->input('portal_password')), 'remember_token' => null];
        if ($action === 'on') {
            $fill += ['portal_on_at' => now(), 'portal_on_by' => auth('admin')->id(), 'status' => 1];
        }
        $party->forceFill($fill)->save();
        \App\Support\Security::audit('users', $party->id, $action === 'on' ? 'portal_on' : 'portal_password', ['portal' => $action]);

        return back()->withNotify([['success', $action === 'on' ? 'Portal access turned on. Give the party its user name and password.' : 'Portal password changed']]);
    }

    /** Only the party fields; balances, password and sign-in data stay as they are. */
    protected function fill(User $party, PartyRequest $request): void
    {
        foreach (['type', 'code', 'company_name', 'short_company_name', 'name', 'email', 'mobile', 'country_id', 'currency_id',
                     'payment_term_id', 'branch_id', 'is_bonded', 'bond_licence_no', 'bond_expires_on', 'address'] as $field) {
            $party->{$field} = $request->validated($field);
        }
        $party->credit_limit = $request->validated('credit_limit') ?? 0;
        if (! $party->is_bonded) {
            $party->bond_licence_no = null;
            $party->bond_expires_on = null;
        }
    }

    protected function lookups(?User $item = null): array
    {
        $active = fn ($table, $col) => DB::table($table)
            ->when(\Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->{$col}));

        return [
            'types' => $item && in_array($item->type, ['customer', 'supplier'])
                ? [$item->type => PartyRequest::TYPES[$item->type ?? '']]
                : array_intersect_key(PartyRequest::TYPES, array_flip(PartyRequest::NEW_TYPES)),
            'countryOptions' => $active('countries', 'country_id')->orderBy('name')->pluck('name', 'id'),
            'currencyOptions' => $active('currencies', 'currency_id')->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => "{$r->code} - {$r->name}"]),
            'paymentTermOptions' => $active('payment_terms', 'payment_term_id')->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => "{$r->code} - {$r->name}"]),
            'branchOptions' => $active('branches', 'branch_id')->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => "{$r->code} - {$r->name}"]),
        ];
    }
}
