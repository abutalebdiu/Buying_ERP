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
        'productionupdate' => ['model' => \App\Models\Sourcing\ProductionUpdate::class, 'label' => 'Production Update'],
    ];

    /** File kinds people may upload. No scripts, web pages or SVG (they can carry code). */
    public const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'xls', 'xlsx', 'csv', 'doc', 'docx', 'zip'];

    public const CATEGORIES = ['Document', 'Photo', 'Approval', 'Test Report', 'Certificate', 'Bank Paper', 'Invoice', 'Other'];

    public const IMAGES = ['jpg', 'jpeg', 'png', 'webp'];

    /** Validation rules for an upload form field named files[] (most 10, kinds and size as set). */
    public static function uploadRules(bool $required = true): array
    {
        $maxKb = (int) floor(self::maxMb() * 1024);

        return [
            'files' => [$required ? 'required' : 'nullable', 'array', 'max:10'],
            'files.*' => ['required', 'file', 'mimes:' . implode(',', self::EXTENSIONS), 'max:' . $maxKb],
        ];
    }

    public static function uploadMessages(): array
    {
        $maxKb = (int) floor(self::maxMb() * 1024);

        return [
            'files.required' => 'Choose at least one file.',
            'files.max' => 'At most 10 files at a time.',
            'files.*.mimes' => 'Only these file kinds are taken: ' . implode(', ', self::EXTENSIONS) . '.',
            'files.*.max' => 'Each file can be at most ' . rtrim(rtrim(number_format($maxKb / 1024, 1), '0'), '.') . ' MB.',
            'files.*.uploaded' => 'A file was too large for the server to take.',
        ];
    }

    /**
     * Keep uploaded files on a record. Staff uploads carry entry_id; portal uploads carry party_id
     * (and show in the portal). Returns how many were kept.
     */
    public static function save(array $files, string $type, int $recordId, ?string $category = null, ?int $entryId = null, ?int $partyId = null): int
    {
        $saved = 0;
        foreach ($files as $file) {
            $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
            $ext = $ext === 'jpeg' ? 'jpg' : $ext;
            if (! in_array($ext, self::EXTENSIONS, true)) {
                continue;
            }
            $name = \Illuminate\Support\Str::limit(preg_replace('/[^\pL\pN ._()-]+/u', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file', 150, '') . '.' . $ext;
            $path = $file->storeAs("attachments/$type/$recordId", \Illuminate\Support\Str::uuid() . '.' . $ext, 'local');

            \App\Models\System\Attachment::create([
                'attachable_type' => $type,
                'attachable_id' => $recordId,
                'category' => $category ?: (in_array($ext, self::IMAGES, true) ? 'Photo' : 'Document'),
                'file_path' => $path,
                'file_name' => $name,
                'mime' => $file->getMimeType(),
                'size_kb' => (int) ceil($file->getSize() / 1024),
                'status' => 'Active',
                'entry_id' => $entryId,
                'party_id' => $partyId,
                'portal' => $partyId !== null,
            ]);
            $saved++;
        }

        return $saved;
    }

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
