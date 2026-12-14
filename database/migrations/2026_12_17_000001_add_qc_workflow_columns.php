<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * QC & Compliance workflow (design 7.7). `status` stays the record status (Active / Inactive).
 *  - An inspection is recorded, then finished: finishing fixes its defects and works out pass or fail
 *    from the AQL plan. Who finished it and when is kept, with the inspector's summary.
 *  - A corrective action (CAPA) says the root cause as well as the action.
 *  - A lab test keeps the lab's report number and remarks.
 *  - Third-party inspection companies become a party type ('inspection').
 */
return new class extends Migration
{
    private array $types = ['customer', 'supplier', 'buyer', 'factory', 'forwarder', 'cnf', 'bank', 'lab', 'agent', 'hotel', 'transport'];

    public function up(): void
    {
        Schema::table('inspections', function (Blueprint $table) {
            $table->text('remarks')->nullable()->after('result');
            $table->unsignedBigInteger('finished_by')->nullable()->after('remarks');
            $table->timestamp('finished_at')->nullable()->after('finished_by');
            $table->index(['order_delivery_id', 'type']);
        });

        Schema::table('capas', function (Blueprint $table) {
            $table->text('root_cause')->nullable()->after('inspection_id');
        });

        Schema::table('lab_tests', function (Blueprint $table) {
            $table->string('report_no', 60)->nullable()->after('result');
            $table->text('remarks')->nullable()->after('report_no');
        });

        Schema::table('users', function (Blueprint $t) {
            $t->enum('type', [...$this->types, 'inspection'])->default('customer')->change();
        });
    }

    public function down(): void
    {
        Schema::table('inspections', function (Blueprint $table) {
            // The foreign key on order_delivery_id leans on the composite index; give it its own one first.
            if (! Schema::hasIndex('inspections', ['order_delivery_id'])) {
                $table->index('order_delivery_id');
            }
            $table->dropIndex(['order_delivery_id', 'type']);
            $table->dropColumn(['remarks', 'finished_by', 'finished_at']);
        });

        Schema::table('capas', function (Blueprint $table) {
            $table->dropColumn('root_cause');
        });

        Schema::table('lab_tests', function (Blueprint $table) {
            $table->dropColumn(['report_no', 'remarks']);
        });

        DB::table('users')->where('type', 'inspection')->update(['type' => 'supplier']);
        Schema::table('users', function (Blueprint $t) {
            $t->enum('type', $this->types)->default('customer')->change();
        });
    }
};
