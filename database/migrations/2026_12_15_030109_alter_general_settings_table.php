<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: general_settings: base currency and default language
// Only adds columns and foreign keys; no existing column is removed or renamed.
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('general_settings', function (Blueprint $t) {
            $t->unsignedBigInteger('base_currency_id')->nullable();
            $t->string('default_locale', 5)->default('bn');
            $t->foreign('base_currency_id', 'general_settings_base_currency_id_fk')->references('id')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('general_settings', function (Blueprint $t) {
            $t->dropForeign('general_settings_base_currency_id_fk');
        });
        Schema::table('general_settings', function (Blueprint $t) {
            $t->dropColumn(['base_currency_id', 'default_locale']);
        });
    }
};
