<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: ট্রিমস/অ্যাকসেসরিজ অনুমোদন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trims_approvals', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->date('submitted_on')->nullable();
            $t->string('result', 30)->nullable();
            $t->date('result_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('style_id', 'trims_approvals_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('product_id', 'trims_approvals_product_id_fk')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trims_approvals');
    }
};
