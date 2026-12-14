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
        Schema::create('conveyance_allowances', function (Blueprint $table) {
            $table->id();
            $table->date('date')->nullable();
            $table->integer('year')->nullable();
            $table->integer('employee_id')->unsigned();
            $table->integer('month_id')->unsigned();
            $table->integer('year_id')->unsigned();
            $table->double('amount')->default('0.00');
            $table->text('note')->nullable();
            $table->integer('entry_id')->nullable();
            $table->integer('edit_id')->nullable();
            $table->timestamp('edit_at')->nullable();
            $table->integer('deleted_id')->nullable();
            $table->enum('status',['Pending','Unpaid','Paid','Partial'])->default('Unpaid');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conveyance_allowances');
    }
};
