<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `customer_due_payments` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_due_payments')) {
            return;
        }

        Schema::create('customer_due_payments', function (Blueprint $table) {
            $table->id();
            $table->string('tnx_no', 255)->nullable();
            $table->date('date')->nullable();
            $table->integer('year')->nullable();
            $table->unsignedInteger('customer_id');
            $table->unsignedInteger('payment_method_id');
            $table->unsignedInteger('account_id');
            $table->double('amount')->nullable();
            $table->double('less_amount')->nullable();
            $table->double('total_amount')->nullable();
            $table->text('note')->nullable();
            $table->integer('entry_id')->nullable();
            $table->integer('edit_id')->nullable();
            $table->timestamp('edit_at')->nullable();
            $table->integer('deleted_id')->nullable();
            $table->enum('status', ['pending','paid','unpaid','deleted'])->default('Paid');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index('account_id', 'customer_due_payments_account_id_index');
            $table->index('customer_id', 'customer_due_payments_customer_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_due_payments');
    }
};
