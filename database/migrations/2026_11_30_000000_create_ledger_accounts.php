<?php

use App\Lib\ChartOfAccounts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 1 of docs/accounting-plan.md — the chart of accounts.
 *
 * Creates the table, seeds a standard trading-company chart, gives every
 * expense category its own account, and files the existing cash, bank and tax
 * holding accounts under it. Nothing that already exists is renamed or moved.
 */
return new class extends Migration
{
    private array $permissions = [
        'admin.ledger.index'   => 'Chart of Accounts List',
        'admin.ledger.store'   => 'Chart of Accounts Store',
        'admin.ledger.update'  => 'Chart of Accounts Update',
        'admin.ledger.destroy' => 'Chart of Accounts Destroy',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('ledger_accounts')) {
            Schema::create('ledger_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name');
                $table->enum('type', ['Asset', 'Liability', 'Equity', 'Income', 'Expense']);
                $table->string('subtype', 40)->nullable();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                // A group holds children and takes no entries of its own.
                $table->boolean('is_group')->default(false);
                // The journal engine looks these up by code, so they cannot go.
                $table->boolean('is_system')->default(false);
                $table->decimal('opening_balance', 20, 2)->default(0);
                $table->date('opening_date')->nullable();
                $table->string('note', 500)->nullable();
                $table->enum('status', ['Active', 'Inactive'])->default('Active');
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->timestamp('edit_at')->nullable();
                $table->timestamps();

                $table->index(['type', 'code']);
            });
        }

        if (Schema::hasTable('accounts') && !Schema::hasColumn('accounts', 'ledger_account_id')) {
            Schema::table('accounts', fn (Blueprint $t) => $t->unsignedBigInteger('ledger_account_id')->nullable()->index()->after('payment_method_id'));
        }

        if (Schema::hasTable('expense_categories') && !Schema::hasColumn('expense_categories', 'ledger_account_id')) {
            Schema::table('expense_categories', fn (Blueprint $t) => $t->unsignedBigInteger('ledger_account_id')->nullable()->index()->after('name'));
        }

        // Financial year runs January to December; the books open 1 Jan 2026.
        ChartOfAccounts::sync('2026-01-01');
        ChartOfAccounts::syncExpenseCategories();
        ChartOfAccounts::linkAccounts();

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Chart of Accounts', 'code' => $code]);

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

        foreach ([['accounts', 'ledger_account_id'], ['expense_categories', 'ledger_account_id']] as [$table, $column]) {
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($column));
            }
        }

        Schema::dropIfExists('ledger_accounts');
    }
};
