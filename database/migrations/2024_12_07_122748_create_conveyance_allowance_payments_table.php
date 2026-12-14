<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('conveyance_allowance_payments', function (Blueprint $table) {
            $table->id();
            $table->integer('conveyance_allowance_id')->unsigned();
            $table->date('date')->nullable();
            $table->integer('year')->nullable();
            $table->integer('employee_id')->unsigned();
            $table->integer('month_id')->unsigned();
            $table->double('amount')->nullable();
            $table->integer('payment_method_id')->unsigned();
            $table->integer('account_id')->unsigned();
            $table->integer('entry_id')->unsigned();
            $table->integer('edit_id')->nullable();
            $table->timestamp('edit_at')->nullable();
            $table->integer('deleted_id')->nullable();
            $table->enum('status',['Pending','Paid','Unpaid','Deleted'])->default('Paid');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conveyance_allowance_payments');
    }
};
