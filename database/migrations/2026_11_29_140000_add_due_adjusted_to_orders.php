<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The share of a customer's due payments and settlements that covers each order,
 * as worked out by App\Lib\CustomerBalance.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'due_adjusted')) {
            Schema::table('orders', fn (Blueprint $table) => $table->double('due_adjusted')->default(0)->after('order_due'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'due_adjusted')) {
            Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('due_adjusted'));
        }
    }
};
