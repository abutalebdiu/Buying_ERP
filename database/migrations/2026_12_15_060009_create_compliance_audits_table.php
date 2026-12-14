<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: সামাজিক/টেকনিক্যাল অডিট
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_audits', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->string('audit_type', 30)->nullable();
            $t->string('auditor', 191)->nullable();
            $t->date('audited_on')->nullable();
            $t->string('result', 30)->nullable();
            $t->date('valid_until')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('factory_id', 'compliance_audits_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->index('valid_until', 'compliance_audits_valid_until_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_audits');
    }
};
