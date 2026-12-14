<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: ডিসক্রিপেন্সি ও সমাধান
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discrepancies', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lc_document_submission_id');
            $t->text('description')->nullable();
            $t->decimal('fee', 20, 4)->default(0);
            $t->date('resolved_on')->nullable();
            $t->timestamps();
            $t->foreign('lc_document_submission_id', 'discrepancies_lc_document_submission_id_fk')->references('id')->on('lc_document_submissions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discrepancies');
    }
};
