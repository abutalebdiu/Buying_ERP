<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `support_messages` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_messages')) {
            return;
        }

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('support_ticket_id')->default(0);
            $table->unsignedInteger('admin_id')->default(0);
            $table->longText('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
    }
};
