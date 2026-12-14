<?php

use App\Lib\ChartOfAccounts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 3 of docs/accounting-plan.md — the double-entry journal.
 *
 * Two tables and nothing else: an entry, and its lines. Every entry must have
 * debits equal to credits, which `App\Lib\Journal` refuses to break.
 *
 * Writing a manual entry is kept to the Admin role (Step 0 Q7 — "Admin and
 * Accounts", both of which sit in role 1 today). Reading the journal is open to
 * whoever the roles already allow.
 */
return new class extends Migration
{
    /** Open to any role that is granted them. */
    private array $readPermissions = [
        'admin.journal.index' => 'Journal List',
        'admin.journal.show'  => 'Journal Entry View',
    ];

    /** Admin role only — these write the books by hand. */
    private array $writePermissions = [
        'admin.journal.create'  => 'Manual Journal Entry Form',
        'admin.journal.store'   => 'Manual Journal Entry Store',
        'admin.journal.reverse' => 'Journal Entry Reverse',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('journal_entries')) {
            Schema::create('journal_entries', function (Blueprint $table) {
                $table->id();
                // Numbered from its own id right after the insert, the way
                // tnx_no is everywhere else, so it is briefly null.
                $table->string('entry_no', 30)->nullable()->unique();
                $table->date('date');
                $table->unsignedBigInteger('financial_year_id')->nullable()->index();

                // What produced this entry. 'manual' for a hand-written one;
                // otherwise a kind plus the row it came from, e.g.
                // ('cash', 1211) or ('order.invoice', 7).
                $table->string('source_type', 60)->index();
                $table->unsignedBigInteger('source_id')->nullable();
                // The cash book module, when the entry came from one.
                $table->unsignedInteger('module_id')->nullable()->index();

                $table->string('narration', 255)->nullable();
                $table->boolean('is_manual')->default(false);

                // Posted — live. Reversed — cancelled by the entry that points
                // at it. Reversal — the entry that did the cancelling.
                $table->enum('status', ['Posted', 'Reversed', 'Reversal'])->default('Posted');
                $table->unsignedBigInteger('reverses_entry_id')->nullable()->index();

                $table->decimal('total', 20, 2)->default(0);
                $table->unsignedBigInteger('posted_by')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->timestamp('edit_at')->nullable();
                $table->timestamps();

                // How the engine finds the live entry for a source row.
                $table->index(['source_type', 'source_id', 'status'], 'journal_source_idx');
                $table->index(['date', 'id']);
            });
        }

        if (!Schema::hasTable('journal_lines')) {
            Schema::create('journal_lines', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('journal_entry_id')->index();
                $table->unsignedBigInteger('ledger_account_id')->index();
                $table->decimal('debit', 20, 2)->default(0);
                $table->decimal('credit', 20, 2)->default(0);
                // Who the line is about, when it is about somebody.
                $table->string('party_type', 20)->nullable();
                $table->unsignedBigInteger('party_id')->nullable();
                $table->string('note', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->timestamps();

                $table->index(['party_type', 'party_id']);
            });
        }

        // Service bills are deliberately not part of the customer due, so they
        // need a receivable of their own.
        ChartOfAccounts::sync('2026-01-01');

        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $this->grant($this->readPermissions, DB::table('roles')->pluck('id')->all());

        // Role 1 is Admin, which is where the accounts people sit.
        $adminRole = DB::table('admins')->where('id', 1)->value('role_id') ?: 1;
        $this->grant($this->writePermissions, [$adminRole]);

        Cache::flush();
    }

    private function grant(array $permissions, array $roles): void
    {
        foreach ($permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Journal', 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $codes = array_merge(array_keys($this->readPermissions), array_keys($this->writePermissions));
            $ids   = DB::table('permissions')->whereIn('code', $codes)->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
    }
};
