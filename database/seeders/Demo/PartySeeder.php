<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Stage 2: buyers, factories, material suppliers, forwarders, C&F agents, banks, labs and inspection companies,
 * with their contacts, addresses, bank accounts, brands and compliance certificates. All names are made up.
 */
class PartySeeder extends Seeder
{
    public function run(): void
    {
        Demo::boot();
        $c = fn (string $n) => DB::table('countries')->whereRaw('lower(name) = ?', [strtolower($n)])->value('id');
        $cur = fn (string $code) => Demo::id('currencies', 'code', $code);
        $term = fn (string $code) => Demo::id('payment_terms', 'code', $code);
        $ho = Demo::id('branches', 'code', 'HO');
        $ctg = Demo::id('branches', 'code', 'CTG');
        $port = fn (string $code) => Demo::id('ports', 'code', $code);

        // [type, code, company, short, contact, mobile, country, currency, term, credit limit, city address, destination port]
        $buyers = [
            ['BUY-NLF', 'Nordlys Fashion AB', 'NORDLYS', 'Elin Johansson', '+46701234501', 'Sweden', 'USD', 'LC-SIGHT', 2500000, 'Kungsgatan 44, 411 15 Gothenburg, Sweden', 'SEGOT', ['Nordlys Basics', 'Nordlys Kids']],
            ['BUY-IBM', 'Iberia Moda S.L.', 'IBERIA', 'Carlos Mendoza', '+34600123402', 'Spain', 'EUR', 'LC-60', 1800000, 'Carrer de Mallorca 212, 08008 Barcelona, Spain', 'ESBCN', ['Costa Casual', 'Costa Denim']],
            ['BUY-BVA', 'Bellavita Abbigliamento S.p.A.', 'BELLAVITA', 'Giulia Rossi', '+393331234503', 'Italy', 'EUR', 'TT-30', 1500000, 'Via Garibaldi 18, 16124 Genoa, Italy', 'ITGOA', ['Bellavita Uomo', 'Bellavita Donna']],
            ['BUY-THM', 'Thames & Co. Apparel Ltd', 'THAMES', 'Oliver Bennett', '+447700900404', 'United Kingdom', 'GBP', 'LC-SIGHT', 1200000, '27 Clerkenwell Road, London EC1M 5RN, UK', 'GBFXT', ['Thames Everyday', 'Thames Active']],
            ['BUY-RHK', 'Rheinland Kleidung GmbH', 'RHEIN', 'Markus Becker', '+491511234505', 'Germany', 'USD', 'LC-90', 2000000, 'Hafenstrasse 9, 20457 Hamburg, Germany', 'DEHAM', ['Rhein Workwear', 'Rhein Outdoor']],
            ['BUY-LSO', 'Lone Star Outfitters Inc.', 'LONESTAR', 'Jason Whitfield', '+12145550106', 'United States', 'USD', 'TT-ADV30', 2200000, '1200 Commerce Street, Dallas, TX 75202, USA', 'USNYC', ['Lone Star Denim', 'Prairie Kids']],
            ['BUY-ANG', 'Anadolu Giyim A.S.', 'ANADOLU', 'Emre Yildiz', '+905301234507', 'Turkey', 'USD', 'LC-SIGHT', 900000, 'Merter Sanayi Sitesi 5, 34010 Istanbul, Turkey', 'TRAMB', ['Anadolu Collection']],
        ];
        foreach ($buyers as $i => [$code, $company, $short, $contact, $mobile, $country, $currency, $term_, $limit, $address, $dest, $brands]) {
            $id = $this->party('buyer', $code, $company, $short, $contact, $mobile, $c($country), $cur($currency), $term($term_), $limit, $address, $ho);
            $this->extras($id, $contact, strtolower(str_replace(' ', '.', $contact)) . '@' . strtolower(preg_replace('/[^a-z]/i', '', $short)) . '.example', $mobile, 'Sourcing Director', 'bill_to', $address, $c($country), $port($dest));
            foreach ($brands as $b) {
                Demo::put('buyer_brands', ['buyer_id' => $id, 'name' => $b, 'code' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $b), 0, 5)), 'status' => 'Active']);
            }
            Demo::put('party_addresses', ['user_id' => $id, 'type' => 'ship_to', 'address' => 'Distribution centre, ' . explode(', ', $address)[1] . ', ' . $country, 'country_id' => $c($country), 'port_id' => $port($dest), 'status' => 'Active']);
        }

        // Factories: [code, company, short, contact, mobile, city, bonded licence, evaluation grade]
        $factories = [
            ['FAC-PKC', 'Padma Knit Composite Ltd', 'PADMA', 'Md. Anisur Rahman', '01711200001', 'Mouchak, Gazipur', 'BL-2019-1187'],
            ['FAC-MWG', 'Meghna Woven Garments Ltd', 'MEGHNA', 'Kazi Salauddin', '01711200002', 'Fatullah, Narayanganj', 'BL-2017-0642'],
            ['FAC-JSI', 'Jamuna Sweater Industries Ltd', 'JAMUNA', 'Abdul Mannan', '01711200003', 'Savar, Dhaka', 'BL-2018-0931'],
            ['FAC-KDM', 'Karnaphuli Denim Mills Ltd', 'KARNA', 'Shahidul Islam', '01711200004', 'Kalurghat, Chattogram', 'BL-2016-0319'],
            ['FAC-SAL', 'Surma Apparels Ltd', 'SURMA', 'Nazmul Huda', '01711200005', 'Ashulia, Dhaka', 'BL-2020-1455'],
            ['FAC-BFL', 'Brahmaputra Fashions Ltd', 'BRAHMA', 'Delwar Hossain', '01711200006', 'Kaliakoir, Gazipur', 'BL-2015-0208'],
        ];
        foreach ($factories as $i => [$code, $company, $short, $contact, $mobile, $city, $licence]) {
            $id = $this->party('factory', $code, $company, $short, $contact, $mobile, $c('Bangladesh'), $cur('USD'), $term('LC-SIGHT'), 0, $city . ', Bangladesh', $ho, ['is_bonded' => 1, 'bond_licence_no' => $licence, 'bond_expires_on' => '2027-06-30']);
            $this->extras($id, $contact, strtolower($short) . '@factory.example', $mobile, 'Director (Marketing)', 'factory', $city . ', Bangladesh', $c('Bangladesh'), $port('BDCGP'));
            Demo::put('party_bank_accounts', ['user_id' => $id, 'bank_name' => ['Bangla Commerce Bank PLC', 'Deshi Trust Bank PLC', 'Riverine Bank Ltd'][$i % 3], 'branch_name' => 'Principal Branch, ' . explode(',', $city)[0],
                'account_name' => $company, 'account_no' => '10' . sprintf('%011d', 4400000 + $i * 12345), 'swift' => ['BCBLBDDH', 'DTBLBDDH', 'RVBLBDDH'][$i % 3], 'currency_id' => $cur('USD'), 'verified_by' => 1, 'status' => 'Active']);
            $holder = ['holder_type' => 'App\\Models\\User', 'holder_id' => $id];
            foreach ([['bsci', 'BSCI-' . (23000 + $i * 17), '2026-02-10', '2027-02-09'], ['sedex', 'ZC-' . (9100 + $i * 31), '2026-04-01', '2027-03-31'], ['wrap', 'WRAP-' . (77000 + $i * 53), '2026-03-15', '2027-03-14'],
                ['bgmea', 'BGMEA-' . (4000 + $i * 11), '2026-01-01', '2026-12-31'], ['rsc', 'RSC-' . (5200 + $i), '2025-09-01', '2027-08-31'], ['oeko_tex', 'OTX-' . (31000 + $i * 7), '2026-05-01', '2027-04-30']] as $k => [$type, $no, $from, $to]) {
                if ($k === 5 && $i % 2) {
                    continue;
                }
                // One licence is about to run out, so the expiry warning has something to show.
                Demo::put('certificates', $holder + ['type' => $type, 'number' => $no, 'issued_on' => $from, 'expires_on' => ($i === 3 && $type === 'bgmea') ? '2026-12-31' : (($i === 1 && $type === 'bsci') ? '2027-01-08' : $to), 'status' => 'Active']);
            }
        }

        // Material suppliers (the old "supplier" party type; BOMs, bookings and GRNs point at them).
        foreach ([['SUP-SUN', 'Sundarban Fabrics Ltd', 'SUNDARBAN', 'Moinul Haque', '01811300001', 'Tejgaon, Dhaka'], ['SUP-RUP', 'Rupsha Trims & Packaging Ltd', 'RUPSHA', 'Habib Ullah', '01811300002', 'Narayanganj'],
            ['SUP-TEE', 'Teesta Labels & Tags', 'TEESTA', 'Raisul Karim', '01811300003', 'Mirpur, Dhaka'], ['SUP-DHZ', 'Dhanshiri Zippers & Buttons Ltd', 'DHANSHIRI', 'Anwar Hossain', '01811300004', 'Gazipur'],
            ['SUP-KUS', 'Kushiara Thread & Yarn Co.', 'KUSHIARA', 'Mahbub Alam', '01811300005', 'Tongi, Gazipur'], ['SUP-MAT', 'Madhumati Interlining Ltd', 'MADHUMATI', 'Fazlul Karim', '01811300006', 'Savar']] as [$code, $company, $short, $contact, $mobile, $city]) {
            $id = $this->party('supplier', $code, $company, $short, $contact, $mobile, $c('Bangladesh'), $cur('BDT'), null, 0, $city . ', Bangladesh', $ho);
            $this->extras($id, $contact, strtolower($short) . '@supplier.example', $mobile, 'Sales Manager', 'office', $city . ', Bangladesh', $c('Bangladesh'), null);
        }

        // Logistics, banks, labs, inspection companies, a sourcing agent.
        foreach ([
            ['forwarder', 'FWD-BEN', 'Bengal Freight Forwarders Ltd', 'BENGAL', 'Taslim Uddin', '01911400001', 'Agrabad, Chattogram', $ctg],
            ['forwarder', 'FWD-OCE', 'Oceanic Logistics (BD) Ltd', 'OCEANIC', 'Raihan Kabir', '01911400002', 'Motijheel, Dhaka', $ho],
            ['forwarder', 'FWD-SKY', 'Skyline Air Cargo Services', 'SKYLINE', 'Imtiaz Ahmed', '01911400003', 'Airport Road, Dhaka', $ho],
            ['cnf', 'CNF-RAH', 'Rahman C&F Agency', 'RAHMANCNF', 'Mokhlesur Rahman', '01911400004', 'Agrabad, Chattogram', $ctg],
            ['cnf', 'CNF-CSC', 'Chattogram Shipping & C&F Ltd', 'CSCNF', 'Abu Bakar', '01911400005', 'Khatunganj, Chattogram', $ctg],
            ['bank', 'BNK-BCB', 'Bangla Commerce Bank PLC', 'BCB', 'Md. Shafiq (Trade Services)', '01911400006', 'Motijheel, Dhaka', $ho],
            ['bank', 'BNK-DTB', 'Deshi Trust Bank PLC', 'DTB', 'Rezaul Karim (Trade Finance)', '01911400007', 'Gulshan, Dhaka', $ho],
            ['bank', 'BNK-RVB', 'Riverine Bank Ltd', 'RVB', 'Ayesha Siddika (Export Desk)', '01911400008', 'Agrabad, Chattogram', $ctg],
            ['lab', 'LAB-TXC', 'Texcheck Testing Laboratory (BD)', 'TEXCHECK', 'Dr. Nafisa Anwar', '01911400009', 'Uttara, Dhaka', $ho],
            ['lab', 'LAB-QAT', 'QualiAssure Textile Lab', 'QUALIASSURE', 'Sohel Rana', '01911400010', 'Gazipur', $ho],
            ['inspection', 'INS-GIS', 'Global Inspect Services (BD)', 'GLOBALINSPECT', 'Mahfuz Alam', '01911400011', 'Banani, Dhaka', $ho],
            ['inspection', 'INS-PRO', 'ProCheck QC Services', 'PROCHECK', 'Liton Das', '01911400012', 'Nasirabad, Chattogram', $ctg],
            ['agent', 'AGT-SOU', 'Southern Sourcing Associates', 'SOUTHERN', 'Kamrul Hasan', '01911400013', 'Dhanmondi, Dhaka', $ho],
            ['transport', 'TRN-MET', 'Metro Transport & Covered Van Service', 'METROVAN', 'Billal Hossain', '01911400014', 'Tongi, Gazipur', $ho],
            ['hotel', 'HTL-LKV', 'Lakeview Grand Hotel, Gulshan', 'LAKEVIEW', 'Reservations Desk', '01911400015', 'Gulshan, Dhaka', $ho],
        ] as [$type, $code, $company, $short, $contact, $mobile, $city, $branch]) {
            $id = $this->party($type, $code, $company, $short, $contact, $mobile, $c('Bangladesh'), $cur('BDT'), null, 0, $city . ', Bangladesh', $branch);
            $this->extras($id, $contact, strtolower($short) . '@partner.example', $mobile, 'Manager', 'office', $city . ', Bangladesh', $c('Bangladesh'), null);
            if ($type === 'bank') {
                Demo::put('party_bank_accounts', ['user_id' => $id, 'bank_name' => $company, 'branch_name' => 'Corporate Branch', 'account_name' => 'Buying House Ltd', 'account_no' => '30' . sprintf('%011d', 99000 + $id),
                    'swift' => strtoupper($short) . 'BDDH', 'currency_id' => $cur('USD'), 'verified_by' => 1, 'status' => 'Active']);
            }
        }
    }

    private function party(string $type, string $code, string $company, string $short, string $contact, string $mobile, $country, $currency, $term, $limit, string $address, $branch, array $more = []): int
    {
        $mobile = preg_replace('/[\s\-()]+/', '', $mobile);

        return User::create($more + [
            'type' => $type, 'code' => $code, 'company_name' => $company, 'short_company_name' => $short, 'name' => $contact,
            'email' => strtolower($code) . '@' . ($type === 'buyer' ? 'buyer' : 'party') . '.example', 'mobile' => $mobile, 'country_id' => $country, 'currency_id' => $currency,
            'payment_term_id' => $term, 'credit_limit' => $limit, 'address' => $address, 'branch_id' => $branch, 'status' => 1,
            'password' => Hash::make(Demo::PASSWORD), 'subscribe' => 'No', 'term' => 'NA', 'opening' => 0, 'opening_due' => 0, 'opening_due_status' => 'Unpaid',
        ])->id;
    }

    private function extras(int $id, string $contact, string $email, string $phone, string $designation, string $addressType, string $address, $country, $port): void
    {
        Demo::put('party_contacts', ['user_id' => $id, 'name' => $contact, 'designation' => $designation, 'email' => $email, 'phone' => $phone, 'is_primary' => 1, 'status' => 'Active']);
        Demo::put('party_contacts', ['user_id' => $id, 'name' => 'Accounts desk', 'designation' => 'Accounts', 'email' => 'accounts.' . $email, 'phone' => $phone, 'is_primary' => 0, 'status' => 'Active']);
        Demo::put('party_addresses', ['user_id' => $id, 'type' => $addressType, 'address' => $address, 'country_id' => $country, 'port_id' => $port, 'status' => 'Active']);
    }
}
