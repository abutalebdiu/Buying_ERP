<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: হোটেল, গাড়ি, খাবার: পরিমাণ ও কে দেবে
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_visit_expenses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('buyer_visit_id');
            $t->unsignedBigInteger('expense_category_id')->nullable();
            $t->unsignedBigInteger('vendor_id')->nullable();
            $t->date('spent_on')->nullable();
            $t->decimal('amount', 20, 4)->default(0);
            $t->foreignId('currency_id')->nullable()->constrained('currencies')->restrictOnDelete();
            $t->decimal('exchange_rate', 18, 6)->default(1);
            $t->decimal('base_amount', 20, 2)->default(0);
            $t->unsignedBigInteger('expense_id')->nullable();
            $t->timestamps();
            $t->foreign('buyer_visit_id', 'buyer_visit_expenses_buyer_visit_id_fk')->references('id')->on('buyer_visits')->cascadeOnDelete();
            $t->foreign('expense_category_id', 'buyer_visit_expenses_expense_category_id_fk')->references('id')->on('expense_categories')->restrictOnDelete();
            $t->foreign('vendor_id', 'buyer_visit_expenses_vendor_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('expense_id', 'buyer_visit_expenses_expense_id_fk')->references('id')->on('expenses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_visit_expenses');
    }
};
