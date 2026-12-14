<?php

namespace App\Http\Controllers\Admin\Report;

use App\Exports\PartyStatementExport;
use App\Exports\PartyStatementsExport;
use App\Http\Controllers\Controller;
use App\Lib\PartyStatement;
use App\Lib\StatementMail;
use App\Models\NotificationLog;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/** Customer and supplier ledgers: every party's balance, then one party's statement. */
class PartyLedgerController extends Controller
{
    /** Where each side's movements live: table => the column naming the party. */
    private const SOURCES = [
        'customer' => ['orders' => 'customer_id', 'order_payments' => 'customer_id', 'customer_due_payments' => 'customer_id',
            'order_returns' => 'customer_id', 'order_return_payments' => 'customer_id'],
        'supplier' => ['purchses' => 'supplier_id', 'order_supplier_payments' => 'supplier_id', 'supplier_due_payments' => 'supplier_id',
            'purchase_returns' => 'supplier_id', 'purchase_return_payments' => 'supplier_id'],
    ];

    public function customer(Request $request)
    {
        return $this->render($request, 'customer', $request->query('party'));
    }

    public function supplier(Request $request)
    {
        // The wide breakdown of one supplier is ?view=detail, as on the customer side.
        if ($request->query('view') === 'detail' && $request->query('party')) {
            return app(\App\Http\Controllers\Admin\Order\SupplierLedgerController::class)
                ->show($request, $request->query('party'));
        }

        return $this->render($request, 'supplier', $request->query('party'));
    }

    public function render(Request $request, string $side, $partyId = null)
    {
        $request->validate([
            'party'      => 'nullable|integer',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'include'    => 'nullable|in:active,balance',
        ]);

        $parties = User::where('type', $side)->orderByRaw("COALESCE(NULLIF(company_name, ''), name)")
            ->get(['id', 'name', 'company_name', 'mobile']);

        $withBalance = $request->boolean('balance', true);
        $statement   = null;
        $balances    = collect();

        if ($partyId) {
            $party     = User::where('type', $side)->findOrFail($partyId);
            $statement = PartyStatement::build($party, $side, $this->date($request, 'start_date'), $this->date($request, 'end_date'));
            $file      = $side . '-ledger-' . $party->id . '-' . date('Y-m-d');

            if ($request->has('pdf') || $request->has('print')) {
                $pdf = $this->pdf(collect([$statement]), $withBalance);

                return $request->has('print') ? $pdf->stream("$file.pdf") : $pdf->download("$file.pdf");
            }

            if ($request->has('excel')) {
                return Excel::download(new PartyStatementExport($statement, $withBalance), "$file.xlsx");
            }
        } elseif ($request->has('pdf') || $request->has('excel')) {
            return $this->everyParty($request, $side, $withBalance);
        } else {
            $ids = $parties->pluck('id')->all();
            $map = $side === 'customer' ? (User::receivableMapFor($ids)['receivable'] ?? []) : User::payableMapFor($ids);

            $balances = $parties->map(fn ($p) => ['party' => $p, 'balance' => round((float) ($map[$p->id] ?? 0), 2)])
                ->filter(fn ($row) => abs($row['balance']) > 0.004)
                ->sortByDesc('balance')->values();
        }

        return view('report.partyledger.index', compact('side', 'parties', 'statement', 'balances', 'withBalance'));
    }

    /** Sends one party's ledger to the address the person typed or confirmed. */
    public function email(Request $request)
    {
        $input = $request->validate([
            'side'         => 'required|in:customer,supplier',
            'party'        => 'required|integer',
            'to'           => 'required|email|max:150',
            'subject'      => 'required|string|max:150',
            'message'      => 'nullable|string|max:2000',
            'start_date'   => 'nullable|date',
            'end_date'     => 'nullable|date|after_or_equal:start_date',
            'attach_excel' => 'nullable|boolean',
        ]);

        $party     = User::where('type', $input['side'])->findOrFail($input['party']);
        $statement = PartyStatement::build($party, $input['side'], $this->date($request, 'start_date'), $this->date($request, 'end_date'));
        try {
            $this->deliver($statement, $input['to'], $input['subject'], $input['message'] ?? '',
                $request->boolean('attach_excel'), $request->boolean('balance', true));
        } catch (Throwable $e) {
            Log::error('Ledger email failed: ' . $e->getMessage());

            return back()->withInput()->withNotify([['error', 'The email was not sent: ' . $e->getMessage()]]);
        }

        return back()->withNotify([['success', 'Ledger sent to ' . $input['to']]]);
    }

    /** Who would receive their ledger, to be checked and confirmed before anything is sent. */
    public function bulk(Request $request)
    {
        $request->validate([
            'side'       => 'required|in:customer,supplier',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'include'    => 'nullable|in:active,balance',
        ]);

        $side       = $request->query('side');
        $include    = $request->query('include', 'balance');
        $from       = $this->date($request, 'start_date');
        $to         = $this->date($request, 'end_date');
        $statements = $this->ledgers($side, $from, $to, $include === 'balance');

        $lastSent = NotificationLog::where('notification_type', 'email')
            ->whereIn('user_id', $statements->map(fn ($s) => $s['party']->id))
            ->groupBy('user_id')->selectRaw('user_id, MAX(created_at) AS at')->pluck('at', 'user_id');

        $rows = $statements->map(fn (array $s) => [
            'statement' => $s,
            'email'     => $this->address($s['party']),
            'lastSent'  => $lastSent[$s['party']->id] ?? null,
        ]);

        // One address on several parties is worth a second look before sending.
        $shared = $rows->pluck('email')->filter()->map(fn ($e) => mb_strtolower($e))->countBy()->filter(fn ($n) => $n > 1);

        return view('report.partyledger.bulk', compact('side', 'include', 'from', 'to', 'rows', 'shared'));
    }

    /**
     * Sends one party of a confirmed list; the page calls this once for each.
     * The address is the saved one, never one posted with the request.
     */
    public function bulkSend(Request $request)
    {
        $input = $request->validate([
            'side'         => 'required|in:customer,supplier',
            'party'        => 'required|integer',
            'confirmed'    => 'accepted',
            'subject'      => 'required|string|max:150',
            'message'      => 'nullable|string|max:2000',
            'start_date'   => 'nullable|date',
            'end_date'     => 'nullable|date|after_or_equal:start_date',
            'attach_excel' => 'nullable|boolean',
        ]);

        $answer = fn (string $status, string $text) => response()->json(['status' => $status, 'message' => $text]);

        $party = User::where('type', $input['side'])->findOrFail($input['party']);
        $to    = $this->address($party);

        if (!$to) {
            return $answer('skipped', 'No email address is saved');
        }

        // A second click or a reloaded page must not mail the same ledger twice.
        $recent = NotificationLog::where('user_id', $party->id)->where('sent_to', $to)
            ->where('subject', $input['subject'])->where('created_at', '>=', now()->subMinutes(10))->exists();

        if ($recent) {
            return $answer('skipped', 'Already sent in the last 10 minutes');
        }

        $statement = PartyStatement::build($party, $input['side'], $this->date($request, 'start_date'), $this->date($request, 'end_date'));

        try {
            $this->deliver($statement, $to, $input['subject'], $input['message'] ?? '', $request->boolean('attach_excel'), true);
        } catch (Throwable $e) {
            Log::error('Ledger email failed: ' . $e->getMessage());

            return $answer('failed', $e->getMessage());
        }

        return $answer('sent', 'Sent to ' . $to);
    }

    private function address(User $party): ?string
    {
        $email = trim((string) $party->email);

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /** Mails the PDF (and the Excel if asked) and logs it against the party. Throws if refused. */
    private function deliver(array $statement, string $to, string $subject, string $note, bool $excel, bool $withBalance): void
    {
        $party = $statement['party'];
        $file  = $statement['side'] . '-ledger-' . $party->id . '-' . date('Y-m-d');

        $files = [['name' => "$file.pdf", 'type' => 'application/pdf', 'data' => $this->pdf(collect([$statement]), $withBalance)->output()]];

        if ($excel) {
            $files[] = [
                'name' => "$file.xlsx",
                'type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'data' => Excel::raw(new PartyStatementExport($statement, $withBalance), \Maatwebsite\Excel\Excel::XLSX),
            ];
        }

        $body = view('report.partyledger.mail', compact('statement', 'note'))->render();

        StatementMail::send($to, $statement['name'], $subject, $body, $files);

        // Shows on the party's notification log, with who sent it and to where.
        $log = new NotificationLog();
        $log->user_id           = $party->id;
        $log->notification_type = 'email';
        $log->sender            = auth('admin')->user()?->name;
        $log->sent_from         = gs('email_from');
        $log->sent_to           = $to;
        $log->subject           = $subject;
        $log->message           = $body;
        $log->save();
    }

    /** Every ledger in one file: a sheet each in Excel, a page each in PDF. */
    private function everyParty(Request $request, string $side, bool $withBalance)
    {
        set_time_limit(600);
        ini_set('memory_limit', '1024M');

        $statements = $this->ledgers($side, $this->date($request, 'start_date'), $this->date($request, 'end_date'),
            $request->query('include') === 'balance');

        if ($statements->isEmpty()) {
            return back()->withNotify([['info', 'There is no ledger to export for this period.']]);
        }

        $file = $side . '-ledgers-' . date('Y-m-d');

        return $request->has('excel')
            ? Excel::download(new PartyStatementsExport($statements, $side, $withBalance), "$file.xlsx")
            : $this->pdf($statements, $withBalance)->download("$file.pdf");
    }

    /** The ledgers worth showing for one side, by name. */
    private function ledgers(string $side, ?string $from, ?string $to, bool $balanceOnly): Collection
    {
        set_time_limit(600);

        // Only parties that can have something to show are worth building.
        $ids = User::where('type', $side)->where('opening', '!=', 0)->pluck('id');

        foreach (self::SOURCES[$side] as $table => $column) {
            $ids = $ids->merge(DB::table($table)->distinct()->pluck($column));
        }

        $ids = $ids->merge(DB::table('settlements')->where('user_type', ucfirst($side))->distinct()->pluck('user_id'));

        return User::where('type', $side)->whereIn('id', $ids->unique()->all())
            ->orderByRaw("COALESCE(NULLIF(company_name, ''), name)")->get()
            ->map(fn (User $party) => PartyStatement::build($party, $side, $from, $to))
            ->filter(fn (array $s) => abs($s['closing']) > 0.004 || (!$balanceOnly && $s['lines']->isNotEmpty()))
            ->values();
    }

    private function pdf(Collection $statements, bool $withBalance)
    {
        return Pdf::loadView('report.partyledger.pdf', compact('statements', 'withBalance'))->setPaper('a4', 'portrait');
    }

    private function date(Request $request, string $key): ?string
    {
        return $request->filled($key) ? date('Y-m-d', strtotime($request->input($key))) : null;
    }
}
