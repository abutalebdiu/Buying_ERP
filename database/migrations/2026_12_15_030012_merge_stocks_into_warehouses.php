<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// B3: one warehouse list. Rows of `stocks` are copied into `warehouses` (legacy_stock_id keeps
// the link) and product_stocks gets warehouse_id. `stocks` and product_stocks.stock_id stay
// until the code moves to warehouses; they are dropped in B10.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $t) {
            $t->string('code', 30)->nullable()->unique('warehouses_code_unique');
            $t->string('type', 30)->default('office');
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('legacy_stock_id')->nullable()->unique('warehouses_legacy_stock_id_unique');
            $t->foreign('branch_id', 'warehouses_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
        });

        Schema::table('product_stocks', function (Blueprint $t) {
            $t->unsignedBigInteger('warehouse_id')->nullable()->after('stock_id');
            $t->foreign('warehouse_id', 'product_stocks_warehouse_id_fk')->references('id')->on('warehouses')->restrictOnDelete();
        });

        foreach (DB::table('stocks')->orderBy('id')->get() as $s) {
            $id = DB::table('warehouses')->insertGetId([
                'name' => $s->name,
                'address' => $s->address,
                'status' => $s->status,
                'legacy_stock_id' => $s->id,
                'created_at' => $s->created_at,
                'updated_at' => $s->updated_at,
            ]);
            DB::table('product_stocks')->where('stock_id', $s->id)->update(['warehouse_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('product_stocks', function (Blueprint $t) {
            $t->dropForeign('product_stocks_warehouse_id_fk');
            $t->dropColumn('warehouse_id');
        });
        DB::table('warehouses')->whereNotNull('legacy_stock_id')->delete();
        Schema::table('warehouses', function (Blueprint $t) {
            $t->dropForeign('warehouses_branch_id_fk');
            $t->dropUnique('warehouses_code_unique');
            $t->dropUnique('warehouses_legacy_stock_id_unique');
            $t->dropColumn(['code', 'type', 'branch_id', 'legacy_stock_id']);
        });
    }
};
