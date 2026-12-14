<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: সম্পদ মেরামত
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_maintenances', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('asset_id')->nullable();
            $t->unsignedBigInteger('vendor_id')->nullable();
            $t->date('serviced_on')->nullable();
            $t->decimal('cost', 20, 2)->default(0);
            $t->date('next_due_on')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('asset_id', 'asset_maintenances_asset_id_fk')->references('id')->on('assets')->restrictOnDelete();
            $t->foreign('vendor_id', 'asset_maintenances_vendor_id_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_maintenances');
    }
};
