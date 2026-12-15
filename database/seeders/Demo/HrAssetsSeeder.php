<?php

namespace Database\Seeders\Demo;

use App\Lib\Depreciation;
use App\Models\Asset\AssetCustody;
use App\Models\Asset\AssetMaintenance;
use App\Models\Finance\AssetCategory;
use App\Models\HR\Vehicle;
use App\Models\Report\Asset;
use Illuminate\Support\Facades\DB;

/**
 * Asset categories, ~22 assets (most brought in by the owner when the books opened in January, five bought in the
 * window), who holds each one, repairs and services, depreciation runs (a first run up to September, then October and
 * November), one asset sold at a gain, and the vehicles register.
 */
class HrAssetsSeeder
{
    use HrKit;

    /** name => [method, rate, useful life, ledger account code] */
    private const CATEGORIES = [
        'Computers & IT Equipment' => ['straight_line', 25, 4, '1210'],
        'Office Equipment' => ['straight_line', 20, 5, '1210'],
        'Furniture & Fixtures' => ['straight_line', 10, 10, '1220'],
        'Vehicles' => ['reducing_balance', 15, 8, '1230'],
    ];

    /**
     * Assets. [key, title, description, category, qty, unit price, bought on, paid from (capital | bank | cash), location, warranty ends, custody]
     * custody = [[emp, qty, given on, condition, purpose, where]]
     */
    private const ASSETS = [
        ['A01', 'Dell Latitude 5440 laptop', 'i7, 16 GB, 512 GB SSD. For the General Manager.', 'Computers & IT Equipment', 1, 92000, '2026-01-12', 'capital', 'Merchandising floor', '2029-01-11', [['EMP-002', 1, '2026-01-12', 'new', 'Official use', 'Merchandising floor']]],
        ['A02', 'Dell Latitude 5440 laptop', 'i7, 16 GB, 512 GB SSD. For the senior merchandiser.', 'Computers & IT Equipment', 1, 92000, '2026-01-12', 'capital', 'Merchandising floor', '2029-01-11', [['EMP-003', 1, '2026-01-12', 'new', 'Official use', 'Merchandising floor']]],
        ['A03', 'HP ProBook 450 G10 laptop', 'i5, 16 GB, 512 GB SSD.', 'Computers & IT Equipment', 1, 84500, '2026-02-10', 'capital', 'Merchandising floor', '2029-02-09', [['EMP-004', 1, '2026-02-10', 'new', 'Official use', 'Merchandising floor']]],
        ['A04', 'HP ProBook 450 G10 laptop', 'i5, 16 GB, 512 GB SSD.', 'Computers & IT Equipment', 1, 84500, '2026-02-10', 'capital', 'Merchandising floor', '2029-02-09', [['EMP-005', 1, '2026-02-10', 'new', 'Official use', 'Merchandising floor']]],
        ['A05', 'Lenovo ThinkPad E14 laptop', 'i5, 8 GB, 512 GB SSD. For the commercial manager.', 'Computers & IT Equipment', 1, 76000, '2026-03-18', 'capital', 'Commercial room', '2029-03-17', [['EMP-010', 1, '2026-03-18', 'new', 'Official use', 'Commercial room']]],
        ['A06', 'Lenovo ThinkPad E14 laptop', 'i5, 8 GB, 512 GB SSD. For the accounts manager.', 'Computers & IT Equipment', 1, 76000, '2026-03-18', 'capital', 'Accounts room', '2029-03-17', [['EMP-012', 1, '2026-03-18', 'new', 'Official use', 'Accounts room']]],
        ['A07', 'Asus Vivobook 15 laptop', 'Ryzen 5, 16 GB, 512 GB SSD. Two units for the new sampling desk and accounts.', 'Computers & IT Equipment', 2, 62000, '2026-10-21', 'bank', 'Head Office', '2029-10-20',
            [['EMP-006', 1, '2026-10-22', 'new', 'Sampling desk', 'Merchandising floor'], ['EMP-013', 1, '2026-10-22', 'new', 'Accounts work', 'Accounts room']]],
        ['A08', 'Desktop computer set with 24-inch monitor', 'i5, 16 GB, 512 GB SSD, keyboard and mouse.', 'Computers & IT Equipment', 4, 48000, '2026-01-12', 'capital', 'Head Office',
            '2029-01-11', [['EMP-014', 1, '2026-01-12', 'new', 'HR and admin work', 'HR room'], ['EMP-015', 1, '2026-01-12', 'new', 'Office work', 'Front desk'], ['EMP-011', 1, '2026-01-12', 'new', 'Shipping documents', 'Commercial room'], ['EMP-007', 1, '2026-01-12', 'new', 'Sourcing work', 'Sourcing room']]],
        ['A09', 'HP LaserJet Pro M404dn printer', 'Black and white laser, duplex, network.', 'Computers & IT Equipment', 2, 38500, '2026-01-20', 'capital', 'Head Office', '2028-01-19',
            [['EMP-014', 1, '2026-01-20', 'new', 'Shared printer', 'Merchandising floor'], ['EMP-012', 1, '2026-01-20', 'new', 'Shared printer', 'Accounts room']]],
        ['A10', 'HP DesignJet T630 plotter, 36 inch', 'Large-format printer for markers and tech pack prints.', 'Office Equipment', 1, 235000, '2026-04-14', 'capital', 'Pattern and marker corner', '2028-04-13',
            [['EMP-003', 1, '2026-04-14', 'new', 'Markers and tech pack prints', 'Pattern and marker corner']]],
        ['A11', 'Gree split air conditioner, 2 ton', 'Inverter type.', 'Office Equipment', 3, 92000, '2026-05-10', 'capital', 'MD room, merchandising floor, accounts room', '2031-05-09',
            [['EMP-014', 3, '2026-05-10', 'new', 'Installed; admin looks after them', 'MD room, merchandising floor, accounts room']]],
        ['A12', 'Gree split air conditioner, 1.5 ton', 'Inverter type, for the HR room and the sample room.', 'Office Equipment', 2, 72000, '2026-10-25', 'bank', 'HR room and sample room', '2031-10-24',
            [['EMP-014', 2, '2026-10-26', 'new', 'Installed; admin looks after them', 'HR room and sample room']]],
        ['A13', 'Executive desk and leather chair', 'For the Managing Director.', 'Furniture & Fixtures', 1, 68000, '2026-01-05', 'capital', 'MD room', null, [['EMP-001', 1, '2026-01-05', 'new', 'Official use', 'MD room']]],
        ['A14', 'Workstation desk with drawer unit', 'Melamine top, steel frame.', 'Furniture & Fixtures', 12, 14500, '2026-01-05', 'capital', 'Office floor', null, [['EMP-014', 12, '2026-01-05', 'new', 'Placed at staff seats; admin looks after them', 'Office floor']]],
        ['A15', 'Ergonomic office chair', 'Mesh back, adjustable arms.', 'Furniture & Fixtures', 16, 6800, '2026-01-05', 'capital', 'Office floor', null, [['EMP-014', 16, '2026-01-05', 'new', 'Placed at staff seats; admin looks after them', 'Office floor']]],
        ['A16', 'Conference table with 10 chairs', 'Meeting room set for buyer meetings.', 'Furniture & Fixtures', 1, 125000, '2026-01-05', 'capital', 'Meeting room', null, []],
        ['A17', 'Steel filing cabinet, 4 drawer', 'Lockable. For buyer files, LC documents and vouchers.', 'Furniture & Fixtures', 6, 11500, '2026-11-05', 'cash', 'Accounts room and commercial room', null,
            [['EMP-012', 2, '2026-11-06', 'new', 'Vouchers and LC files', 'Accounts room'], ['EMP-014', 4, '2026-11-06', 'new', 'Buyer files and records', 'Commercial room']]],
        ['A18', 'Toyota Axio 2018 (pool car)', 'Pool car for the Managing Director and buyer pick-ups. Brought in by the owner when the books opened.', 'Vehicles', 1, 2150000, '2026-01-01', 'capital', 'Head Office garage', null, []],
        ['A19', 'Toyota Hiace microbus 2017', 'Used microbus for factory visits and sample runs.', 'Vehicles', 1, 2950000, '2026-01-01', 'capital', 'Head Office garage', null, []],
        ['A20', 'Honda CB Hornet 160R motorcycle', 'For bank, customs and courier runs.', 'Vehicles', 1, 168000, '2026-01-01', 'capital', 'Head Office', null, [['EMP-015', 1, '2026-01-02', 'good', 'Bank, customs and courier runs', 'Head Office']]],
        ['A21', 'Fabric testing kit', 'GSM cutter, shrinkage and rubbing testers for incoming fabric checks.', 'Office Equipment', 1, 58000, '2026-06-02', 'capital', 'Sample room', '2027-06-01', [['EMP-009', 1, '2026-06-02', 'new', 'Fabric checks at factories', 'Sample room']]],
        ['A22', 'Epson L3150 ink-tank printer', 'Colour printer for sample labels. Replaced by the new laser printers; sold in December.', 'Computers & IT Equipment', 1, 22500, '2026-02-03', 'capital', 'HR room', '2028-02-02',
            [['EMP-014', 1, '2026-02-03', 'new', 'Colour prints', 'HR room']]],
    ];

    /** [asset key, type, work done, serviced on, cost, bill no, next due, remarks] */
    private const MAINTENANCE = [
        ['A11', 'service', 'Yearly servicing and gas check of the three 2-ton air conditioners', '2026-10-27', 4800, 'CS-5521', '2027-04-27', 'Done on a weekend visit by the supplier technician'],
        ['A18', 'service', 'Engine oil and filter change, brake check at 25,000 km', '2026-11-18', 12800, 'AUTO-8841', '2027-02-18', 'Authorised service centre, Tejgaon'],
        ['A10', 'service', 'Print head cleaning, ink system flush and roller check', '2026-11-24', 5500, 'HP-2204', '2027-05-24', 'Plotter had streaks on markers'],
        ['A19', 'repair', 'Front brake pads and discs replaced, AC gas refill', '2026-12-02', 31500, 'GS-20431', '2027-03-02', 'Found at the pre-trip check before the Chattogram run'],
    ];

    public function __construct(private HrTimeline $tl)
    {
    }

    public function plan(): void
    {
        $this->tl->add('2026-01-01 08:00:00', 'admin', fn () => $this->categories());
        foreach (self::ASSETS as $a) {
            $this->planAsset($a);
        }
        // The first run, up to the end of September (the first month the books are in use); then one run a month.
        $this->tl->add('2026-10-01 10:00:00', 'rubel', fn () => Depreciation::run('2026-09-30'));
        $this->tl->add('2026-11-02 16:00:00', 'rubel', fn () => Depreciation::run('2026-10-31'));
        $this->tl->add('2026-12-02 16:30:00', 'rubel', fn () => Depreciation::run('2026-11-30'));

        foreach (self::MAINTENANCE as [$key, $type, $work, $on, $cost, $bill, $next, $remarks]) {
            $this->tl->add($on . ' 16:00:00', 'admin', function () use ($key, $type, $work, $on, $cost, $bill, $next, $remarks) {
                AssetMaintenance::create(['asset_id' => $this->assetId($key), 'type' => $type, 'work_done' => $work, 'serviced_on' => $on, 'cost' => $cost, 'invoice_no' => $bill,
                    'next_due_on' => $next, 'remarks' => $remarks, 'entry_id' => auth('admin')->id(), 'status' => 'Active']);
            });
        }

        // The old colour printer: handed back, then sold for more than it stood at in the books.
        $this->tl->add('2026-12-03 11:00:00', 'admin', function () {
            $custody = AssetCustody::where('asset_id', $this->assetId('A22'))->whereNull('returned_on')->firstOrFail();
            $custody->forceFill(['returned_on' => '2026-12-03', 'condition_in' => 'good', 'return_note' => 'Replaced by the shared laser printer', 'edit_id' => auth('admin')->id()])->save();
        });
        $this->tl->add('2026-12-07 12:00:00', 'rubel', fn () => Depreciation::dispose($this->assetId('A22'), '2026-12-07', 20000, $this->acct('Cash in Hand')));

        $this->tl->add('2026-10-15 10:00:00', 'admin', fn () => $this->vehicles());
    }

    /** Codes follow the order the assets were bought in (the order they are created in). */
    private function code(string $key): string
    {
        static $codes = null;
        if ($codes === null) {
            $rows = [];
            foreach (self::ASSETS as $i => $a) {
                $rows[] = [$a[6], $i, $a[0]];
            }
            sort($rows);
            $codes = [];
            foreach ($rows as $n => [, , $k]) {
                $codes[$k] = 'AST-' . str_pad((string) ($n + 1), 5, '0', STR_PAD_LEFT);
            }
        }

        return $codes[$key];
    }

    private function assetId(string $key): int
    {
        return (int) DB::table('assets')->where('code', $this->code($key))->value('id');
    }

    private function categories(): void
    {
        foreach (self::CATEGORIES as $name => [$method, $rate, $life, $ledger]) {
            AssetCategory::create(['name' => $name, 'depreciation_method' => $method, 'rate' => $rate, 'useful_life' => $life,
                'ledger_account_id' => Demo::id('ledger_accounts', 'code', $ledger), 'status' => 'Active', 'entry_id' => auth('admin')->id()]);
        }
    }

    private function planAsset(array $a): void
    {
        [$key, $title, $description, $category, $qty, $price, $bought, $paid, $location, $warranty, $custody] = $a;
        $this->tl->add($bought . ' 11:00:00', $paid === 'capital' ? 'admin' : 'rubel', function () use ($key, $title, $description, $category, $qty, $price, $bought, $paid, $location, $warranty) {
            $cat = AssetCategory::where('name', $category)->firstOrFail();
            $method = $cat->depreciation_method === 'reducing_balance' ? Depreciation::REDUCING : Depreciation::STRAIGHT;
            Asset::create([
                'title' => $title, 'description' => $description, 'purchase_date' => $bought, 'expired_date' => $warranty, 'qty' => $qty, 'price' => $price,
                'ledger_account_id' => $cat->ledger_account_id, 'asset_category_id' => $cat->id,
                'depreciation_method' => $method, 'rate' => $cat->rate, 'useful_life' => $method === Depreciation::STRAIGHT ? $cat->useful_life : null, 'salvage_value' => 0,
                'funded_by_capital' => $paid === 'capital' ? 1 : 0,
                'code' => $this->code($key), 'branch_id' => Demo::id('branches', 'code', 'HO'), 'cost_center_id' => Demo::id('cost_centers', 'code', 'CC-ADM'), 'location' => $location,
                'entry_id' => auth('admin')->id(), 'status' => 'Active',
            ] + ($paid === 'bank' ? $this->bank() : ($paid === 'cash' ? $this->cash() : [])));
        });
        foreach ($custody as [$eid, $held, $given, $condition, $purpose, $where]) {
            $this->tl->add($given . ' 12:00:00', 'admin', function () use ($key, $eid, $held, $given, $condition, $purpose, $where) {
                AssetCustody::create(['asset_id' => $this->assetId($key), 'employee_id' => $this->emp($eid), 'qty' => $held, 'location' => $where, 'purpose' => $purpose,
                    'given_on' => $given, 'condition_out' => $condition, 'entry_id' => auth('admin')->id(), 'status' => 'Active']);
            });
        }
    }

    private function vehicles(): void
    {
        $ho = Demo::id('branches', 'code', 'HO');
        // [reg no, model, fuel, asset, driver, fitness, tax token, insurance, route permit, remarks]
        foreach ([
            ['DHAKA METRO-KA 14-7821', 'Toyota Axio 2018 (pool car)', 'octane', 'A18', null, '2027-06-30', '2027-05-31', '2027-03-14', null, 'Pool car; outsourced driver on call.'],
            ['DHAKA METRO-CHA 11-2096', 'Toyota Hiace microbus 2017', 'diesel', 'A19', null, '2027-04-10', '2027-01-05', '2027-02-20', '2027-02-28', 'Factory visits and sample runs. Tax token renewal due in January.'],
            ['DHAKA METRO-HA 63-3090', 'Honda CB Hornet 160R', 'octane', 'A20', 'EMP-015', '2027-08-19', '2027-07-12', '2027-01-20', null, 'Courier, bank and customs runs. Insurance renewal due in January.'],
            ['DHAKA METRO-DA 13-0467', 'Mitsubishi Canter covered van (leased)', 'diesel', null, null, '2027-03-30', '2027-03-02', '2027-02-10', '2027-03-30', 'Leased with driver from Metro Transport & Covered Van Service, BDT 85,000 a month. Carries samples, trims and cartons.'],
        ] as [$reg, $model, $fuel, $asset, $driver, $fitness, $tax, $insurance, $permit, $remarks]) {
            Vehicle::create(['reg_no' => $reg, 'model' => $model, 'fuel_type' => $fuel, 'branch_id' => $ho, 'asset_id' => $asset ? $this->assetId($asset) : null,
                'driver_id' => $driver ? $this->emp($driver) : null, 'fitness_expires_on' => $fitness, 'tax_token_expires_on' => $tax, 'insurance_expires_on' => $insurance,
                'route_permit_expires_on' => $permit, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => auth('admin')->id()]);
        }
    }
}
