<?php

namespace Database\Seeders\Demo;

use App\Models\Admin;
use App\Models\HR\Employee;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Stage 1: the lists every other screen picks from: branches, cost centres, currencies and rates, ports,
 * seasons, incoterms, units, payment terms, HS codes, sizes, colours, sample types, T&A templates, delay reasons,
 * departments, staff and their sign-ins.
 */
class MasterSeeder extends Seeder
{
    public function run(): void
    {
        Demo::boot();
        $this->branches();
        $this->currencies();
        $this->countriesPortsEtc();
        $this->sizesColoursSamples();
        $this->people();
        $this->taTemplates();
    }

    private function branches(): void
    {
        $ho = Demo::put('branches', ['code' => 'HO', 'name' => 'Head Office, Gulshan, Dhaka', 'name_bn' => 'প্রধান কার্যালয়, গুলশান, ঢাকা',
            'address' => 'House 14, Road 90, Gulshan-2, Dhaka 1212', 'phone' => '+880 2 5881 4400', 'is_head_office' => 1, 'status' => 'Active']);
        $ctg = Demo::put('branches', ['code' => 'CTG', 'name' => 'Chattogram Liaison Office', 'name_bn' => 'চট্টগ্রাম লিয়াজোঁ অফিস',
            'address' => '3rd Floor, Agrabad Commercial Area, Chattogram 4100', 'phone' => '+880 31 710 2255', 'is_head_office' => 0, 'status' => 'Active']);

        foreach ([
            ['CC-MER', 'Merchandising', 'মার্চেন্ডাইজিং', $ho], ['CC-SRC', 'Sourcing & QC', 'সোর্সিং ও কিউসি', $ho],
            ['CC-COM', 'Commercial & Shipping', 'কমার্শিয়াল ও শিপিং', $ho], ['CC-ACC', 'Accounts & Finance', 'হিসাব ও অর্থ', $ho],
            ['CC-ADM', 'HR & Administration', 'এইচআর ও প্রশাসন', $ho], ['CC-CTG', 'Chattogram Liaison', 'চট্টগ্রাম লিয়াজোঁ', $ctg],
        ] as [$code, $name, $bn, $branch]) {
            Demo::put('cost_centers', ['code' => $code, 'name' => $name, 'name_bn' => $bn, 'branch_id' => $branch, 'status' => 'Active']);
        }
    }

    private function currencies(): void
    {
        $ids = [];
        foreach ([['BDT', 'Bangladeshi Taka', '৳', 2, 1, 1], ['USD', 'US Dollar', '$', 2, 0, 2], ['EUR', 'Euro', '€', 2, 0, 3], ['GBP', 'Pound Sterling', '£', 2, 0, 4]] as [$code, $name, $sym, $dec, $base, $sort]) {
            $ids[$code] = Demo::put('currencies', ['code' => $code, 'name' => $name, 'symbol' => $sym, 'decimals' => $dec, 'is_base' => $base, 'sort' => $sort, 'status' => 'Active']);
        }
        DB::table('general_settings')->update([
            'base_currency_id' => $ids['BDT'], 'site_name' => 'Buying House ERP', 'cur_text' => 'BDT', 'cur_sym' => '৳',
            'address' => 'House 14, Road 90, Gulshan-2, Dhaka 1212', 'phone' => '+880 2 5881 4400', 'rex_no' => 'RE-DHK-2026-0417',
        ]);

        // Daily bank rates, Sunday to Thursday (the banking week), 1 Oct to 15 Dec; a gentle drift with day-to-day noise.
        $base = ['USD' => 122.40, 'EUR' => 134.10, 'GBP' => 158.20];
        $drift = ['USD' => 0.011, 'EUR' => 0.006, 'GBP' => 0.015];
        $n = 0;
        for ($d = Carbon::parse('2026-10-01'); $d->lte(Carbon::parse(Demo::TODAY)); $d->addDay()) {
            if (in_array($d->dayOfWeek, [5, 6], true)) {
                continue;
            }
            $n++;
            foreach ($base as $code => $start) {
                $mid = round($start + $drift[$code] * $n * 1.0 + Demo::between(-0.18, 0.18), 4);
                Demo::put('exchange_rates', ['currency_id' => $ids[$code], 'rate_date' => $d->toDateString(), 'rate' => $mid,
                    'buy_rate' => round($mid - 0.35, 4), 'sell_rate' => round($mid + 0.35, 4), 'source' => 'Bank rate', 'status' => 'Active']);
            }
        }
    }

    private function countriesPortsEtc(): void
    {
        foreach (['Germany', 'Sweden', 'Netherlands', 'United Kingdom', 'United States', 'France', 'Denmark', 'Poland'] as $c) {
            if (! DB::table('countries')->where('name', $c)->exists()) {
                Demo::put('countries', ['name' => $c, 'status' => 'Active']);
            }
        }
        $country = fn (string $n) => DB::table('countries')->whereRaw('lower(name) = ?', [strtolower($n)])->value('id');

        foreach ([
            ['BDCGP', 'Chattogram Sea Port', 'Bangladesh', 'sea'], ['BDDAC', 'Dhaka (Kamalapur ICD)', 'Bangladesh', 'icd'],
            ['BDHSA', 'Hazrat Shahjalal Intl Airport, Dhaka', 'Bangladesh', 'air'], ['BDMGL', 'Mongla Port', 'Bangladesh', 'sea'],
            ['DEHAM', 'Hamburg', 'Germany', 'sea'], ['NLRTM', 'Rotterdam', 'Netherlands', 'sea'], ['SEGOT', 'Gothenburg', 'Sweden', 'sea'],
            ['ESBCN', 'Barcelona', 'Spain', 'sea'], ['ESVLC', 'Valencia', 'Spain', 'sea'], ['ITGOA', 'Genoa', 'Italy', 'sea'],
            ['GBFXT', 'Felixstowe', 'United Kingdom', 'sea'], ['TRAMB', 'Ambarli, Istanbul', 'Turkey', 'sea'],
            ['USNYC', 'New York / New Jersey', 'United States', 'sea'], ['USSAV', 'Savannah', 'United States', 'sea'],
            ['DEFRA', 'Frankfurt Airport', 'Germany', 'air'], ['PLGDN', 'Gdansk', 'Poland', 'sea'],
        ] as [$code, $name, $c, $type]) {
            Demo::put('ports', ['code' => $code, 'name' => $name, 'country_id' => $country($c), 'type' => $type, 'status' => 'Active']);
        }

        foreach ([['AW25', 'Autumn / Winter 2025', 2025, '2025-07-01', '2025-12-31'], ['SS26', 'Spring / Summer 2026', 2026, '2026-01-01', '2026-06-30'],
            ['AW26', 'Autumn / Winter 2026', 2026, '2026-07-01', '2026-12-31'], ['SS27', 'Spring / Summer 2027', 2027, '2027-01-01', '2027-06-30'],
            ['AW27', 'Autumn / Winter 2027', 2027, '2027-07-01', '2027-12-31']] as [$code, $name, $year, $from, $to]) {
            Demo::put('seasons', ['code' => $code, 'name' => $name, 'year' => $year, 'starts_on' => $from, 'ends_on' => $to, 'status' => 'Active']);
        }

        foreach ([['FOB', 'Free On Board'], ['CIF', 'Cost, Insurance and Freight'], ['CFR', 'Cost and Freight'], ['FCA', 'Free Carrier'],
            ['EXW', 'Ex Works'], ['DAP', 'Delivered At Place']] as [$code, $name]) {
            Demo::put('incoterms', ['code' => $code, 'name' => $name, 'version' => 'Incoterms 2020', 'status' => 'Active']);
        }

        $pcs = Demo::put('uoms', ['code' => 'PCS', 'name' => 'Piece', 'factor' => 1, 'status' => 'Active']);
        Demo::put('uoms', ['code' => 'DZN', 'name' => 'Dozen', 'base_uom_id' => $pcs, 'factor' => 12, 'status' => 'Active']);
        Demo::put('uoms', ['code' => 'SET', 'name' => 'Set', 'base_uom_id' => $pcs, 'factor' => 1, 'status' => 'Active']);
        Demo::put('uoms', ['code' => 'PRS', 'name' => 'Pair', 'base_uom_id' => $pcs, 'factor' => 1, 'status' => 'Active']);
        foreach ([['MTR', 'Metre'], ['YDS', 'Yard'], ['KGS', 'Kilogram'], ['CTN', 'Carton'], ['CONE', 'Cone'], ['ROLL', 'Roll'], ['GRS', 'Gross']] as [$code, $name]) {
            Demo::put('uoms', ['code' => $code, 'name' => $name, 'factor' => 1, 'status' => 'Active']);
        }

        foreach ([['LC-SIGHT', 'Irrevocable LC at sight', 'lc', 0, 0], ['LC-60', 'LC, usance 60 days from B/L', 'lc', 60, 0],
            ['LC-90', 'LC, usance 90 days from B/L', 'lc', 90, 0], ['TT-30', 'TT 30 days after B/L date', 'tt', 30, 0],
            ['TT-ADV30', 'TT, 30% advance, balance against documents', 'tt', 0, 30], ['DP', 'Documents against payment', 'dp', 0, 0],
            ['OA-45', 'Open account, 45 days', 'oa', 45, 0]] as [$code, $name, $type, $days, $adv]) {
            Demo::put('payment_terms', ['code' => $code, 'name' => $name, 'type' => $type, 'days' => $days, 'advance_pct' => $adv, 'status' => 'Active']);
        }

        $pcsId = $pcs;
        foreach ([['6109.10.00', 'T-shirts, singlets and other vests, knitted, of cotton'], ['6105.10.00', "Men's or boys' shirts, knitted, of cotton"],
            ['6110.20.00', 'Jerseys, pullovers, cardigans, knitted, of cotton'], ['6110.30.00', 'Jerseys, pullovers, knitted, of man-made fibres'],
            ['6203.42.00', "Men's or boys' trousers and shorts, of cotton"], ['6204.62.00', "Women's or girls' trousers and shorts, of cotton"],
            ['6205.20.00', "Men's or boys' shirts, of cotton"], ['6206.30.00', "Women's or girls' blouses and shirts, of cotton"],
            ['6201.93.00', "Men's anoraks and similar articles, of man-made fibres"], ['6104.42.00', "Women's or girls' dresses, knitted, of cotton"],
            ['6111.20.00', "Babies' garments and accessories, knitted, of cotton"], ['6110.90.00', 'Hooded sweatshirts and pullovers, knitted, of other fibres']] as [$code, $desc]) {
            Demo::put('hs_codes', ['code' => $code, 'description' => $desc, 'uom_id' => $pcsId, 'status' => 'Active']);
        }
    }

    private function sizesColoursSamples(): void
    {
        $sizes = [];
        $sort = 0;
        foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '28', '30', '32', '34', '36', '38', '2Y', '4Y', '6Y', '8Y', '10Y', '12Y', 'ONE'] as $s) {
            $sizes[$s] = Demo::put('sizes', ['code' => $s, 'name' => $s === 'ONE' ? 'One size' : $s, 'sort' => ++$sort, 'status' => 'Active']);
        }
        foreach ([['Adult tops XS-XXL', ['XS', 'S', 'M', 'L', 'XL', 'XXL']], ['Men tops S-3XL', ['S', 'M', 'L', 'XL', 'XXL', '3XL']],
            ['Waist 28-38', ['28', '30', '32', '34', '36', '38']], ['Kids 2-12 years', ['2Y', '4Y', '6Y', '8Y', '10Y', '12Y']],
            ['Women S-XL', ['S', 'M', 'L', 'XL']]] as [$name, $list]) {
            $set = Demo::put('size_sets', ['name' => $name, 'status' => 'Active']);
            foreach ($list as $i => $s) {
                Demo::put('size_set_items', ['size_set_id' => $set, 'size_id' => $sizes[$s], 'sort' => $i + 1]);
            }
        }

        foreach ([['BLK', 'Black', '19-0303 TCX'], ['WHT', 'White', '11-0601 TCX'], ['NVY', 'Navy Blazer', '19-3924 TCX'], ['HGR', 'Heather Grey', '17-4402 TCX'],
            ['CHA', 'Charcoal', '19-3905 TCX'], ['RBL', 'Royal Blue', '19-3952 TCX'], ['OLV', 'Olive Night', '19-0415 TCX'], ['KHK', 'Khaki', '16-1220 TCX'],
            ['BRG', 'Burgundy', '19-1934 TCX'], ['RED', 'Chilli Red', '19-1664 TCX'], ['SKY', 'Sky Blue', '14-4122 TCX'], ['MUS', 'Mustard', '15-1046 TCX'],
            ['BGN', 'Bottle Green', '19-5420 TCX'], ['IND', 'Indigo Wash', '19-4026 TCX'], ['ECR', 'Ecru', '11-0507 TCX'], ['PNK', 'Dusty Pink', '14-1311 TCX']] as [$code, $name, $pan]) {
            Demo::put('colors', ['code' => $code, 'name' => $name, 'pantone' => $pan, 'status' => 'Active']);
        }

        foreach ([['PROTO', 'Proto sample'], ['FIT', 'Fit sample'], ['SIZESET', 'Size set sample'], ['PP', 'Pre-production sample'], ['TOP', 'Top of production'],
            ['SMS', 'Salesman sample'], ['PHOTO', 'Photo sample'], ['CTR', 'Counter sample']] as $i => [$code, $name]) {
            Demo::put('sample_types', ['code' => $code, 'name' => $name, 'sort' => $i + 1, 'status' => 'Active']);
        }
    }

    private function people(): void
    {
        $ho = Demo::id('branches', 'code', 'HO');
        $cc = fn (string $c) => Demo::id('cost_centers', 'code', $c);

        $depts = [];
        foreach ([['MGT', 'Management', 'ব্যবস্থাপনা', 'CC-ADM'], ['MER', 'Merchandising', 'মার্চেন্ডাইজিং', 'CC-MER'], ['SRC', 'Sourcing & Procurement', 'সোর্সিং ও ক্রয়', 'CC-SRC'],
            ['QA', 'Quality Assurance', 'মান নিয়ন্ত্রণ', 'CC-SRC'], ['COM', 'Commercial & Shipping', 'কমার্শিয়াল ও শিপিং', 'CC-COM'],
            ['ACC', 'Accounts & Finance', 'হিসাব ও অর্থ', 'CC-ACC'], ['HRA', 'HR & Administration', 'এইচআর ও প্রশাসন', 'CC-ADM']] as $i => [$k, $name, $bn, $ccode]) {
            $depts[$k] = Demo::put('departments', ['name' => $name, 'name_bn' => $bn, 'title' => $name, 'title_bn' => $bn, 'position' => $i + 2,
                'status' => 'Active', 'cost_center_id' => $cc($ccode)]);
        }

        $desig = [];
        foreach ([['Managing Director', 'MGT', 'G1'], ['General Manager', 'MER', 'G2'], ['Senior Merchandiser', 'MER', 'G4'], ['Merchandiser', 'MER', 'G5'],
            ['Assistant Merchandiser', 'MER', 'G6'], ['Sourcing Manager', 'SRC', 'G3'], ['QC Manager', 'QA', 'G3'], ['QC Inspector', 'QA', 'G6'],
            ['Commercial Manager', 'COM', 'G3'], ['Shipping Executive', 'COM', 'G6'], ['Accounts Manager', 'ACC', 'G3'], ['Accountant', 'ACC', 'G5'],
            ['HR & Admin Executive', 'HRA', 'G5'], ['Office Assistant', 'HRA', 'G8']] as [$name, $d, $grade]) {
            $desig[$name] = Demo::put('designations', ['name' => $name, 'grade' => $grade, 'department_id' => $depts[$d], 'status' => 'Active']);
        }

        // [emp_id, name, designation, dept, salary, joined, mobile, city, cost centre]
        $staff = [
            ['EMP-001', 'Md. Abdul Karim', 'Managing Director', 'MGT', 250000, '2014-03-01', '01711-000101', 'Dhaka', 'CC-ADM'],
            ['EMP-002', 'Farhana Rahman', 'General Manager', 'MER', 150000, '2016-07-10', '01711-000102', 'Dhaka', 'CC-MER'],
            ['EMP-003', 'Tanvir Ahmed', 'Senior Merchandiser', 'MER', 85000, '2018-02-01', '01711-000103', 'Dhaka', 'CC-MER'],
            ['EMP-004', 'Shirin Akter', 'Merchandiser', 'MER', 60000, '2020-09-15', '01711-000104', 'Dhaka', 'CC-MER'],
            ['EMP-005', 'Imran Hossain', 'Merchandiser', 'MER', 58000, '2021-01-05', '01711-000105', 'Dhaka', 'CC-MER'],
            ['EMP-006', 'Rakib Hasan', 'Assistant Merchandiser', 'MER', 38000, '2024-04-20', '01711-000106', 'Dhaka', 'CC-MER'],
            ['EMP-007', 'Sabbir Chowdhury', 'Sourcing Manager', 'SRC', 95000, '2017-05-01', '01711-000107', 'Dhaka', 'CC-SRC'],
            ['EMP-008', 'Jahangir Alam', 'QC Manager', 'QA', 90000, '2017-11-12', '01711-000108', 'Chattogram', 'CC-CTG'],
            ['EMP-009', 'Mizanur Rahman', 'QC Inspector', 'QA', 45000, '2022-03-01', '01711-000109', 'Gazipur', 'CC-SRC'],
            ['EMP-010', 'Shamima Nasrin', 'Commercial Manager', 'COM', 100000, '2015-08-01', '01711-000110', 'Dhaka', 'CC-COM'],
            ['EMP-011', 'Arif Mahmud', 'Shipping Executive', 'COM', 48000, '2022-06-15', '01711-000111', 'Chattogram', 'CC-CTG'],
            ['EMP-012', 'Rubel Mia', 'Accounts Manager', 'ACC', 95000, '2016-01-10', '01711-000112', 'Dhaka', 'CC-ACC'],
            ['EMP-013', 'Sumaiya Islam', 'Accountant', 'ACC', 52000, '2023-02-01', '01711-000113', 'Dhaka', 'CC-ACC'],
            ['EMP-014', 'Nusrat Jahan', 'HR & Admin Executive', 'HRA', 50000, '2021-10-01', '01711-000114', 'Dhaka', 'CC-ADM'],
            ['EMP-015', 'Kamal Uddin', 'Office Assistant', 'HRA', 22000, '2019-12-01', '01711-000115', 'Dhaka', 'CC-ADM'],
        ];
        $emp = [];
        foreach ($staff as $i => [$eid, $name, $title, $d, $salary, $joined, $mobile, $city, $ccode]) {
            $slug = strtolower(str_replace(['.', ' '], ['', '.'], preg_replace('/^Md\. /', '', $name)));
            $emp[$eid] = Employee::create([
                'department_id' => $depts[$d], 'name' => $name, 'emp_id' => $eid, 'designation' => $title, 'designation_id' => $desig[$title],
                'mobile' => $mobile, 'email' => $slug . '@buyinghouse.test', 'password' => Demo::PASSWORD,
                'father' => 'Md. ' . ['Abdur Rahim', 'Nurul Islam', 'Shafiqul Alam', 'Habibur Rahman', 'Mokbul Hossain'][$i % 5], 'mother' => 'Mst. ' . ['Rokeya', 'Salma', 'Jahanara', 'Rahima', 'Amena'][$i % 5] . ' Begum',
                'nid' => (string) (1990000000000 + $i * 7919), 'dob' => Carbon::parse($joined)->subYears(27 + $i % 9)->toDateString(), 'address' => 'Dhaka, Bangladesh', 'city' => $city,
                'education' => $d === 'MGT' ? 'MBA' : 'B.Sc / BBA', 'joindate' => $joined, 'emergency_contact' => '01811-0002' . sprintf('%02d', $i), 'emergency_contact_name' => 'Family member',
                'salary_allow' => 'Yes', 'salary_amount' => $salary, 'bonus_eligibility' => 'Yes', 'pf_allow' => $joined < '2023-01-01' ? 'Yes' : 'No',
                'pf_amount' => $joined < '2023-01-01' ? round($salary * 0.6 * 0.08, 2) : 0, 'opening_pf_amount' => 0, 'loan_amount' => 0, 'loan_paid' => 0, 'loan_due' => 0, 'loan_installment' => 0,
                'type' => 'Official', 'position' => $i + 1, 'status' => 'Active', 'branch_id' => $ho, 'cost_center_id' => $cc($ccode), 'entry_id' => 1,
            ])->id;
        }
        DB::table('departments')->where('id', $depts['MGT'])->update(['head_employee_id' => $emp['EMP-001']]);
        DB::table('departments')->where('id', $depts['MER'])->update(['head_employee_id' => $emp['EMP-002']]);
        DB::table('departments')->where('id', $depts['SRC'])->update(['head_employee_id' => $emp['EMP-007']]);
        DB::table('departments')->where('id', $depts['QA'])->update(['head_employee_id' => $emp['EMP-008']]);
        DB::table('departments')->where('id', $depts['COM'])->update(['head_employee_id' => $emp['EMP-010']]);
        DB::table('departments')->where('id', $depts['ACC'])->update(['head_employee_id' => $emp['EMP-012']]);
        DB::table('departments')->where('id', $depts['HRA'])->update(['head_employee_id' => $emp['EMP-014']]);

        // Sign-ins for the people who approve things (a second person has to approve what the first one made).
        foreach ([['EMP-001', 'karim'], ['EMP-002', 'farhana'], ['EMP-007', 'sabbir'], ['EMP-008', 'jahangir'], ['EMP-010', 'shamima'], ['EMP-012', 'rubel']] as [$eid, $user]) {
            $e = Employee::find($emp[$eid]);
            $admin = Admin::create(['role_id' => $eid === 'EMP-001' ? 1 : 3, 'name' => $e->name, 'email' => $user . '@buyinghouse.test', 'username' => $user,
                'mobile' => $e->mobile, 'password' => Hash::make(Demo::PASSWORD), 'status' => 1, 'employee_id' => $e->id, 'default_branch_id' => $ho, 'locale' => 'en']);
            $e->forceFill(['admin_id' => $admin->id])->save();
        }
        DB::table('admins')->where('id', 1)->update(['name' => 'System Admin', 'employee_id' => $emp['EMP-001'], 'default_branch_id' => $ho]);
    }

    private function taTemplates(): void
    {
        foreach ([['PO-SAMPLE', 'Commission order, with sampling', 'agency', 75], ['REPEAT', 'Repeat order, no sampling', 'agency', 55],
            ['DIRECT', 'Direct export order', 'direct', 70]] as [$key, $name, $model, $lead]) {
            $tpl = Demo::put('ta_templates', ['name' => $name, 'business_model' => $model, 'lead_days' => $lead, 'status' => 'Active']);
            $tasks = $key === 'REPEAT'
                ? [['PO review & confirmation', 'order_date', 2], ['Fabric booking', 'confirmed_on', 3], ['Lab dip / colour approval', 'confirmed_on', 8], ['Trims booking', 'confirmed_on', 6],
                    ['Fabric in-house', 'confirmed_on', 22], ['Cutting start', 'confirmed_on', 28], ['Inline inspection', 'ex_factory', -15], ['Final inspection', 'ex_factory', -3], ['Ex-factory', 'ex_factory', 0]]
                : [['PO review & confirmation', 'order_date', 2], ['Fabric booking', 'confirmed_on', 4], ['Lab dip / colour approval', 'confirmed_on', 10], ['Fit / size set sample approval', 'confirmed_on', 14],
                    ['Trims & accessories booking', 'confirmed_on', 8], ['Fabric in-house', 'confirmed_on', 30], ['PP sample approval', 'confirmed_on', 36], ['Cutting start', 'confirmed_on', 40],
                    ['Inline inspection', 'ex_factory', -18], ['Pre-final inspection', 'ex_factory', -8], ['Final inspection', 'ex_factory', -3], ['Ex-factory', 'ex_factory', 0]];
            foreach ($tasks as $i => [$task, $base, $offset]) {
                Demo::put('ta_template_tasks', ['ta_template_id' => $tpl, 'name' => $task, 'base' => $base, 'offset_days' => $offset, 'role_id' => 3, 'sort' => $i + 1]);
            }
        }
        foreach ([['FAB-LATE', 'Fabric arrived late'], ['LAB-FAIL', 'Lab dip rejected, resubmitted'], ['SMP-REJ', 'Sample comments from buyer'], ['TRM-LATE', 'Trims / accessories late'],
            ['MCH-DOWN', 'Machine breakdown at factory'], ['POW-CUT', 'Power / gas shortage'], ['HOL-FEST', 'Festival or public holiday'], ['BUY-CHG', 'Buyer changed the order'], ['QC-REWK', 'Rework after inspection']] as [$code, $name]) {
            Demo::put('delay_reasons', ['code' => $code, 'name' => $name, 'status' => 'Active']);
        }
    }
}
