<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: আগের রিভিশনের ছবি
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_sheet_revisions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cost_sheet_id');
            $t->integer('revision')->nullable();
            $t->json('snapshot')->nullable();
            $t->string('reason', 191)->nullable();
            $t->timestamps();
            $t->foreign('cost_sheet_id', 'cost_sheet_revisions_cost_sheet_id_fk')->references('id')->on('cost_sheets')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_sheet_revisions');
    }
};
