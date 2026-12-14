<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `general_settings` existed only in the running database.
 *
 * Read back out of the live schema so a fresh `php artisan migrate` builds the
 * same table the application has been using, rather than one written from
 * memory. Guarded by hasTable() so it is a no-op on the server it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('general_settings')) {
            return;
        }

        Schema::create('general_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name', 40)->nullable();
            $table->string('theme_color', 16)->default('#3461ff');
            $table->string('theme_mode', 12)->default('light');
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('cur_text', 40)->nullable();
            $table->string('cur_sym', 40)->nullable();
            $table->string('email_from', 40)->nullable();
            $table->text('email_template')->nullable();
            $table->string('sms_body', 255)->nullable();
            $table->string('sms_from', 255)->nullable();
            $table->text('mail_config')->nullable();
            $table->text('sms_config')->nullable();
            $table->text('global_shortcodes')->nullable();
            $table->boolean('ev')->default(0);
            $table->boolean('en')->default(0);
            $table->boolean('sv')->default(0);
            $table->boolean('sn')->default(0);
            $table->boolean('force_ssl')->default(0);
            $table->boolean('maintenance_mode')->default(0);
            $table->boolean('secure_password')->default(0);
            $table->boolean('agree')->default(0);
            $table->boolean('multi_language')->default(1);
            $table->boolean('registration')->default(0);
            $table->decimal('pf_rate', 5, 2)->default(8.00);
            $table->decimal('pf_employer_rate', 5, 2)->default(8.00);
            $table->string('pf_basis', 12)->default('basic');
            $table->unsignedSmallInteger('pf_eligibility_months')->default(12);
            $table->decimal('pf_profit_rate', 5, 2)->default(0.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('general_settings');
    }
};
