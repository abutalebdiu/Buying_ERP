<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `requisitions` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('requisitions')) {
            return;
        }

        Schema::create('requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('ruid', 255)->nullable();
            $table->date('date')->nullable();
            $table->unsignedInteger('employee_id')->nullable();
            $table->double('total_qty')->nullable();
            $table->text('media')->nullable();
            $table->string('attachment', 255)->nullable();
            $table->unsignedInteger('entry_id')->nullable();
            $table->unsignedInteger('edit_id')->nullable();
            $table->timestamp('edit_at')->nullable();
            $table->integer('deleted_id')->nullable();
            $table->integer('approved_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->enum('status', ['pending','active','inactive','deleted'])->default('Active');
            $table->enum('approval_status', ['pending','approved','rejected'])->default('Approved');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index('employee_id', 'requisitions_employee_id_index');
            $table->index(['status', 'date'], 'requisitions_status_date_index');
            $table->index(['approval_status', 'employee_id'], 'requisitions_approval_employee_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requisitions');
    }
};
