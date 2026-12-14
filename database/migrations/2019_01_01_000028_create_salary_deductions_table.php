<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `salary_deductions` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('salary_deductions')) {
            return;
        }

        Schema::create('salary_deductions', function (Blueprint $table) {
            $table->id();
            $table->date('date')->nullable();
            $table->integer('year')->nullable();
            $table->unsignedInteger('employee_id');
            $table->unsignedInteger('month_id');
            $table->unsignedInteger('year_id');
            $table->double('amount')->nullable();
            $table->text('note')->nullable();
            $table->integer('entry_id')->nullable();
            $table->integer('edit_id')->nullable();
            $table->timestamp('edit_at')->nullable();
            $table->integer('deleted_id')->nullable();
            $table->enum('status', ['pending','active','inactive','deleted'])->default('Active');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_deductions');
    }
};
