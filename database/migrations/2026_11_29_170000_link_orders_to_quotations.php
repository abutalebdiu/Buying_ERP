<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Remembers which quotation a sale order was created from. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'quotation_id')) {
            Schema::table('orders', fn (Blueprint $table) => $table->unsignedBigInteger('quotation_id')->nullable()->index());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'quotation_id')) {
            Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('quotation_id'));
        }
    }
};
