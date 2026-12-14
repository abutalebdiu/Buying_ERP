<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `requisition_details` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('requisition_details')) {
            return;
        }

        Schema::create('requisition_details', function (Blueprint $table) {
            $table->id();
            $table->integer('requisition_id')->nullable();
            $table->integer('product_id')->nullable();
            $table->double('qty')->nullable();
            $table->integer('entry_id')->nullable();
            $table->integer('edit_id')->nullable();
            $table->timestamp('edit_at')->nullable();
            $table->integer('deleted_id')->nullable();
            $table->enum('status', ['pending','active','inactive','deleted'])->default('Active');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index('requisition_id', 'requisition_details_requisition_id_index');
            $table->index('product_id', 'requisition_details_product_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requisition_details');
    }
};
