<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `departments` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('departments')) {
            return;
        }

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->nullable();
            $table->string('name_bn', 255)->nullable();
            $table->string('title', 255)->nullable();
            $table->string('title_bn', 255)->nullable();
            $table->longText('description')->nullable();
            $table->longText('description_bn')->nullable();
            $table->longText('full_description')->nullable();
            $table->longText('full_description_bn')->nullable();
            $table->integer('position')->default(1);
            $table->string('image', 255)->nullable();
            $table->enum('status', ['active','inactive'])->default('Active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
