<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step 5 of docs/service-and-banking-plan.md — bank reconciliation.
 *
 * One row per account and statement date. Each cash book row the statement
 * showed is ticked off against it, and closing the reconciliation freezes those
 * rows: a reconciled entry cannot be edited or deleted, the same way a closed
 * financial year works.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bank_reconciliations')) {
            Schema::create('bank_reconciliations', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('account_id');
                $table->date('statement_date');

                // What the bank's statement says the account holds on that day.
                $table->decimal('statement_balance', 20, 2)->default(0);

                // Frozen at the moment of closing, so a later movement dated
                // earlier cannot silently change what was agreed.
                $table->decimal('books_balance', 20, 2)->nullable();
                $table->decimal('unpresented', 20, 2)->nullable();

                $table->timestamp('closed_at')->nullable();
                $table->unsignedBigInteger('closed_by')->nullable();
                $table->string('note', 500)->nullable();

                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->timestamp('edit_at')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->index(['account_id', 'statement_date']);
                $table->index('closed_at');
            });
        }

        if (Schema::hasTable('transaction_histories') && !Schema::hasColumn('transaction_histories', 'reconciliation_id')) {
            Schema::table('transaction_histories', function (Blueprint $table) {
                $table->unsignedBigInteger('reconciliation_id')->nullable()->after('account_id');
                $table->timestamp('reconciled_at')->nullable()->after('reconciliation_id');
                $table->index('reconciliation_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transaction_histories') && Schema::hasColumn('transaction_histories', 'reconciliation_id')) {
            Schema::table('transaction_histories', function (Blueprint $table) {
                $table->dropIndex(['reconciliation_id']);
                $table->dropColumn(['reconciliation_id', 'reconciled_at']);
            });
        }

        Schema::dropIfExists('bank_reconciliations');
    }
};
