<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Sourcing workflow (design 7.6). The design keeps `status` as the record status (Active / Inactive),
 * like every other table. These columns carry the business steps:
 *  - a comparative statement is approved by someone other than the person who made it;
 *  - a factory PO moves draft -> issued -> closed, or is cancelled, and its lines are fixed once issued.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comparative_statements', function (Blueprint $table) {
            $table->unsignedBigInteger('approved_by')->nullable()->after('reason');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        Schema::table('factory_pos', function (Blueprint $table) {
            $table->string('stage', 20)->default('draft')->after('ship_on');
            $table->unsignedBigInteger('issued_by')->nullable()->after('stage');
            $table->timestamp('issued_at')->nullable()->after('issued_by');
            $table->unsignedBigInteger('rfq_quote_id')->nullable()->after('factory_id');
            $table->index(['order_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::table('factory_pos', function (Blueprint $table) {
            $table->dropIndex(['order_id', 'stage']);
            $table->dropColumn(['stage', 'issued_by', 'issued_at', 'rfq_quote_id']);
        });

        Schema::table('comparative_statements', function (Blueprint $table) {
            $table->dropColumn(['approved_by', 'approved_at']);
        });
    }
};
