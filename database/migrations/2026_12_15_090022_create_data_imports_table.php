<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B9: পুরনো ডাটা আমদানির লগ
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_imports', function (Blueprint $t) {
            $t->id();
            $t->string('type', 30)->nullable();
            $t->string('file_path', 191)->nullable();
            $t->integer('rows_total')->nullable();
            $t->integer('rows_ok')->nullable();
            $t->json('errors')->nullable();
            $t->unsignedBigInteger('imported_by')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('imported_by', 'data_imports_imported_by_fk')->references('id')->on('admins')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_imports');
    }
};
