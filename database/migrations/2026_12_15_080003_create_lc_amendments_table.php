<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: LC সংশোধন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lc_amendments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('lc_id');
            $t->integer('amend_no')->nullable();
            $t->date('amended_on')->nullable();
            $t->decimal('new_amount', 20, 4)->default(0);
            $t->date('new_expires_on')->nullable();
            $t->date('new_last_ship_on')->nullable();
            $t->text('changes')->nullable();
            $t->timestamps();
            $t->foreign('lc_id', 'lc_amendments_lc_id_fk')->references('id')->on('lcs')->cascadeOnDelete();
            $t->unique(['lc_id', 'amend_no'], 'lc_amendments_lc_id_amend_no_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lc_amendments');
    }
};
