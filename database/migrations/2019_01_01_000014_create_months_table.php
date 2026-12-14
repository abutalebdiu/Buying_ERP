<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `months` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('months')) {
            return;
        }

        Schema::create('months', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('name_ban', 255)->nullable();
            $table->integer('number')->nullable();
            $table->enum('status', ['active','inactive'])->default('Active');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('months');
    }
};
