<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: PO-GRN-বিল তিন-দিক মিল
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_matches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('purchase_id')->nullable();
            $t->unsignedBigInteger('grn_id')->nullable();
            $t->string('bill_no', 191)->nullable();
            $t->decimal('bill_amount', 20, 4)->default(0);
            $t->decimal('difference', 20, 4)->default(0);
            $t->unsignedBigInteger('matched_by')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('purchase_id', 'invoice_matches_purchase_id_fk')->references('id')->on('purchses')->restrictOnDelete();
            $t->foreign('grn_id', 'invoice_matches_grn_id_fk')->references('id')->on('grns')->restrictOnDelete();
            $t->foreign('matched_by', 'invoice_matches_matched_by_fk')->references('id')->on('admins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_matches');
    }
};
