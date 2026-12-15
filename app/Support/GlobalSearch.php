<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * One search box for the main record numbers: order, buyer PO, style, factory PO, LC, BTB LC, EXP,
 * bill of export, shipment, B/L, commercial invoice, sample, inspection, cost sheet, party.
 * Each kind shows only to someone who may open that kind of record.
 */
class GlobalSearch
{
    /** label, table, columns searched, title column, extra line, show route, soft deletes */
    private const SOURCES = [
        ['Orders', 'orders', ['oid', 'po_number'], 'oid', "concat_ws(' · ', po_number, order_status)", 'admin.ordermerch.show'],
        ['Styles', 'styles', ['style_no', 'description'], 'style_no', 'description', 'admin.style.show'],
        ['Factory POs', 'factory_pos', ['code'], 'code', 'stage', 'admin.factorypo.show'],
        ['Export LCs', 'lcs', ['lc_no', 'ud_no'], 'lc_no', "concat_ws(' · ', ud_no, status)", 'admin.lc.show'],
        ['BTB LCs', 'btb_lcs', ['btb_no'], 'btb_no', 'status', 'admin.btblc.show'],
        ['Sales Contracts', 'sales_contracts', ['code', 'ud_no'], 'code', 'ud_no', 'admin.salescontract.show'],
        ['EXP Forms', 'exp_forms', ['exp_no'], 'exp_no', 'status', 'admin.expform.show'],
        ['Bills of Export', 'export_declarations', ['number'], 'number', 'customs_station', 'admin.exportdeclaration.show'],
        ['Shipments', 'shipments', ['code', 'bl_no', 'vessel'], 'code', "concat_ws(' · ', bl_no, stage)", 'admin.shipment.show'],
        ['Commercial Invoices', 'commercial_invoices', ['code'], 'code', 'stage', 'admin.commercialinvoice.show'],
        ['Samples', 'samples', ['code', 'awb_no'], 'code', 'result', 'admin.sample.show'],
        ['Inspections', 'inspections', ['code'], 'code', "concat_ws(' · ', type, result)", 'admin.inspection.show'],
        ['Cost Sheets', 'cost_sheets', ['code'], 'code', 'status', 'admin.costsheet.show'],
        ['Parties', 'users', ['company_name', 'name', 'code', 'mobile', 'email'], "coalesce(nullif(company_name, ''), name)", "concat_ws(' · ', code, type)", 'admin.party.show'],
    ];

    public static function find(string $q, int $each = 5): array
    {
        $q = trim(preg_replace('/\s+/', ' ', $q));
        if (mb_strlen($q) < 2) {
            return [];
        }
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $out = [];

        foreach (self::SOURCES as [$label, $table, $columns, $title, $extra, $route]) {
            if (! Route::has($route) || ! adminCan($route)) {
                continue;
            }
            $query = DB::table($table)->when($table !== 'users', fn ($w) => $w->whereNull('deleted_at'))
                ->where(fn ($w) => collect($columns)->each(fn ($c) => $w->orWhere($c, 'like', $like)));
            if ($table === 'users') {
                $query->whereNotNull('type');
            }
            $rows = $query->orderByDesc('id')->limit($each)
                ->get(['id', DB::raw("$title as title"), DB::raw("$extra as extra")]);
            if ($rows->isEmpty()) {
                continue;
            }
            $out[] = [
                'label' => __($label),
                'rows' => $rows->map(fn ($r) => [
                    'title' => (string) $r->title,
                    'extra' => $r->extra !== null ? __(ucfirst(str_replace('_', ' ', (string) $r->extra))) : '',
                    'url' => route($route, $r->id),
                ])->all(),
            ];
        }

        return $out;
    }
}
