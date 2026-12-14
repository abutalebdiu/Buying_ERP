<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Categories become a tree: every existing one is a top-level category.
        foreach (DB::table('frontends')->where('data_keys', 'product_categories.element')->get() as $row) {
            $v = json_decode($row->data_values, true) ?: [];
            if (!array_key_exists('parent_id', $v)) {
                $v['parent_id'] = '';
                DB::table('frontends')->where('id', $row->id)->update(['data_values' => json_encode($v)]);
            }
        }

        // Products: single category_id becomes a list of category ids.
        foreach (DB::table('frontends')->where('data_keys', 'products.element')->get() as $row) {
            $v = json_decode($row->data_values, true) ?: [];
            if (array_key_exists('category_ids', $v) || !array_key_exists('category_id', $v)) {
                continue;
            }
            $v['category_ids'] = $v['category_id'] !== '' && $v['category_id'] !== null ? [(string) $v['category_id']] : [];
            unset($v['category_id']);
            DB::table('frontends')->where('id', $row->id)->update(['data_values' => json_encode($v)]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('frontends')->where('data_keys', 'products.element')->get() as $row) {
            $v = json_decode($row->data_values, true) ?: [];
            if (array_key_exists('category_ids', $v)) {
                $v['category_id'] = $v['category_ids'][0] ?? '';
                unset($v['category_ids']);
                DB::table('frontends')->where('id', $row->id)->update(['data_values' => json_encode($v)]);
            }
        }
    }
};
