<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 7 of docs/accounting-plan.md — fixed assets and depreciation.
 *
 * The `assets` table was a plain list with a title and a price. It needs to
 * say where it sits in the chart, how it loses value, and how much it has lost
 * so far, before the balance sheet can be honest about it.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.reports.inventoryvalue'  => 'Inventory Valuation Report',
        'admin.depreciation.index'      => 'Depreciation List',
        'admin.depreciation.run'        => 'Depreciation Run',
        'admin.depreciation.dispose'    => 'Asset Disposal',
    ];

    private array $columns = [
        'ledger_account_id'        => 'unsignedBigInteger',
        'depreciation_method'      => 'enum',
        'rate'                     => 'decimal',
        'useful_life'              => 'unsignedInteger',
        'salvage_value'            => 'decimal',
        'accumulated_depreciation' => 'decimal',
        'depreciated_to'           => 'date',
        'disposed_at'              => 'date',
        'disposal_amount'          => 'decimal',
    ];

    public function up(): void
    {
        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                if (!Schema::hasColumn('assets', 'ledger_account_id')) {
                    $table->unsignedBigInteger('ledger_account_id')->nullable()->index()->after('price');
                }
                if (!Schema::hasColumn('assets', 'depreciation_method')) {
                    $table->enum('depreciation_method', ['None', 'Straight Line', 'Reducing Balance'])
                        ->default('None')->after('ledger_account_id');
                }
                if (!Schema::hasColumn('assets', 'rate')) {
                    // Per cent a year, for reducing balance.
                    $table->decimal('rate', 8, 2)->default(0)->after('depreciation_method');
                }
                if (!Schema::hasColumn('assets', 'useful_life')) {
                    // Years, for straight line.
                    $table->unsignedInteger('useful_life')->nullable()->after('rate');
                }
                if (!Schema::hasColumn('assets', 'salvage_value')) {
                    $table->decimal('salvage_value', 20, 2)->default(0)->after('useful_life');
                }
                if (!Schema::hasColumn('assets', 'accumulated_depreciation')) {
                    $table->decimal('accumulated_depreciation', 20, 2)->default(0)->after('salvage_value');
                }
                if (!Schema::hasColumn('assets', 'depreciated_to')) {
                    // The last day already charged, so a run cannot repeat it.
                    $table->date('depreciated_to')->nullable()->after('accumulated_depreciation');
                }
                if (!Schema::hasColumn('assets', 'disposed_at')) {
                    $table->date('disposed_at')->nullable()->after('depreciated_to');
                }
                if (!Schema::hasColumn('assets', 'disposal_amount')) {
                    $table->decimal('disposal_amount', 20, 2)->nullable()->after('disposed_at');
                }
            });
        }

        if (!Schema::hasTable('depreciation_runs')) {
            Schema::create('depreciation_runs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('asset_id')->index();
                $table->date('from_date');
                $table->date('to_date');
                $table->decimal('amount', 20, 2);
                $table->string('note', 255)->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->timestamps();

                // One charge per asset per period, so a run cannot double up.
                $table->unique(['asset_id', 'to_date'], 'depreciation_once');
            });
        }

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Fixed Assets', 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        Schema::dropIfExists('depreciation_runs');

        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                foreach (array_keys($this->columns) as $column) {
                    if (Schema::hasColumn('assets', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
