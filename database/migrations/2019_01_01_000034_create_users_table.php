<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `users` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            return;
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->nullable();
            $table->string('company_name', 255)->nullable();
            $table->string('short_company_name', 100)->nullable();
            $table->string('email', 255)->nullable();
            $table->enum('type', ['customer','supplier'])->default('customer');
            $table->enum('subscribe', ['yes','no'])->nullable()->default('No');
            $table->enum('term', ['monthly','yearly','na'])->nullable()->default('NA');
            $table->double('amount')->nullable();
            $table->double('opening')->nullable();
            $table->double('opening_due')->nullable()->default(0);
            $table->enum('opening_due_status', ['paid','unpaid'])->default('Unpaid');
            $table->string('image', 255)->nullable();
            $table->string('mobile', 40)->nullable();
            $table->string('avatar', 255)->nullable();
            $table->text('address')->nullable();
            $table->boolean('status')->default(1);
            $table->string('ban_reason', 255)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 255);
            $table->string('remember_token', 100)->nullable();
            $table->string('theme_color', 16)->nullable();
            $table->string('theme_mode', 12)->nullable();
            $table->timestamps();
            $table->index(['type', 'status'], 'users_type_status_index');
        });
        DB::statement('ALTER TABLE `users` MODIFY `amount` DOUBLE(30,2) NULL');
        DB::statement('ALTER TABLE `users` MODIFY `opening` DOUBLE(30,2) NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
