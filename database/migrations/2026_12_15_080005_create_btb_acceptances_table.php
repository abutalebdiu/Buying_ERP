<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B8: BTB ডকুমেন্ট গ্রহণ ও পরিশোধের তারিখ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('btb_acceptances', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('btb_lc_id');
            $t->date('docs_received_on')->nullable();
            $t->date('accepted_on')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->date('maturity_on')->nullable();
            $t->date('paid_on')->nullable();
            $t->timestamps();
            $t->foreign('btb_lc_id', 'btb_acceptances_btb_lc_id_fk')->references('id')->on('btb_lcs')->cascadeOnDelete();
            $t->index('maturity_on', 'btb_acceptances_maturity_on_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('btb_acceptances');
    }
};
