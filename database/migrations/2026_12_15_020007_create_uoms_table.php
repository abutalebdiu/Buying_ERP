<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: পরিমাপের একক: pcs, dz, yds, kg, ctn
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uoms', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'uoms_code_unique');
            $t->string('name', 191)->nullable();
            $t->unsignedBigInteger('base_uom_id')->nullable();
            $t->decimal('factor', 18, 6)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('base_uom_id', 'uoms_base_uom_id_fk')->references('id')->on('uoms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uoms');
    }
};
