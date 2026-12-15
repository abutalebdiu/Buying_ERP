<?php

namespace Database\Seeders\Demo;

use App\Models\Admin;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Stage 10: the money that comes in after goods ship, and the claims around it.
 *
 * Like the export stage, everything is planned as a list of dated steps (a timeline) and played in date order, so the
 * numbers (CMI-2026-0001, RLZ-..., FP-..., CN-...), the journal entries and created_at all run in the order things
 * happened. Money posts through the Eloquent models, exactly as the screens do (commission invoices, receipts, bill
 * submissions, export money and its shares, factory payables, claims, credit / debit notes, recoveries).
 *
 * The story (today is 15 Dec 2026, commission.income_policy = on_receipt, orders post through the export flow):
 *   O01 Anadolu  pass-through, own sight LC : proceeds 24 Nov, shared out the same day (commission kept, factory paid).
 *   O02 Thames   commission-only, factory LC: factory's money only tracked; our commission paid by the buyer on 10 Dec.
 *   O03 Bellavita pass-through, TT-30        : bill lodged 8 Dec, paid early on 14 Dec (due 22 Dec), AIT and a small charge.
 *   O04 Nordlys  pass-through, own sight LC : documents accepted 8 Dec after the waiver; proceeds awaited; commission
 *                                              invoice past its 14-day due date.
 *   O05 Lone Star direct export              : 30% advance (28 Oct) posted as a customer advance; the 70% TT balance
 *                                              due 13 Dec is overdue (reminder and note, no receipt).
 *   O06 Rhein    pass-through, usance LC     : discrepant documents still with the bank; a quality claim agreed with a
 *                                              credit note and a debit note to the factory; a late-shipment claim open.
 *
 * Run: DB_DATABASE=bh_demo_c php artisan db:seed --class='Database\Seeders\Demo\IncomeClaimsSeeder'   (IC_DRY=1 = print, then roll back)
 */
class IncomeClaimsSeeder extends Seeder
{
    /** @var array<int, array{date: string, prio: int, seq: int, fn: \Closure}> */
    private array $queue = [];

    /** @var array<string, object> order key (O01..O20) => orders row */
    private array $o = [];

    /** @var array<string, int> order key => shipment id */
    private array $ship = [];

    /** @var array<string, object> order key => commercial invoice row */
    private array $ci = [];

    /** @var array<string, mixed> kind => key => id (filled while the timeline plays) */
    private array $id = [];

    /** @var array<string, int> journal entries per source before this stage */
    private array $entriesBefore = [];

    private const TOUCHED = ['customer_advances', 'transaction_histories', 'bill_submissions', 'commission_invoices', 'commission_invoice_lines', 'commission_receipts',
        'commission_receipt_allocations', 'realizations', 'realization_distributions', 'factory_payables', 'buyer_claims', 'claim_lines', 'credit_debit_notes',
        'factory_recoveries', 'post_costings', 'communications', 'reminders', 'journal_entries', 'journal_lines', 'audit_logs'];

    public function run(): void
    {
        Demo::boot();
        $started = microtime(true);
        if (DB::table('commission_invoices')->exists() || DB::table('realizations')->exists()) {
            throw new \RuntimeException('Demo seed: commission invoices or export money already exist; this stage runs once on a fresh stage-9 database.');
        }
        $before = $this->counts();
        $this->entriesBefore = DB::table('journal_entries')->selectRaw('source_type, count(*) n')->groupBy('source_type')->pluck('n', 'source_type')->all();
        $dry = (bool) env('IC_DRY');
        DB::beginTransaction();
        try {
            $this->load();
            $this->plan();
            $this->play();
            $this->verify();
            $this->report($started, $before, $dry);
            $dry ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            Carbon::setTestNow();
            Auth::guard('admin')->loginUsingId(1);
        }
    }

    // ------------------------------------------------------------------ the timeline

    /** Plan a step for a date. Steps of one day run in order of $prio, then in the order they were planned. */
    private function at(string $date, int $prio, \Closure $fn): void
    {
        $this->queue[] = ['date' => $date, 'prio' => $prio, 'seq' => count($this->queue), 'fn' => $fn];
    }

    private function play(): void
    {
        usort($this->queue, fn ($a, $b) => [$a['date'], $a['prio'], $a['seq']] <=> [$b['date'], $b['prio'], $b['seq']]);
        $tick = [];
        foreach ($this->queue as $e) {
            if ($e['date'] > Demo::TODAY) {
                throw new \RuntimeException('Demo seed: a step is planned after today: ' . $e['date']);
            }
            $k = $tick[$e['date']] = ($tick[$e['date']] ?? -1) + 1;
            $time = sprintf('%02d:%02d:00', min(9 + intdiv($k, 6), 19), ($k % 6) * 9 + 14);
            Demo::at($e['date'] . ' ' . $time, $e['fn']);
        }
    }

    // ------------------------------------------------------------------ what the stage reads

    private function load(): void
    {
        foreach (['O01', 'O02', 'O03', 'O04', 'O05', 'O06'] as $key) {
            $po = Story::ORDERS[$key]['po'];
            $row = DB::table('orders')->where('po_number', $po)->first();
            if (! $row) {
                throw new \RuntimeException("Demo seed: order {$key} ({$po}) is missing; run the earlier stages first.");
            }
            $this->o[$key] = $row;
            $shipment = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->join('shipments as s', 's.id', '=', 'l.shipment_id')
                ->where('d.order_id', $row->id)->where('s.stage', 'shipped')->orderBy('s.id')->value('s.id');
            $ci = $shipment ? DB::table('commercial_invoices')->where('shipment_id', $shipment)->where('stage', 'final')->first() : null;
            if (! $ci) {
                throw new \RuntimeException("Demo seed: order {$key} has no shipped shipment with a final invoice.");
            }
            $this->ship[$key] = (int) $shipment;
            $this->ci[$key] = $ci;
        }
    }

    // ------------------------------------------------------------------ small helpers

    private function admin(string $username): int
    {
        return Demo::id('admins', 'username', $username);
    }

    /** Run a step as another admin (so entry_id, the audit trail and the journal's posted_by name the right person). */
    private function as(string $username, \Closure $fn)
    {
        Auth::guard('admin')->loginUsingId($this->admin($username));
        try {
            return $fn();
        } finally {
            Auth::guard('admin')->loginUsingId(1);
        }
    }

    private function cur(string $code): int
    {
        return Demo::id('currencies', 'code', $code);
    }

    private function rate(string $currency, string $date): float
    {
        $id = $this->cur($currency);
        $row = DB::table('exchange_rates')->where('currency_id', $id)->where('rate_date', '<=', $date)->orderByDesc('rate_date')->value('rate');

        return (float) ($row ?: DB::table('exchange_rates')->where('currency_id', $id)->orderBy('rate_date')->value('rate'));
    }

    private function party(string $code): int
    {
        return Demo::id('users', 'code', $code);
    }

    private function cc(string $key): string
    {
        return Story::ORDERS[$key]['cur'];
    }

    // ------------------------------------------------------------------ the plan

    private function plan(): void
    {
        $this->advance();
        $this->commissionInvoices();
        $this->o01();
        $this->o02();
        $this->o03();
        $this->o04();
        $this->o05();
        $this->o06();
        $this->postCosting();
    }

    /** O05: the 30% advance the buyer sent on 28 Oct, recorded as a customer advance on the export proceeds account. */
    private function advance(): void
    {
        $this->at('2026-10-28', 10, fn () => $this->as('rubel', function () {
            $buyer = $this->o['O05']->customer_id;
            $rate = $this->rate('USD', '2026-10-28');
            $usd = 53400.0;
            $base = round($usd * $rate, 2);
            $advance = \App\Models\Account\CustomerAdvance::create([
                'customer_id' => $buyer, 'payment_method_id' => DB::table('accounts')->where('id', 3)->value('payment_method_id'), 'account_id' => 3,
                'amount' => $base, 'date' => '2026-10-28', 'year' => 2026, 'currency_id' => $this->cur('USD'), 'exchange_rate' => $rate, 'base_amount' => $base,
                'used_amount' => 0, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
                'note' => 'Advance 30% of sales contract SC-2026-0002 (LS-PO-77120): USD ' . number_format($usd, 2) . ' at ' . $rate . ' received by TT into the BCB export proceeds account. The 70% balance is payable by TT against documents.',
            ]);
            $advance->tnx_no = 'CAA000' . $advance->id;
            $advance->save();
            \App\Lib\PaymentLedger::sync(15, $advance->id, $advance->tnx_no, 'credit', (float) $advance->amount, [
                'date' => '2026-10-28', 'account_id' => 3, 'payment_method_id' => $advance->payment_method_id, 'client_id' => $buyer, 'note' => $advance->note,
            ]);
            $this->id['advance'] = $advance->id;
        }));
    }

    /** One commission invoice per shipment the order earned commission on. */
    private function commissionInvoices(): void
    {
        $defs = [
            // key, invoice date, due date (null = 30 days), payer, remarks
            ['O01', '2026-11-17', null, 'customer', 'Pass-through order: the commission is kept out of the LC proceeds (4% of the invoice).'],
            ['O02', '2026-11-19', null, 'customer', 'Commission-only order: Thames pays the factory under the factory\'s LC and pays us 4.5% separately.'],
            ['O03', '2026-11-23', null, 'customer', 'Pass-through order on the Bellavita sales contract: EUR 0.18 a piece on 12,000 pieces, kept out of the TT.'],
            ['O04', '2026-11-29', '2026-12-13', 'customer', 'Pass-through order: to be kept out of the LC proceeds. Nordlys terms for commission are 14 days from the invoice.'],
            ['O06', '2026-12-09', null, 'customer', 'Pass-through order on a 90-day usance LC: kept out of the proceeds at maturity (March).'],
        ];
        foreach ($defs as [$key, $on, $due, $payer, $remarks]) {
            $this->at($on, 20, fn () => $this->as('shamima', function () use ($key, $on, $due, $remarks) {
                $inv = \App\Models\Realization\CommissionInvoice::create([
                    'payer_id' => $this->o[$key]->customer_id, 'order_id' => $this->o[$key]->id, 'shipment_id' => $this->ship[$key], 'invoice_on' => $on,
                    'due_on' => $due, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
                ]);
                $this->id['cmi'][$key] = $inv->id;
            }));
        }
    }

    /** O01: sight LC under our own name; money in on 24 Nov and shared out the same day. */
    private function o01(): void
    {
        $this->at('2026-11-24', 30, fn () => $this->as('shamima', function () {
            $rate = $this->rate('USD', '2026-11-24');
            $z = \App\Models\Realization\Realization::create([
                'commercial_invoice_id' => $this->ci['O01']->id, 'account_id' => 3, 'value_on' => '2026-11-24', 'exchange_rate' => $rate,
                'realized_amount' => 56700, 'short_amount' => 0, 'bank_charges' => 60, 'prc_no' => 'PRC-BCB-26-0381',
                'remarks' => 'Negotiated at sight on 23 Nov and credited on 24 Nov under LC ANG-LC-26-30871. Bank charges USD 60 taken from the proceeds; the bank also withheld AIT of USD 141.75 (0.25%).',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['rlz']['O01'] = $z->id;
        }));
        $this->at('2026-11-24', 31, fn () => $this->as('rubel', function () {
            $this->shareOut('O01', 8, 54432.00, 201.75, 'The USD 60 bank charge and USD 141.75 AIT are ours, so the factory is topped up directly.', '2026-11-24', 'ANADOLU-LC', 141.75);
        }));
    }

    /**
     * Shares one pass-through export money: our commission is kept, the rest goes to the factory (a payable made for its
     * price of what shipped). What the bank charged and the tax it withheld are ours, so the factory is paid that much
     * directly out of the money we keep.
     */
    private function shareOut(string $key, int $factoryId, float $factoryValue, float $topUp, string $note, string $on, string $tag, float $ait = 0.0): void
    {
        $z = \App\Models\Realization\Realization::find($this->id['rlz'][$key]);
        $net = round((float) $z->realized_amount - (float) $z->bank_charges, 4);
        $inv = \App\Models\Realization\CommissionInvoice::find($this->id['cmi'][$key]);
        $payable = \App\Models\Realization\FactoryPayable::create([
            'factory_id' => $factoryId, 'order_id' => $this->o[$key]->id, 'realization_id' => $z->id, 'amount' => $factoryValue, 'due_on' => $on,
            'paid_amount' => $topUp, 'paid_on' => $topUp > 0 ? $on : null, 'account_id' => $topUp > 0 ? 3 : null,
            'remarks' => 'The factory\'s price of what shipped. Paid out of the export money on ' . date('j M', strtotime($on)) . '. ' . $note,
            'status' => 'Active', 'entry_id' => auth('admin')->id(),
        ]);
        $this->id['fp'][$key] = $payable->id;
        \App\Models\Realization\RealizationDistribution::create([
            'realization_id' => $z->id, 'head' => 'commission', 'amount' => (float) $inv->amount, 'commission_invoice_id' => $inv->id,
            'remarks' => 'Commission kept out of the export money against ' . $inv->code . '.',
        ]);
        if ($ait > 0) {
            \App\Models\Realization\RealizationDistribution::create([
                'realization_id' => $z->id, 'head' => 'ait', 'amount' => $ait,
                'remarks' => 'AIT deducted at source from the export money (0.25% of the invoice).',
            ]);
        }
        \App\Models\Realization\RealizationDistribution::create([
            'realization_id' => $z->id, 'head' => 'factory', 'amount' => round($net - (float) $inv->amount - $ait, 4), 'factory_payable_id' => $payable->id,
            'remarks' => 'Balance of the export money paid to the factory.',
        ]);
    }

    /** O02: the LC and the money are the factory's; we only track them, and our commission comes from the buyer. */
    private function o02(): void
    {
        $this->at('2026-11-27', 30, fn () => $this->as('shamima', function () {
            $z = \App\Models\Realization\Realization::create([
                'commercial_invoice_id' => $this->ci['O02']->id, 'account_id' => null, 'value_on' => '2026-11-27', 'exchange_rate' => $this->rate('GBP', '2026-11-27'),
                'realized_amount' => 87600, 'short_amount' => 0, 'bank_charges' => 0,
                'remarks' => 'Paid at sight to Padma Knit Composite Ltd under its own LC THC/ILC/26/118204 (we only track it; the factory\'s bank holds the proceeds realisation certificate).',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['rlz']['O02'] = $z->id;
        }));
        // Thames sends GBP 4,000 for a commission of GBP 3,942.00: GBP 58.00 is left unallocated.
        $this->at('2026-12-10', 30, fn () => $this->as('rubel', function () {
            $r = \App\Models\Realization\CommissionReceipt::create([
                'payer_id' => $this->o['O02']->customer_id, 'account_id' => 3, 'received_on' => '2026-12-10', 'currency_id' => $this->cur('GBP'),
                'exchange_rate' => $this->rate('GBP', '2026-12-10'), 'amount' => 4000, 'bank_charges' => 15, 'bank_ref' => 'TT/GBP/26/118342',
                'remarks' => 'Thames remitted a round GBP 4,000 for the O02 commission (GBP 3,942.00). GBP 58.00 is held unallocated and will be set against the next Thames commission invoice.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['cmr']['O02'] = $r->id;
            \App\Models\Realization\CommissionReceiptAllocation::create([
                'commission_receipt_id' => $r->id, 'commission_invoice_id' => $this->id['cmi']['O02'],
                'amount' => (float) \App\Models\Realization\CommissionInvoice::find($this->id['cmi']['O02'])->amount,
            ]);
        }));
    }

    /** O03: TT 30 days from the 22 Nov B/L falls due on 22 Dec; Bellavita pays on 14 Dec. */
    private function o03(): void
    {
        $this->at('2026-12-08', 30, fn () => $this->as('shamima', function () {
            $b = \App\Models\Realization\BillSubmission::create([
                'commercial_invoice_id' => $this->ci['O03']->id, 'account_id' => 3, 'payment_mode' => 'da', 'tenor_days' => 14, 'submitted_on' => '2026-12-08',
                'amount' => (float) $this->ci['O03']->total, 'bank_ref' => 'BFC-BCB-26-0213',
                'remarks' => 'Documents and EXP lodged with the AD bank on 8 Dec. Contract SC-2026-0001: TT 30 days after the B/L (22 Nov), so due on 22 Dec; entered as a 14-day tenor so the due date reads 22 Dec.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['bs']['O03'] = $b->id;
        }));
        $this->at('2026-12-14', 30, fn () => $this->as('shamima', function () {
            $z = \App\Models\Realization\Realization::create([
                'commercial_invoice_id' => $this->ci['O03']->id, 'account_id' => 3, 'value_on' => '2026-12-14', 'exchange_rate' => $this->rate('EUR', '2026-12-14'),
                'realized_amount' => 56400, 'short_amount' => 0, 'bank_charges' => 45, 'prc_no' => 'PRC-BCB-26-0447',
                'remarks' => 'Bellavita paid by TT on 14 Dec, eight days before the 22 Dec due date. Bank charges EUR 45; the bank withheld AIT of EUR 141.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['rlz']['O03'] = $z->id;
        }));
        $this->at('2026-12-14', 31, fn () => $this->as('rubel', function () {
            $this->shareOut('O03', 8, 54240.00, 186.0, 'EUR 45 bank charge and EUR 141 AIT are ours, so the factory is topped up directly.', '2026-12-14', 'BELLAVITA-TT', 141.0);
        }));
        $this->at('2026-12-14', 40, fn () => $this->as('shamima', function () {
            $c = \App\Models\Crm\Communication::create([
                'related_type' => 'App\\Models\\User', 'related_id' => $this->o['O03']->customer_id, 'type' => 'email', 'happened_at' => '2026-12-14 14:20:00',
                'subject' => 'BV-ORD-2610-33: TT received eight days early',
                'body' => 'Giulia\'s accounts team released the TT earlier than the 22 December due date: EUR 56,400 credited on 14 December. Sent them the payment receipt and thanked them. The order is now fully settled.',
                'owner_id' => 3, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['comm']['O03'] = $c->id;
        }));
    }

    /** O04: documents accepted on 8 Dec after the waiver; the money has not come, and the commission invoice is past its due date. */
    private function o04(): void
    {
        $this->at('2026-12-08', 35, fn () => $this->as('rubel', function () {
            $p = \App\Models\Realization\FactoryPayable::create([
                'factory_id' => 12, 'order_id' => $this->o['O04']->id, 'realization_id' => null, 'amount' => 136800, 'due_on' => '2026-12-29', 'paid_amount' => 0,
                'remarks' => 'Surma Apparels\' price of the 15,000 hoodies shipped on 28 Nov. Payable out of the LC proceeds once Nordlys Handelsbank pays; latest 29 Dec.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['fp']['O04'] = $p->id;
        }));
        $this->at('2026-12-15', 40, fn () => $this->as('shamima', function () {
            $c = \App\Models\Crm\Communication::create([
                'related_type' => 'App\\Models\\User', 'related_id' => $this->o['O04']->customer_id, 'type' => 'email', 'happened_at' => '2026-12-15 11:05:00', 'next_action_on' => '2026-12-17',
                'subject' => 'NF-4500231: LC proceeds not credited yet',
                'body' => 'The documents under LC NF-DC-2026-004417 were accepted by our bank on 8 December after the buyer waived the "Pullover hoodie / Hooded sweatshirt" wording. The issuing bank has not paid yet; BCB trade desk says the credit is still with Nordlys Handelsbank. Asked Elin to chase her bank. The second BTB bill of BDT 2.7 million matures on 20 December, so this is getting tight.',
                'owner_id' => 3, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['comm']['O04'] = $c->id;
            Demo::put('reminders', ['remindable_type' => 'App\\Models\\Crm\\Communication', 'remindable_id' => $c->id, 'remind_at' => '2026-12-17 09:00:00', 'channel' => 'bell',
                'admin_id' => $this->admin('shamima'), 'sent_at' => null, 'status' => 'Active', 'entry_id' => $this->admin('shamima')]);
        }));
    }

    /** O05: direct export; the 70% balance is overdue. */
    private function o05(): void
    {
        $this->at('2026-12-13', 30, fn () => $this->as('shamima', function () {
            $b = \App\Models\Realization\BillSubmission::create([
                'commercial_invoice_id' => $this->ci['O05']->id, 'account_id' => 3, 'payment_mode' => 'tt', 'submitted_on' => '2026-12-13',
                'amount' => 124600, 'bank_ref' => 'BFC-BCB-26-0229',
                'remarks' => 'The 70% balance (USD 124,600) of CI-2026-0005 after the USD 53,400 advance of 28 Oct. Due by TT against the documents on 13 Dec; not received.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['bs']['O05'] = $b->id;
        }));
        $this->at('2026-12-14', 40, fn () => $this->as('shamima', function () {
            $c = \App\Models\Crm\Communication::create([
                'related_type' => 'App\\Models\\User', 'related_id' => $this->o['O05']->customer_id, 'type' => 'email', 'happened_at' => '2026-12-14 10:30:00', 'next_action_on' => '2026-12-17',
                'subject' => 'LS-PO-77120: USD 124,600 balance overdue since 13 December',
                'body' => 'The 70% balance of CI-2026-0005 (USD 124,600) was due by TT against documents on 13 December and has not arrived. Wrote to Jason with the invoice, the B/L and the bank\'s collection reference BFC-BCB-26-0229 and asked for the TT copy. He says their treasury releases foreign payments on Wednesdays. If nothing is in by Friday we will call.',
                'owner_id' => 4, 'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['comm']['O05'] = $c->id;
            Demo::put('reminders', ['remindable_type' => 'App\\Models\\Crm\\Communication', 'remindable_id' => $c->id, 'remind_at' => '2026-12-16 09:00:00', 'channel' => 'bell',
                'admin_id' => $this->admin('shamima'), 'sent_at' => null, 'status' => 'Active', 'entry_id' => $this->admin('shamima')]);
        }));
    }

    /** O06: usance LC with discrepant documents; a quality claim agreed (credit note, debit note) and a late-shipment claim still open. */
    private function o06(): void
    {
        $this->at('2026-12-11', 35, fn () => $this->as('rubel', function () {
            $p = \App\Models\Realization\FactoryPayable::create([
                'factory_id' => 12, 'order_id' => $this->o['O06']->id, 'realization_id' => null, 'amount' => 149760, 'due_on' => '2027-03-15', 'paid_amount' => 0,
                'remarks' => 'Surma Apparels\' price of the 8,000 jackets shipped on 8 Dec. Payable out of the proceeds of the 90-day usance LC (maturity about 8 Mar 2027); its claim share is cut by a debit note.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['fp']['O06'] = $p->id;
        }));

        // Claim 1: quality, tied to the final inspection that failed on 29 Nov and passed on 2 Dec.
        $this->at('2026-12-11', 50, fn () => $this->as('farhana', function () {
            $claim = \App\Models\Claim\BuyerClaim::create([
                'buyer_id' => $this->o['O06']->customer_id, 'order_id' => $this->o['O06']->id, 'shipment_id' => $this->ship['O06'], 'claim_type' => 'quality',
                'claimed_on' => '2026-12-11', 'claimed_amount' => 4320, 'stage' => 'open',
                'description' => 'Rhein QA saw uneven zipper pullers and open pocket seams on jackets of the two lots in the carton photos of the final inspection (INS-2026-0018 failed on 29 Nov, INS-2026-0019 passed on 2 Dec after a 100% re-check). They ask USD 5.40 a jacket for 800 jackets to rework them in Germany.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['claim']['quality'] = $claim->id;
        }));
        $this->at('2026-12-11', 51, fn () => $this->as('jahangir', function () {
            [$l1, $l2] = DB::table('order_details')->where('order_id', $this->o['O06']->id)->whereNull('deleted_at')->orderBy('id')->pluck('id')->all();
            foreach ([[$l1, 19, 500, 2700, 'Zipper pullers uneven or stiff: 500 jackets (NVY lot).'], [$l2, 3, 300, 1620, 'Open pocket seams: 300 jackets (OLV lot).']] as [$line, $defect, $qty, $amount, $note]) {
                \App\Models\Claim\ClaimLine::create(['buyer_claim_id' => $this->id['claim']['quality'], 'order_detail_id' => $line, 'defect_code_id' => $defect, 'qty' => $qty, 'amount' => $amount, 'remarks' => $note]);
            }
        }));

        // Claim 2: late shipment (8 Dec against the 5 Dec last shipment date); the buyer wants 3% and nobody has agreed yet.
        $this->at('2026-12-12', 50, fn () => $this->as('farhana', function () {
            $claim = \App\Models\Claim\BuyerClaim::create([
                'buyer_id' => $this->o['O06']->customer_id, 'order_id' => $this->o['O06']->id, 'shipment_id' => $this->ship['O06'], 'claim_type' => 'late_delivery',
                'claimed_on' => '2026-12-12', 'claimed_amount' => 4680, 'stage' => 'open',
                'description' => 'The jackets sailed on 8 Dec, three days after the LC\'s last shipment date of 5 Dec (the failed final inspection of 29 Nov and the re-check cost the days). Rhein asks a 3% discount on the invoice and its bank holds the documents as discrepant until the buyer waives. We answered that the delay came from a quality hold they would not have accepted shipped.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['claim']['late'] = $claim->id;
            [$l1, $l2] = DB::table('order_details')->where('order_id', $this->o['O06']->id)->whereNull('deleted_at')->orderBy('id')->get(['id', 'qty'])->all();
            \App\Models\Claim\ClaimLine::create(['buyer_claim_id' => $claim->id, 'order_detail_id' => $l1->id, 'defect_code_id' => null, 'qty' => (float) $l1->qty, 'amount' => 2808, 'remarks' => '3% of the NVY lot (4,800 jackets).']);
            \App\Models\Claim\ClaimLine::create(['buyer_claim_id' => $claim->id, 'order_detail_id' => $l2->id, 'defect_code_id' => null, 'qty' => (float) $l2->qty, 'amount' => 1872, 'remarks' => '3% of the OLV lot (3,200 jackets).']);
        }));

        // 14 Dec: the MD agrees the quality claim at USD 3,600; Surma bears 80%. The credit note follows the same day.
        $this->at('2026-12-14', 50, fn () => $this->as('karim', function () {
            \App\Models\Claim\BuyerClaim::find($this->id['claim']['quality'])->update([
                'stage' => 'agreed', 'agreed_amount' => 3600, 'factory_share' => 2880, 'own_share' => 720, 'settle_method' => 'credit_note', 'edit_id' => auth('admin')->id(),
            ]);
        }));
        $this->at('2026-12-14', 51, fn () => $this->as('shamima', function () {
            $n = \App\Models\Claim\CreditDebitNote::create([
                'note_type' => 'credit', 'party_id' => $this->o['O06']->customer_id, 'issued_on' => '2026-12-14', 'buyer_claim_id' => $this->id['claim']['quality'], 'amount' => 3600,
                'reason' => 'Quality claim agreed with Rhein on 14 Dec: USD 3,600 of the USD 4,320 asked. The buyer deducts it from the usance payment at maturity.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['note']['credit'] = $n->id;
        }));
        // 15 Dec: the factory's 80% share (USD 2,880) is taken off its payable by a debit note.
        $this->at('2026-12-15', 50, fn () => $this->as('rubel', function () {
            $n = \App\Models\Claim\CreditDebitNote::create([
                'note_type' => 'debit', 'party_id' => 12, 'issued_on' => '2026-12-15', 'factory_payable_id' => $this->id['fp']['O06'], 'amount' => 2880,
                'reason' => 'Surma Apparels\' 80% share of the agreed Rhein quality claim (zipper pullers, pocket seams): USD 2,880 taken off its payable for RK-B-88213.',
                'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['note']['debit'] = $n->id;
            $r = \App\Models\Claim\FactoryRecovery::create([
                'buyer_claim_id' => $this->id['claim']['quality'], 'factory_id' => 12, 'amount' => 2880, 'method' => 'debit_note', 'recovered_on' => '2026-12-15',
                'remarks' => 'By debit note ' . $n->code . ' on the factory payable of RK-B-88213. Surma agreed on a call with the GM.', 'status' => 'Active', 'entry_id' => auth('admin')->id(),
            ]);
            $this->id['recovery'] = $r->id;
        }));
    }

    /** Post-costing for the three closed orders: what we spent ourselves on testing, inspection and document courier, against the plan. */
    private function postCosting(): void
    {
        // order key => [date, [cost head code => [planned, actual, note]]]
        $defs = [
            'O01' => ['2026-12-02', ['TST-INS' => [600, 645, 'Third-party final inspection USD 280 and six lab tests.'], 'LOG-DOC' => [150, 138, 'DHL courier of the bank documents.']]],
            'O02' => ['2026-12-03', ['TST-INS' => [450, 410, 'Six lab tests; the factory\'s own QC passed the final inspection.'], 'LOG-DOC' => [120, 128, 'DHL courier of the documents to the buyer.']]],
            'O03' => ['2026-12-15', ['TST-INS' => [560, 575, 'Third-party final inspection EUR 260 and six lab tests.'], 'LOG-DOC' => [140, 133, 'DHL courier of the bank documents.']]],
        ];
        foreach ($defs as $key => [$on, $heads]) {
            $this->at($on, 60, fn () => $this->as('rubel', function () use ($key, $heads) {
                $o = $this->o[$key];
                foreach ($heads as $code => [$planned, $actual, $note]) {
                    \App\Models\Finance\PostCosting::create([
                        'order_id' => $o->id, 'cost_head_id' => Demo::id('cost_heads', 'code', $code), 'planned' => $planned, 'actual' => $actual,
                        'currency_id' => $o->currency_id, 'exchange_rate' => (float) $o->exchange_rate,
                        'remarks' => $note . ' Our own cost on this buying-house order; the forwarder\'s bills are in the books already.', 'status' => 'Active', 'entry_id' => auth('admin')->id(),
                    ]);
                }
            }));
        }
    }

    // ------------------------------------------------------------------ checks and the printout

    private function verify(): void
    {
        Carbon::setTestNow(Demo::TODAY . ' 12:00:00');
        $problems = [];

        // 1. Export money against each invoice: realized + short never above the invoice; the closed orders are fully in.
        foreach (['O01', 'O02', 'O03'] as $key) {
            $settled = \App\Support\Income::settledOnCi((int) $this->ci[$key]->id);
            if (abs($settled - (float) $this->ci[$key]->total) > 0.005) {
                $problems[] = "{$key}: invoice {$this->ci[$key]->code} total {$this->ci[$key]->total} but export money settles {$settled}";
            }
        }
        foreach (DB::table('realizations')->whereNull('deleted_at')->get() as $z) {
            $ci = DB::table('commercial_invoices')->where('id', $z->commercial_invoice_id)->first();
            if (\App\Support\Income::settledOnCi((int) $ci->id) > (float) $ci->total + 0.005) {
                $problems[] = "Realization {$z->code} takes {$ci->code} over its total";
            }
            // 2. Our own export money is shared out in full; the factory's (tracking) is not shared at all.
            $shared = \App\Support\Income::distributed((int) $z->id);
            $net = \App\Support\Income::net($z);
            if (\App\Support\Income::ciIsOurs($ci) && abs($shared - $net) > 0.005) {
                $problems[] = "Realization {$z->code}: shared {$shared} of net {$net}";
            }
            if (! \App\Support\Income::ciIsOurs($ci) && $shared > 0) {
                $problems[] = "Realization {$z->code} is the factory's money but is shared out";
            }
            if ((float) $z->base_amount <= 0 || abs((float) $z->base_amount - round((float) $z->realized_amount * (float) $z->exchange_rate, 2)) > 0.011) {
                $problems[] = "Realization {$z->code}: base amount off";
            }
        }
        // 3. Commission invoices have lines that add up; receipts are not over-allocated; nothing is received beyond an invoice.
        foreach (DB::table('commission_invoices')->whereNull('deleted_at')->get() as $inv) {
            $lines = round((float) DB::table('commission_invoice_lines')->where('commission_invoice_id', $inv->id)->sum('amount'), 4);
            if (! DB::table('commission_invoice_lines')->where('commission_invoice_id', $inv->id)->exists() || abs($lines - (float) $inv->amount) > 0.005) {
                $problems[] = "Commission invoice {$inv->code}: lines {$lines} vs amount {$inv->amount}";
            }
            if (\App\Support\Income::invoiceOpen($inv) < -0.005) {
                $problems[] = "Commission invoice {$inv->code} is over-received";
            }
            if (abs((float) $inv->received_amount - \App\Support\Income::receivedOn((int) $inv->id)) > 0.005) {
                $problems[] = "Commission invoice {$inv->code}: received_amount {$inv->received_amount} is not what the receipts and shares say";
            }
        }
        foreach (DB::table('commission_receipts')->whereNull('deleted_at')->get() as $r) {
            if (\App\Support\Income::allocated((int) $r->id) > (float) $r->amount + 0.005) {
                $problems[] = "Receipt {$r->code} is allocated beyond its amount";
            }
        }
        // 4. Claim lines add up to the claim; shares add up to the agreed amount; credit notes and recoveries stay within the claim.
        foreach (DB::table('buyer_claims')->whereNull('deleted_at')->get() as $c) {
            $lines = \App\Support\Income::claimLinesTotal((int) $c->id);
            if (abs($lines - (float) $c->claimed_amount) > 0.005) {
                $problems[] = "Claim {$c->code}: lines {$lines} vs claimed {$c->claimed_amount}";
            }
            if (in_array($c->stage, ['agreed', 'settled'], true)) {
                if (abs((float) $c->factory_share + (float) $c->own_share - (float) $c->agreed_amount) > 0.005) {
                    $problems[] = "Claim {$c->code}: shares do not add up to the agreed amount";
                }
                if (\App\Support\Income::claimCredited((int) $c->id) > (float) $c->agreed_amount + 0.005 || \App\Support\Income::recovered((int) $c->id) > (float) $c->factory_share + 0.005) {
                    $problems[] = "Claim {$c->code}: credit note or recovery above the agreed figures";
                }
            }
        }
        // 5. Factory payables are not over-settled.
        foreach (DB::table('factory_payables')->whereNull('deleted_at')->get() as $p) {
            $s = \App\Support\Income::payableSettled($p);
            if ($s['open'] < -0.005) {
                $problems[] = "Factory payable {$p->code} is over-settled ({$s['open']})";
            }
        }
        // 6. Journals balance, and nothing posts that the app would list as a problem.
        foreach (DB::table('journal_entries as e')->join('journal_lines as l', 'l.journal_entry_id', '=', 'e.id')->selectRaw('e.id, e.entry_no, sum(l.debit) d, sum(l.credit) c')->groupBy('e.id', 'e.entry_no')->get() as $j) {
            if (abs((float) $j->d - (float) $j->c) > 0.005) {
                $problems[] = "Journal {$j->entry_no} does not balance";
            }
        }
        foreach (\App\Support\Posting::problems(500) as $p) {
            if (in_array($p->source, ['erp.fp', 'erp.fp.paid', 'erp.cmi', 'erp.cmr', 'erp.rlz', 'erp.rdist', 'erp.note', 'erp.recovery'], true)) {
                $problems[] = "Not posted: {$p->label} {$p->ref} ({$p->reason})";
            }
        }
        if (DB::table('journal_entries')->where('source_type', 'erp.cmi')->exists()) {
            $problems[] = 'A commission invoice posted income although the policy is income on receipt';
        }
        // 7. No bank or cash ledger runs negative.
        foreach (DB::table('accounts as a')->join('journal_lines as l', 'l.ledger_account_id', '=', 'a.ledger_account_id')->groupBy('a.id', 'a.title')
            ->selectRaw('a.id, a.title, sum(l.debit - l.credit) bal')->get() as $a) {
            if ((float) $a->bal < -0.005) {
                $problems[] = "Account {$a->title} runs negative ({$a->bal})";
            }
        }
        // 8. Nothing dated after today.
        $late = [
            'journal_entries.date' => DB::table('journal_entries')->where('date', '>', Demo::TODAY)->count(),
            'commission_invoices.invoice_on' => DB::table('commission_invoices')->where('invoice_on', '>', Demo::TODAY)->count(),
            'commission_receipts.received_on' => DB::table('commission_receipts')->where('received_on', '>', Demo::TODAY)->count(),
            'bill_submissions.submitted_on' => DB::table('bill_submissions')->where('submitted_on', '>', Demo::TODAY)->count(),
            'realizations.value_on' => DB::table('realizations')->where('value_on', '>', Demo::TODAY)->count(),
            'buyer_claims.claimed_on' => DB::table('buyer_claims')->where('claimed_on', '>', Demo::TODAY)->count(),
            'credit_debit_notes.issued_on' => DB::table('credit_debit_notes')->where('issued_on', '>', Demo::TODAY)->count(),
            'factory_recoveries.recovered_on' => DB::table('factory_recoveries')->where('recovered_on', '>', Demo::TODAY)->count(),
            'factory_payables.paid_on' => DB::table('factory_payables')->where('paid_on', '>', Demo::TODAY)->count(),
            'created_at (my tables)' => collect(['commission_invoices', 'commission_receipts', 'bill_submissions', 'realizations', 'factory_payables', 'buyer_claims', 'credit_debit_notes', 'factory_recoveries', 'post_costings', 'communications', 'journal_entries'])
                ->sum(fn ($t) => DB::table($t)->where('created_at', '>', Demo::TODAY . ' 23:59:59')->count()),
        ];
        foreach ($late as $what => $n) {
            if ($n > 0) {
                $problems[] = "{$n} row(s) dated after today in {$what}";
            }
        }
        // 9. Maker is not the one who agreed the claim; there is an overdue invoice and an open claim and an unallocated receipt.
        $q = DB::table('buyer_claims')->where('id', $this->id['claim']['quality'])->first();
        if ((int) $q->entry_id === (int) $q->edit_id) {
            $problems[] = 'The quality claim was made and agreed by the same admin';
        }
        $overdue = collect(DB::table('commission_invoices')->whereNull('deleted_at')->get())->filter(fn ($i) => \App\Support\Income::invoiceState($i)[0] === 'overdue')->count();
        if ($overdue < 1) {
            $problems[] = 'No overdue commission invoice';
        }
        if (! DB::table('buyer_claims')->where('stage', 'open')->exists()) {
            $problems[] = 'No claim is waiting for a decision';
        }
        if (! collect(DB::table('commission_receipts')->get())->contains(fn ($r) => \App\Support\Income::allocated((int) $r->id) < (float) $r->amount - 0.005)) {
            $problems[] = 'No part-allocated receipt';
        }
        Carbon::setTestNow();
        if ($problems) {
            throw new \RuntimeException("Demo seed checks failed:\n - " . implode("\n - ", $problems));
        }
    }

    private function counts(): array
    {
        $out = [];
        foreach (self::TOUCHED as $t) {
            $out[$t] = DB::table($t)->count();
        }

        return $out;
    }

    private function report(float $started, array $before, bool $dry): void
    {
        Carbon::setTestNow(Demo::TODAY . ' 12:00:00');
        $out = ['IncomeClaimsSeeder ' . ($dry ? '(dry run, rolled back) ' : '') . 'finished in ' . round(microtime(true) - $started, 1) . ' s', 'new rows:'];
        foreach ($this->counts() as $t => $n) {
            $out[] = '  ' . str_pad($t, 34) . str_pad((string) ($n - $before[$t]), 5) . '(total ' . $n . ')';
        }
        $out[] = 'journal entries made by this stage (by source):';
        foreach (DB::table('journal_entries')->where('source_type', 'not like', 'asset.%')->selectRaw('source_type, count(*) n, sum(total) t')->groupBy('source_type')->orderBy('source_type')->get() as $r) {
            $new = (int) $r->n - (int) ($this->entriesBefore[$r->source_type] ?? 0);
            if ($new > 0) {
                $out[] = '   ' . str_pad($r->source_type, 18) . str_pad((string) $new, 4);
            }
        }
        $out[] = 'commission invoices:';
        foreach (DB::table('commission_invoices as i')->join('orders as o', 'o.id', '=', 'i.order_id')->join('currencies as c', 'c.id', '=', 'i.currency_id')->orderBy('i.id')->get(['i.*', 'o.oid', 'c.code as cur']) as $i) {
            $s = \App\Support\Income::invoiceState($i);
            $out[] = '   ' . str_pad($i->code, 14) . str_pad($i->oid, 24) . str_pad($i->cur . ' ' . number_format((float) $i->amount, 2), 16) . 'due ' . $i->due_on . '  received ' . number_format((float) $i->received_amount, 2) . '  ' . $s[1];
        }
        $out[] = 'export money:';
        foreach (DB::table('realizations as z')->join('commercial_invoices as c', 'c.id', '=', 'z.commercial_invoice_id')->orderBy('z.id')->get(['z.*', 'c.code as ci', 'c.total']) as $z) {
            $out[] = '   ' . str_pad($z->code, 14) . str_pad($z->ci, 14) . 'value ' . $z->value_on . '  realized ' . number_format((float) $z->realized_amount, 2) . ' of ' . number_format((float) $z->total, 2)
                . '  charges ' . $z->bank_charges . '  shared ' . number_format(\App\Support\Income::distributed((int) $z->id), 2);
        }
        $out[] = 'claims:';
        foreach (DB::table('buyer_claims')->orderBy('id')->get() as $c) {
            $out[] = '   ' . str_pad($c->code, 14) . str_pad($c->claim_type, 14) . str_pad($c->stage, 8) . 'claimed ' . number_format((float) $c->claimed_amount, 2) . '  agreed ' . number_format((float) $c->agreed_amount, 2)
                . '  factory ' . number_format((float) $c->factory_share, 2) . '  own ' . number_format((float) $c->own_share, 2);
        }
        $out[] = 'checks: all passed (export money vs invoices, shares = net, allocations <= receipts, claim lines = claims, journals balance, no negative bank, nothing after 15 Dec, maker != agreeing admin)';
        Carbon::setTestNow();
        $this->command ? $this->command->getOutput()->writeln(implode("\n", $out)) : print(implode("\n", $out) . "\n");
    }
}
