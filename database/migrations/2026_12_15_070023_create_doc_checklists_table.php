<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B7: ব্যাংকে যাওয়া ডকুমেন্টের চেকলিস্ট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_checklists', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shipment_id')->nullable();
            $t->string('doc_type', 30)->nullable();
            $t->boolean('required')->default(false);
            $t->date('ready_on')->nullable();
            $t->unsignedBigInteger('attachment_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('shipment_id', 'doc_checklists_shipment_id_fk')->references('id')->on('shipments')->restrictOnDelete();
            $t->foreign('attachment_id', 'doc_checklists_attachment_id_fk')->references('id')->on('attachments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_checklists');
    }
};
