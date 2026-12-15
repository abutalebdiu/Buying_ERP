<?php

namespace Database\Seeders\Demo;

use App\Models\Costing\CostSheet;
use App\Models\Order\Quotation;
use App\Models\Order\QuotationDetail;
use App\Models\Product\Product;
use App\Models\Sample\Style;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Stage 3: the style library and everything before an order: products, styles with colours, tech packs, BOMs,
 * samples, lab dips, trims approvals, commission agreements, inquiries, cost sheets and approved price offers.
 */
class MerchSeeder extends Seeder
{
    /** @var array<string, int> style no => style id */
    private array $style = [];

    /** @var array<string, int> */
    private array $product = [];

    public function run(): void
    {
        Demo::boot();
        $this->products();
        $this->agreements();
        $this->styles();
        $this->development();
        $this->costHeads();
        $this->inquiriesCostSheetsOffers();
    }

    public static function rate(string $currency, string $date): float
    {
        $id = Demo::id('currencies', 'code', $currency);
        if ((int) DB::table('currencies')->where('id', $id)->value('is_base') === 1) {
            return 1.0;
        }
        $row = DB::table('exchange_rates')->where('currency_id', $id)->where('rate_date', '<=', $date)->orderByDesc('rate_date')->value('rate');

        return (float) ($row ?: DB::table('exchange_rates')->where('currency_id', $id)->orderBy('rate_date')->value('rate'));
    }

    private function products(): void
    {
        $parents = ['Garments' => 'finished', 'Raw Materials' => 'fabric'];
        $parent = [];
        foreach ($parents as $name => $type) {
            $parent[$name] = Demo::put('product_categories', ['name' => $name, 'item_type' => $type, 'code' => strtoupper(substr($name, 0, 3)), 'status' => 'Active']);
        }
        $cats = [];
        foreach (Story::PRODUCTS as [, , $type, $cat]) {
            if (isset($cats[$cat])) {
                continue;
            }
            $p = in_array($type, ['finished'], true) ? 'Garments' : 'Raw Materials';
            $cats[$cat] = Demo::put('product_categories', ['name' => $cat, 'parent_id' => $parent[$p], 'item_type' => $type, 'code' => strtoupper(preg_replace('/[^A-Za-z]/', '', substr($cat, 0, 6))), 'status' => 'Active']);
        }
        $bd = DB::table('countries')->where('name', 'Bangladesh')->value('id');
        foreach (Story::PRODUCTS as $key => [$name, $code, $type, $cat, $uom, $hs, $price]) {
            $this->product[$key] = Product::create([
                'product_category_id' => $cats[$cat], 'country_id' => $bd, 'name' => $name, 'code' => $code, 'sku' => $code, 'item_type' => $type,
                'purchase_price' => $type === 'finished' ? 0 : $price, 'sale_price' => $type === 'finished' ? $price : 0, 'qty' => 0, 'status' => 'Active',
                'uom_id' => Demo::id('uoms', 'code', $uom), 'hs_code_id' => $hs ? Demo::id('hs_codes', 'code', $hs) : null, 'entry_id' => 1,
            ])->id;
        }
    }

    private function agreements(): void
    {
        $bdt = Demo::id('currencies', 'code', 'BDT');
        foreach (Story::AGREEMENTS as $short => [$code, $basis, $rate, $path, $payer]) {
            $buyer = Demo::id('users', 'short_company_name', $short);
            $cur = DB::table('users')->where('id', $buyer)->value('currency_id') ?: $bdt;
            $id = Demo::put('commission_agreements', ['code' => $code, 'buyer_id' => $buyer, 'payer' => $payer, 'money_path' => $path, 'basis' => $basis, 'rate' => $rate,
                'currency_id' => $cur, 'valid_from' => '2026-07-01', 'valid_to' => '2027-06-30', 'status' => 'Active']);
            $rules = match ($short) {
                'RHEIN' => [['all', null, 'percent', 3.5, 3000, 1]],
                'THAMES' => [['all', null, 'percent', 4.5, 3000, 1]],
                'IBERIA' => [['style', 'IM-DJ330', 'percent', 5.0, 0, 5]],
                'LONESTAR' => [['style', 'LS-WJ110', 'percent', 5.0, 0, 5]],
                default => [],
            };
            foreach ($rules as [$scope, $styleNo, $b, $r, $min, $prio]) {
                $this->pendingRules[] = [$id, $scope, $styleNo, $b, $r, $min, $prio];
            }
        }
    }

    /** @var array<int, array> rules waiting for the styles to exist */
    private array $pendingRules = [];

    private function styles(): void
    {
        $hsOf = fn ($key) => Demo::id('hs_codes', 'code', Story::PRODUCTS[$key][5]);
        $pcs = Demo::id('uoms', 'code', 'PCS');
        foreach (Story::STYLES as $no => [$buyerShort, $brand, $pkey, $gender, $comp, $gsm, $set, $season, $colours]) {
            $buyer = Demo::id('users', 'short_company_name', $buyerShort);
            $brandId = DB::table('buyer_brands')->where('buyer_id', $buyer)->where('name', $brand)->value('id');
            $catId = DB::table('products')->where('id', $this->product[$pkey])->value('product_category_id');
            $this->style[$no] = Demo::at('2026-10-15 10:30:00', fn () => Style::create([
                'style_no' => $no, 'buyer_id' => $buyer, 'buyer_brand_id' => $brandId, 'season_id' => Demo::id('seasons', 'code', $season), 'product_category_id' => $catId,
                'product_id' => $this->product[$pkey], 'description' => Story::PRODUCTS[$pkey][0] . ', ' . $brand, 'gender' => $gender, 'composition' => $comp, 'gsm' => $gsm,
                'size_set_id' => DB::table('size_sets')->where('name', $set)->value('id'), 'hs_code_id' => $hsOf($pkey), 'uom_id' => $pcs, 'status' => 'Active', 'entry_id' => 1,
            ])->id);
            foreach ($colours as $c) {
                Demo::put('style_colors', ['style_id' => $this->style[$no], 'color_id' => Demo::id('colors', 'code', $c), 'buyer_color_code' => $this->buyerColourCode($buyerShort, $c)]);
            }
        }
        foreach ($this->pendingRules as [$agreement, $scope, $styleNo, $basis, $rate, $min, $prio]) {
            Demo::put('commission_rules', ['commission_agreement_id' => $agreement, 'scope' => $scope, 'scope_id' => $styleNo ? $this->style[$styleNo] : null, 'basis' => $basis, 'rate' => $rate, 'min_qty' => $min, 'priority' => $prio]);
        }
    }

    private function buyerColourCode(string $buyer, string $colour): string
    {
        return strtoupper(substr($buyer, 0, 2)) . '-' . $colour . '-' . (100 + crc32($buyer . $colour) % 899);
    }

    /** Tech packs, BOMs, samples, lab dips and trims approvals. */
    private function development(): void
    {
        $sup = fn ($s) => Demo::id('users', 'short_company_name', $s);
        // style set => [[product key, consumption per piece, wastage %, placement, supplier short name], ...]
        $sets = [
            'jersey' => [['F-SJ', 0.21, 5, 'Body and sleeves', 'SUNDARBAN'], ['F-RB', 0.02, 4, 'Neck rib', 'SUNDARBAN'], ['T-TH', 0.12, 3, 'Seams', 'KUSHIARA'], ['T-ML', 1, 2, 'Back neck', 'TEESTA'], ['T-CL', 1, 2, 'Side seam', 'TEESTA'],
                ['T-HT', 1, 2, 'Hangtag', 'TEESTA'], ['P-PB', 1, 3, 'Packing', 'RUPSHA'], ['P-CT', 0.012, 2, 'Packing', 'RUPSHA']],
            'pique' => [['F-PQ', 0.27, 5, 'Body and sleeves', 'SUNDARBAN'], ['F-RB', 0.03, 4, 'Collar and cuffs', 'SUNDARBAN'], ['T-BT', 0.02, 3, 'Placket', 'DHANSHIRI'], ['T-TH', 0.14, 3, 'Seams', 'KUSHIARA'],
                ['T-ML', 1, 2, 'Back neck', 'TEESTA'], ['T-CL', 1, 2, 'Side seam', 'TEESTA'], ['T-HT', 1, 2, 'Hangtag', 'TEESTA'], ['P-PB', 1, 3, 'Packing', 'RUPSHA'], ['P-CT', 0.012, 2, 'Packing', 'RUPSHA']],
            'fleece' => [['F-FL', 0.58, 6, 'Body, hood, sleeves', 'SUNDARBAN'], ['F-RB', 0.08, 4, 'Cuffs and hem', 'SUNDARBAN'], ['T-DC', 1, 2, 'Hood', 'DHANSHIRI'], ['T-TH', 0.3, 3, 'Seams', 'KUSHIARA'],
                ['T-ML', 1, 2, 'Back neck', 'TEESTA'], ['T-CL', 1, 2, 'Side seam', 'TEESTA'], ['T-HT', 1, 2, 'Hangtag', 'TEESTA'], ['P-PB', 1, 3, 'Packing', 'RUPSHA'], ['P-CT', 0.02, 2, 'Packing', 'RUPSHA']],
            'woven' => [['F-PL', 1.45, 6, 'Body and sleeves', 'SUNDARBAN'], ['T-IN', 0.25, 5, 'Collar and cuffs', 'MADHUMATI'], ['T-BT', 0.08, 3, 'Placket', 'DHANSHIRI'], ['T-TH', 0.25, 3, 'Seams', 'KUSHIARA'],
                ['T-ML', 1, 2, 'Back neck', 'TEESTA'], ['T-CL', 1, 2, 'Side seam', 'TEESTA'], ['P-PB', 1, 3, 'Packing', 'RUPSHA'], ['P-HG', 1, 2, 'Hanger', 'RUPSHA'], ['P-CT', 0.04, 2, 'Packing', 'RUPSHA']],
            'twill' => [['F-TW', 1.55, 6, 'Body', 'SUNDARBAN'], ['T-ZP', 1, 2, 'Fly', 'DHANSHIRI'], ['T-BT', 0.014, 3, 'Waistband', 'DHANSHIRI'], ['T-IN', 0.3, 5, 'Waistband', 'MADHUMATI'], ['T-TH', 0.3, 3, 'Seams', 'KUSHIARA'],
                ['T-ML', 1, 2, 'Waistband', 'TEESTA'], ['T-CL', 1, 2, 'Side seam', 'TEESTA'], ['P-PB', 1, 3, 'Packing', 'RUPSHA'], ['P-HG', 1, 2, 'Hanger', 'RUPSHA'], ['P-CT', 0.035, 2, 'Packing', 'RUPSHA']],
            'denim' => [['F-DN', 1.62, 6, 'Body', 'SUNDARBAN'], ['T-ZP', 1, 2, 'Fly', 'DHANSHIRI'], ['T-BT', 0.014, 3, 'Waistband and rivets', 'DHANSHIRI'], ['T-TH', 0.4, 3, 'Seams', 'KUSHIARA'],
                ['T-ML', 1, 2, 'Waistband', 'TEESTA'], ['T-CL', 1, 2, 'Side seam', 'TEESTA'], ['T-HT', 1, 2, 'Hangtag', 'TEESTA'], ['P-PB', 1, 3, 'Packing', 'RUPSHA'], ['P-CT', 0.04, 2, 'Packing', 'RUPSHA']],
            'knit' => [['F-YR', 0.43, 5, 'Body and sleeves', 'KUSHIARA'], ['T-ML', 1, 2, 'Back neck', 'TEESTA'], ['T-CL', 1, 2, 'Side seam', 'TEESTA'], ['T-HT', 1, 2, 'Hangtag', 'TEESTA'], ['P-PB', 1, 3, 'Packing', 'RUPSHA'], ['P-TS', 1, 2, 'Packing', 'RUPSHA'], ['P-CT', 0.025, 2, 'Packing', 'RUPSHA']],
            'padded' => [['F-PL', 2.1, 6, 'Shell', 'SUNDARBAN'], ['F-PD', 1.9, 5, 'Padding', 'SUNDARBAN'], ['T-ZP', 2, 2, 'Front and pockets', 'DHANSHIRI'], ['T-DC', 1, 2, 'Hem', 'DHANSHIRI'], ['T-TH', 0.45, 3, 'Seams', 'KUSHIARA'],
                ['T-ML', 1, 2, 'Back neck', 'TEESTA'], ['T-CL', 1, 2, 'Side seam', 'TEESTA'], ['P-PB', 1, 3, 'Packing', 'RUPSHA'], ['P-HG', 1, 2, 'Hanger', 'RUPSHA'], ['P-CT', 0.06, 2, 'Packing', 'RUPSHA']],
        ];
        $needSamples = [];
        foreach (Story::ORDERS as $o) {
            foreach ($o['lines'] as [$sn]) {
                $needSamples[$sn] = $o['status'];
            }
        }

        $n = 0;
        $employees = ['EMP-003', 'EMP-004', 'EMP-005', 'EMP-006'];
        foreach (Story::STYLES as $no => $def) {
            $sid = $this->style[$no];
            Demo::at('2026-10-15 14:00:00', function () use ($sid, $sets, $def, $sup) {
                Demo::put('tech_packs', ['style_id' => $sid, 'version' => 1, 'received_on' => '2026-10-15', 'note' => 'Buyer tech pack v1 received by email', 'status' => 'Active']);
                $bom = Demo::put('boms', ['style_id' => $sid, 'version' => 1, 'is_active' => 1, 'status' => 'Active']);
                foreach ($sets[$def[11]] as [$pk, $cons, $waste, $place, $supplier]) {
                    Demo::put('bom_items', ['bom_id' => $bom, 'product_id' => $this->product[$pk], 'consumption' => $cons, 'uom_id' => DB::table('products')->where('id', $this->product[$pk])->value('uom_id'),
                        'wastage_pct' => $waste, 'placement' => $place, 'supplier_id' => $sup($supplier)]);
                }
            });
            if (! isset($needSamples[$no])) {
                continue;
            }
            // Sample stages the style went through; later orders are further along.
            $merch = Demo::id('employees', 'emp_id', $employees[$n % 4]);
            $factory = Demo::id('users', 'short_company_name', $def[10]);
            $stage = in_array($needSamples[$no], ['Closed', 'Shipped', 'In production'], true) ? 3 : (in_array($needSamples[$no], ['Confirmed', 'Cancelled'], true) ? 2 : 1);
            $buyerId = Demo::id('users', 'short_company_name', $def[0]);
            $types = [['PROTO', 'approved_with_comments', 2], ['FIT', 'approved', 9], ['PP', 'approved', 20]];
            foreach (array_slice($types, 0, $stage) as $k => [$type, $result, $offset]) {
                $sent = Demo::day('2026-10-16', $offset + $n);
                $code = 'SMP-2026-' . str_pad((string) (++$this->sampleNo), 3, '0', STR_PAD_LEFT);
                $sentOn = Demo::upToToday($sent);
                $sampleResult = $sent > '2026-12-12' ? 'pending' : $result;
                $sid2 = Demo::at($sentOn, fn () => Demo::put('samples', ['code' => $code, 'style_id' => $sid, 'sample_type_id' => Demo::id('sample_types', 'code', $type), 'factory_id' => $factory, 'qty' => $type === 'PP' ? 3 : 2,
                    'required_on' => Demo::day($sentOn, -2), 'sent_on' => $sentOn, 'courier' => ['DHL Express', 'FedEx', 'UPS'][($n + $k) % 3], 'awb_no' => '77' . sprintf('%08d', 4180000 + $this->sampleNo * 131),
                    'merchandiser_id' => $merch, 'result' => $sampleResult, 'status' => 'Active']));
                Demo::put('sample_comments', ['sample_id' => $sid2, 'commented_on' => Demo::upToToday(Demo::day($sentOn, 5)), 'comment' => match ($type) {
                    'PROTO' => 'Measurements slightly off at chest and sleeve length. Re-check the grading and resend photos of the label position.',
                    'FIT' => 'Fit is good. Approve with the corrected hem width; wash test result needed before PP.',
                    default => 'PP sample matches the approved fit and colour. Go ahead with bulk after the inline inspection plan is agreed.',
                }, 'result' => $sampleResult, 'party_id' => $buyerId, 'created_at' => Demo::day($sentOn, 5) . ' 11:00:00']);
            }
            // Lab dips for each colour of a style that is on an order.
            foreach (array_slice($def[8], 0, 3) as $k => $col) {
                if ($stage < 2) {
                    break;
                }
                $submitted = Demo::day('2026-10-20', $n * 2 + $k);
                Demo::at($submitted, fn () => Demo::put('lab_dips', ['style_id' => $sid, 'color_id' => Demo::id('colors', 'code', $col), 'factory_id' => $factory, 'submit_no' => ($k === 1 && $n % 3 === 0) ? 2 : 1,
                    'submitted_on' => $submitted, 'result' => ($k === 1 && $n % 3 === 0) ? 'resubmit' : 'approved', 'result_on' => Demo::upToToday(Demo::day($submitted, 6)), 'status' => 'Active']));
            }
            foreach (array_slice([['T-ML', 'approved'], ['T-HT', 'approved'], ['T-ZP', 'approved_with_comments'], ['P-PB', 'pending']], 0, 2 + $stage) as [$pk, $res]) {
                if (! collect($sets[$def[11]])->contains(fn ($r) => $r[0] === $pk)) {
                    continue;
                }
                $submitted = Demo::day('2026-10-24', $n);
                Demo::at($submitted, fn () => Demo::put('trims_approvals', ['style_id' => $sid, 'product_id' => $this->product[$pk], 'submitted_on' => $submitted, 'result' => $res,
                    'result_on' => $res === 'pending' ? null : Demo::upToToday(Demo::day($submitted, 7)), 'status' => 'Active']));
            }
            $n++;
        }
    }

    private int $sampleNo = 0;

    private function costHeads(): void
    {
        foreach ([['FAB-MAIN', 'Main fabric', 'মূল ফেব্রিক', 'fabric', 10], ['FAB-CON', 'Contrast fabric / rib', 'কন্ট্রাস্ট ফেব্রিক', 'fabric', 11], ['TRM-ACC', 'Trims & accessories', 'ট্রিমস ও এক্সেসরিজ', 'trims', 20],
            ['TRM-LBL', 'Labels, tags & stickers', 'লেবেল ও ট্যাগ', 'trims', 21], ['PKG-ALL', 'Packing (polybag, carton, hanger)', 'প্যাকিং', 'other', 30], ['CM-MAKE', 'Cutting & making (CM)', 'কাটিং ও মেকিং', 'cm', 40],
            ['WSH-PRC', 'Washing / garment process', 'ওয়াশিং', 'wash', 50], ['PRT-EMB', 'Print & embroidery', 'প্রিন্ট ও এমব্রয়ডারি', 'print', 51], ['TST-INS', 'Testing & inspection', 'টেস্টিং ও ইন্সপেকশন', 'test', 55],
            ['OVH-PRF', 'Factory overhead & profit', 'ওভারহেড ও মুনাফা', 'other', 70]] as [$code, $name, $bn, $group, $sort]) {
            Demo::put('cost_heads', ['code' => $code, 'name' => $name, 'name_bn' => $bn, 'group' => $group, 'sort' => $sort, 'status' => 'Active']);
        }
    }

    private int $seq = 0;

    private function inquiriesCostSheetsOffers(): void
    {
        $maker = Demo::id('admins', 'username', 'farhana');
        $boss = Demo::id('admins', 'username', 'karim');
        // [inquiry date, cost sheet date, offer date, approved date] for the orders that began as an offer.
        $timeline = [
            'O07' => ['2026-10-15', '2026-10-16', '2026-10-18', '2026-10-19'], 'O08' => ['2026-10-15', '2026-10-16', '2026-10-19', '2026-10-20'],
            'O09' => ['2026-10-16', '2026-10-18', '2026-10-22', '2026-10-23'], 'O10' => ['2026-10-20', '2026-10-22', '2026-10-27', '2026-10-28'],
            'O11' => ['2026-10-24', '2026-10-26', '2026-10-30', '2026-10-31'], 'O13' => ['2026-11-03', '2026-11-05', '2026-11-10', '2026-11-11'],
            'O15' => ['2026-11-10', '2026-11-12', '2026-11-17', '2026-11-18'], 'O16' => ['2026-11-12', '2026-11-14', '2026-11-19', '2026-11-20'],
            'O17' => ['2026-11-24', '2026-11-26', '2026-12-01', '2026-12-02'], 'O18' => ['2026-11-28', '2026-12-01', '2026-12-04', '2026-12-05'],
        ];
        $jobs = [];
        foreach (Story::ORDERS as $key => $o) {
            if (isset($timeline[$key])) {
                [$style, , $qty] = $o['lines'][0];
                $jobs[] = ['key' => $key, 'buyer' => $o['buyer'], 'style' => $style, 'qty' => $qty, 'cur' => $o['cur'], 'model' => $o['model'], 'dates' => $timeline[$key], 'merch' => $o['merch'],
                    'term' => $o['term'], 'season' => $o['season'], 'outcome' => 'Won', 'note' => null, 'approved' => true];
            }
        }
        foreach (Story::OTHER_OFFERS as $i => [$buyer, $style, $qty, $cur, $outcome, $note]) {
            $d = [['2026-11-26', '2026-11-28', '2026-12-02', '2026-12-03'], ['2026-10-28', '2026-10-30', '2026-11-05', '2026-11-06'], ['2026-12-05', '2026-12-08', '2026-12-12', null]][$i];
            $jobs[] = ['key' => null, 'buyer' => $buyer, 'style' => $style, 'qty' => $qty, 'cur' => $cur, 'model' => 'agency', 'dates' => $d, 'merch' => ['EMP-005', 'EMP-005', 'EMP-003'][$i],
                'term' => 'LC-SIGHT', 'season' => Story::STYLES[$style][7], 'outcome' => $outcome, 'note' => $note, 'approved' => $outcome !== 'Pending'];
        }

        foreach ($jobs as $job) {
            $buyer = Demo::id('users', 'short_company_name', $job['buyer']);
            $styleId = $this->style[$job['style']];
            $merch = Demo::id('employees', 'emp_id', $job['merch']);
            $cur = Demo::id('currencies', 'code', $job['cur']);
            [$dInq, $dCs, $dOffer, $dApproved] = $job['dates'];
            $rate = self::rate($job['cur'], $dOffer);
            $bp = Story::buyerPrice($job['style']);
            $fp = Story::factoryPrice($job['buyer'], $job['style'], $job['model']);
            [, $cbasis, $crate] = Story::AGREEMENTS[$job['buyer']];
            $n = ++$this->seq;

            $inq = Demo::at($dInq, function () use ($n, $buyer, $dInq, $job, $merch, $styleId) {
                $id = Demo::put('inquiries', ['code' => 'INQ-2026-' . str_pad((string) $n, 3, '0', STR_PAD_LEFT), 'buyer_id' => $buyer, 'received_on' => $dInq, 'due_on' => Demo::day($dInq, 4),
                    'season_id' => Demo::id('seasons', 'code', $job['season']), 'merchandiser_id' => $merch, 'notes' => 'Buyer asked for a quote with target price and delivery in ' . ['January', 'February'][$n % 2] . '.', 'status' => 'Active']);
                Demo::put('inquiry_items', ['inquiry_id' => $id, 'style_id' => $styleId, 'qty' => $job['qty'], 'uom_id' => Demo::id('uoms', 'code', 'PCS'), 'target_price' => round(Story::buyerPrice($job['style']) * 0.97, 4)]);

                return $id;
            });

            $sheet = Demo::at($dCs, function () use ($n, $styleId, $buyer, $job, $cur, $rate, $bp, $fp, $cbasis, $crate) {
                $sheet = CostSheet::create(['code' => 'CS-2026-' . str_pad((string) $n, 3, '0', STR_PAD_LEFT), 'style_id' => $styleId, 'buyer_id' => $buyer,
                    'business_model' => $job['model'] === 'direct' ? 'direct_export' : 'commission', 'currency_id' => $cur, 'exchange_rate' => $rate, 'qty' => $job['qty'], 'factory_price' => $fp,
                    'commission_basis' => $job['model'] === 'direct' ? null : $cbasis, 'commission_rate' => $job['model'] === 'direct' ? 0 : $crate, 'target_price' => round($bp * 0.97, 4), 'final_price' => $bp,
                    'base_amount' => round($bp * $job['qty'] * $rate, 2), 'revision' => 0, 'status' => 'Active', 'entry_id' => 3]);
                // The build-up of the factory price, line by line, then the lines add up to it.
                $parts = [['FAB-MAIN', 0.50, 'F-SJ'], ['FAB-CON', 0.04, 'F-RB'], ['TRM-ACC', 0.08, 'T-TH'], ['TRM-LBL', 0.03, 'T-ML'], ['PKG-ALL', 0.045, 'P-PB'], ['CM-MAKE', 0.215, null],
                    ['WSH-PRC', 0.04, null], ['PRT-EMB', 0.02, null], ['TST-INS', 0.015, null]];
                $sum = 0;
                foreach ($parts as [$head, $share, $pk]) {
                    $amount = round($fp * $share, 4);
                    $sum += $amount;
                    $unit = $pk ? Story::PRODUCTS[$pk][6] : null;
                    Demo::put('cost_sheet_items', ['cost_sheet_id' => $sheet->id, 'cost_head_id' => Demo::id('cost_heads', 'code', $head), 'product_id' => $pk ? $this->product[$pk] : null,
                        'consumption' => $unit ? round($amount / $unit, 3) : 1, 'unit_price' => $unit ?: $amount, 'amount' => $amount]);
                }
                Demo::put('cost_sheet_items', ['cost_sheet_id' => $sheet->id, 'cost_head_id' => Demo::id('cost_heads', 'code', 'OVH-PRF'), 'product_id' => null, 'consumption' => 1,
                    'unit_price' => round($fp - $sum, 4), 'amount' => round($fp - $sum, 4)]);

                return $sheet;
            });
            if ($n % 3 === 0) {
                Demo::at(Demo::day($dCs, 1), function () use ($sheet, $fp) {
                    Demo::put('cost_sheet_revisions', ['cost_sheet_id' => $sheet->id, 'revision' => 1, 'snapshot' => json_encode(['factory_price' => round($fp * 1.02, 4), 'note' => 'Factory first quoted 2% higher']),
                        'reason' => 'Factory price negotiated down after fabric booking']);
                    $sheet->forceFill(['revision' => 1])->saveQuietly();
                });
            }

            $offer = Demo::at($dOffer, function () use ($buyer, $dOffer, $job, $inq, $sheet, $cur, $rate, $bp, $fp, $styleId, $maker, $dApproved, $boss, $merch, $cbasis, $crate) {
                $total = round($bp * $job['qty'], 2);
                $approved = $job['approved'];
                $offer = Quotation::create([
                    'date' => $dOffer, 'customer_id' => $buyer, 'sub_total' => $total, 'totalamount' => $total, 'discount_type' => 'Fixed', 'discount' => 0, 'discount_amount' => 0, 'vat_type' => 'Fixed', 'vat' => 0, 'vat_amount' => 0,
                    'ait_type' => 'Fixed', 'ait' => 0, 'ait_amount' => 0, 'previous_due' => 0, 'total_due' => $total, 'status' => 'Active', 'approval_status' => $approved ? 'Approved' : 'Pending',
                    'approved_id' => $approved ? $boss : null, 'approved_at' => $approved ? $dApproved . ' 16:20:00' : null, 'entry_id' => $maker, 'employee_id' => $merch,
                    'business_model' => $job['model'], 'inquiry_id' => $inq, 'cost_sheet_id' => $sheet->id, 'currency_id' => $cur, 'exchange_rate' => $rate, 'base_total' => round($total * $rate, 2),
                    'incoterm_id' => Demo::id('incoterms', 'code', 'FOB'), 'payment_term_id' => Demo::id('payment_terms', 'code', $job['term']), 'valid_until' => Demo::day($dOffer, 30), 'revision' => 0,
                    'outcome' => $job['outcome'] === 'Lost' ? 'Lost' : null, 'outcome_note' => $job['note'], 'branch_id' => Demo::id('branches', 'code', 'HO'),
                    'note' => 'FOB Chattogram. Prices valid for 30 days. Delivery 45-60 days after PO and approvals.',
                ]);
                $offer->qid = 'OFR-2026-' . str_pad((string) $offer->id, 4, '0', STR_PAD_LEFT);
                $offer->save();
                QuotationDetail::create(['quotation_id' => $offer->id, 'product_id' => DB::table('styles')->where('id', $styleId)->value('product_id'), 'qty' => $job['qty'], 'purchase_price' => 0, 'price' => $bp,
                    'amount' => $total, 'entry_id' => $maker, 'status' => 'Active', 'style_id' => $styleId, 'uom_id' => Demo::id('uoms', 'code', 'PCS'), 'factory_price' => $fp,
                    'commission_basis' => $job['model'] === 'direct' ? null : $cbasis, 'commission_rate' => $job['model'] === 'direct' ? 0 : $crate]);

                return $offer;
            });
        }
    }
}
