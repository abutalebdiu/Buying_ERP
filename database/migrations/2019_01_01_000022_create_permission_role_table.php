<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `permission_role` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permission_role')) {
            return;
        }

        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
    }
};
