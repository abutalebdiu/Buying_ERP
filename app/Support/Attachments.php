<?php

namespace App\Support;

/**
 * Records that can carry files (photos, scanned papers, test reports ...).
 *
 * The key is the record's admin route name (admin.{key}.show / admin.{key}.update), and it is
 * what the attachments table keeps in attachable_type, so a model can be renamed or moved
 * without breaking saved files. Seeing the files needs the record's show permission;
 * adding or removing them needs its update permission.
 */
class Attachments
{
    public const TYPES = [
        'style' => ['model' => \App\Models\Sample\Style::class, 'label' => 'Style'],
        'techpack' => ['model' => \App\Models\Sample\TechPack::class, 'label' => 'Tech Pack'],
        'sample' => ['model' => \App\Models\Sample\Sample::class, 'label' => 'Sample'],
        'labdip' => ['model' => \App\Models\Sample\LabDip::class, 'label' => 'Lab Dip'],
        'trimsapproval' => ['model' => \App\Models\Sample\TrimsApproval::class, 'label' => 'Trims Approval'],
        'party' => ['model' => \App\Models\User::class, 'label' => 'Party'],
        'complianceaudit' => ['model' => \App\Models\Sourcing\ComplianceAudit::class, 'label' => 'Compliance Audit'],
        'inspection' => ['model' => \App\Models\Quality\Inspection::class, 'label' => 'Inspection'],
        'capa' => ['model' => \App\Models\Quality\Capa::class, 'label' => 'CAPA'],
        'labtest' => ['model' => \App\Models\Quality\LabTest::class, 'label' => 'Lab Test'],
        'lc' => ['model' => \App\Models\Lc\Lc::class, 'label' => 'Export LC'],
        'btblc' => ['model' => \App\Models\Lc\BtbLc::class, 'label' => 'BTB LC'],
        'lcamendment' => ['model' => \App\Models\Lc\LcAmendment::class, 'label' => 'LC Amendment'],
        'lcdocumentsubmission' => ['model' => \App\Models\Lc\LcDocumentSubmission::class, 'label' => 'Documents to Bank'],
        'salescontract' => ['model' => \App\Models\Commercial\SalesContract::class, 'label' => 'Sales Contract'],
        'shipment' => ['model' => \App\Models\Commercial\Shipment::class, 'label' => 'Shipment'],
        'commercialinvoice' => ['model' => \App\Models\Commercial\CommercialInvoice::class, 'label' => 'Commercial Invoice'],
        'expform' => ['model' => \App\Models\Commercial\ExpForm::class, 'label' => 'EXP Form'],
        'exportdeclaration' => ['model' => \App\Models\Commercial\ExportDeclaration::class, 'label' => 'Bill of Export'],
        'coorecord' => ['model' => \App\Models\Commercial\CooRecord::class, 'label' => 'Certificate of Origin'],
        'permit' => ['model' => \App\Models\Commercial\Permit::class, 'label' => 'Permit'],
        'booking' => ['model' => \App\Models\Logistics\Booking::class, 'label' => 'Booking'],
        'freightbill' => ['model' => \App\Models\Logistics\FreightBill::class, 'label' => 'Freight Bill'],
        'buyerclaim' => ['model' => \App\Models\Claim\BuyerClaim::class, 'label' => 'Buyer Claim'],
        'factorypo' => ['model' => \App\Models\Sourcing\FactoryPo::class, 'label' => 'Factory PO'],
        'rfq' => ['model' => \App\Models\Sourcing\Rfq::class, 'label' => 'RFQ'],
        'costsheet' => ['model' => \App\Models\Costing\CostSheet::class, 'label' => 'Cost Sheet'],
        'grn' => ['model' => \App\Models\Inventory\Grn::class, 'label' => 'Goods Received Note'],
        'vehicle' => ['model' => \App\Models\HR\Vehicle::class, 'label' => 'Vehicle'],
        'ordermerch' => ['model' => \App\Models\Order\Order::class, 'label' => 'Order'],
    ];

    /** File kinds people may upload. No scripts, web pages or SVG (they can carry code). */
    public const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'xls', 'xlsx', 'csv', 'doc', 'docx', 'zip'];

    public const CATEGORIES = ['Document', 'Photo', 'Approval', 'Test Report', 'Certificate', 'Bank Paper', 'Other'];

    public const IMAGES = ['jpg', 'jpeg', 'png', 'webp'];

    public static function has(string $key): bool
    {
        return isset(self::TYPES[$key]);
    }

    public static function find(string $key, $id)
    {
        if (! self::has($key) || ! ctype_digit((string) $id)) {
            return null;
        }

        return (self::TYPES[$key]['model'])::query()->find((int) $id);
    }

    public static function canView(string $key): bool
    {
        return adminCan("admin.$key.show", "admin.$key.update");
    }

    public static function canChange(string $key): bool
    {
        return adminCan("admin.$key.update");
    }

    /** Most one file may weigh, in MB: the setting, but never above what the server's PHP takes. */
    public static function maxMb(): float
    {
        $setting = (float) (\DB::table('settings')->where('key', 'attachments.max_mb')->whereNull('deleted_at')->value('value') ?? 10);
        $setting = $setting > 0 ? $setting : 10;

        return min($setting, self::phpLimitMb());
    }

    public static function phpLimitMb(): float
    {
        $toMb = function ($v) {
            $v = trim((string) $v);
            if ($v === '' || $v === '-1' || $v === '0') {
                return INF;
            }
            $n = (float) $v;
            return match (strtolower(substr($v, -1))) {
                'g' => $n * 1024,
                'm' => $n,
                'k' => $n / 1024,
                default => $n / 1048576,
            };
        };

        return min($toMb(ini_get('upload_max_filesize')), $toMb(ini_get('post_max_size')));
    }
}
