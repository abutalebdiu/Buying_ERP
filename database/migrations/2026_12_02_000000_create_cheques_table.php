<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 4 of docs/service-and-banking-plan.md — a cheque on a money movement.
 *
 * One row per cheque, pointing at the payment that created it. A cheque changes
 * no balance: the money is on the books the day the payment is recorded, and
 * what the cheque records is whether the bank has seen it yet. That difference
 * is what Step 5's reconciliation exists to show.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Which payment methods can carry a cheque. Guessing from the name
        // would break the moment somebody renames or adds one.
        if (Schema::hasTable('payment_methods') && !Schema::hasColumn('payment_methods', 'accepts_cheque')) {
            Schema::table('payment_methods', function (Blueprint $table) {
                $table->boolean('accepts_cheque')->default(0)->after('name');
            });

            DB::table('payment_methods')->where('name', 'Bank')->update(['accepts_cheque' => 1]);
        }

        if (Schema::hasTable('cheques')) {
            return;
        }

        Schema::create('cheques', function (Blueprint $table) {
            $table->id();

            $table->string('cheque_no', 60);
            $table->date('cheque_date');
            $table->string('bank_name', 120)->nullable();

            // 'in'  — somebody handed us a cheque
            // 'out' — we wrote one
            $table->enum('direction', ['in', 'out'])->default('in');
            $table->decimal('amount', 20, 2)->default(0);

            // The account it will clear through.
            $table->unsignedBigInteger('account_id')->nullable();

            // Who it is with. `party_type` is the word the screens use —
            // customer, supplier or employee — not a model class.
            $table->string('party_type', 20)->nullable();
            $table->unsignedBigInteger('party_id')->nullable();

            // The payment it belongs to, named the way the cash book names it.
            $table->unsignedInteger('module_id');
            $table->unsignedBigInteger('module_invoice_id');
            $table->unsignedBigInteger('transaction_history_id')->nullable();

            $table->enum('status', ['Pending', 'Deposited', 'Cleared', 'Bounced', 'Cancelled'])->default('Pending');
            $table->timestamp('deposited_at')->nullable();
            $table->timestamp('cleared_at')->nullable();
            $table->timestamp('bounced_at')->nullable();

            // Set when a cheque bounced but its payment could not be undone
            // automatically; the register lists these until they are dealt with.
            $table->boolean('awaiting_reversal')->default(0);

            $table->string('note', 500)->nullable();

            $table->unsignedBigInteger('entry_id')->nullable();
            $table->unsignedBigInteger('edit_id')->nullable();
            $table->timestamp('edit_at')->nullable();
            $table->unsignedBigInteger('deleted_id')->nullable();
            $table->softDeletes();
            $table->timestamps();

            // One cheque per payment: the capture upserts on these three.
            $table->unique(['module_id', 'module_invoice_id', 'deleted_at'], 'cheques_payment_unique');
            $table->index(['status', 'cheque_date']);
            $table->index(['account_id', 'status']);
            $table->index(['party_type', 'party_id']);
            $table->index('cheque_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheques');

        if (Schema::hasTable('payment_methods') && Schema::hasColumn('payment_methods', 'accepts_cheque')) {
            Schema::table('payment_methods', fn (Blueprint $table) => $table->dropColumn('accepts_cheque'));
        }
    }
};
