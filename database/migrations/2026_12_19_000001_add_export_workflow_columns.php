<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Export documents, EXP & customs (design 7.9, Decisions Master D07, D09).
 *
 * A shipment moves from draft to shipped (or cancelled); once shipped its lines and packing are
 * fixed and the EXP clock runs from the bill of lading date. A commercial invoice moves from draft
 * to final; only a final invoice takes an EXP form. A proforma invoice gets a validity date; the
 * document checklist gets one row per document type and shipment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('stage', 30)->default('draft')->after('status');
            $table->text('remarks')->nullable()->after('stage');
            $table->unsignedBigInteger('shipped_by')->nullable()->after('remarks');
            $table->timestamp('shipped_at')->nullable()->after('shipped_by');
            $table->text('cancel_reason')->nullable()->after('shipped_at');
            $table->index('stage', 'shipments_stage_index');
        });

        Schema::table('commercial_invoices', function (Blueprint $table) {
            $table->string('stage', 30)->default('draft')->after('status');
            $table->text('remarks')->nullable()->after('stage');
            $table->unsignedBigInteger('finalized_by')->nullable()->after('remarks');
            $table->timestamp('finalized_at')->nullable()->after('finalized_by');
        });

        Schema::table('proforma_invoices', function (Blueprint $table) {
            $table->date('valid_until')->nullable()->after('pi_date');
            $table->text('remarks')->nullable()->after('payment_term_id');
        });

        Schema::table('sales_contracts', fn (Blueprint $table) => $table->text('remarks')->nullable()->after('expires_on'));
        Schema::table('packing_lists', fn (Blueprint $table) => $table->text('remarks')->nullable()->after('cbm'));
        Schema::table('exp_forms', fn (Blueprint $table) => $table->text('remarks')->nullable()->after('repatriation_due_on'));
        Schema::table('doc_checklists', function (Blueprint $table) {
            $table->string('remarks', 191)->nullable()->after('attachment_id');
            $table->unique(['shipment_id', 'doc_type'], 'doc_checklists_shipment_doc_unique');
        });

        Schema::table('shipments', fn (Blueprint $table) => $table->foreign('shipped_by', 'shipments_shipped_by_fk')->references('id')->on('admins'));
        Schema::table('commercial_invoices', fn (Blueprint $table) => $table->foreign('finalized_by', 'commercial_invoices_finalized_by_fk')->references('id')->on('admins'));
    }

    public function down(): void
    {
        Schema::table('commercial_invoices', fn (Blueprint $table) => $table->dropForeign('commercial_invoices_finalized_by_fk'));
        Schema::table('shipments', fn (Blueprint $table) => $table->dropForeign('shipments_shipped_by_fk'));

        // The unique key also serves the shipment_id foreign key: give that key its own index back first.
        if (! Schema::hasIndex('doc_checklists', 'doc_checklists_shipment_id_fk')) {
            Schema::table('doc_checklists', fn (Blueprint $table) => $table->index('shipment_id', 'doc_checklists_shipment_id_fk'));
        }
        Schema::table('doc_checklists', function (Blueprint $table) {
            $table->dropUnique('doc_checklists_shipment_doc_unique');
            $table->dropColumn('remarks');
        });
        foreach (['exp_forms', 'packing_lists', 'sales_contracts'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('remarks'));
        }
        Schema::table('proforma_invoices', fn (Blueprint $table) => $table->dropColumn(['valid_until', 'remarks']));
        Schema::table('commercial_invoices', fn (Blueprint $table) => $table->dropColumn(['stage', 'remarks', 'finalized_by', 'finalized_at']));
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropIndex('shipments_stage_index');
            $table->dropColumn(['stage', 'remarks', 'shipped_by', 'shipped_at', 'cancel_reason']);
        });
    }
};
