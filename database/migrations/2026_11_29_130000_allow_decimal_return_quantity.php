<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders accept fractional quantities, so a return has to as well: an integer
 * column silently rounded 2.5 returned units.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('order_return_details', 'qty')) {
            Schema::table('order_return_details', fn (Blueprint $table) => $table->double('qty')->nullable()->change());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_return_details', 'qty')) {
            Schema::table('order_return_details', fn (Blueprint $table) => $table->integer('qty')->nullable()->change());
        }
    }
};
