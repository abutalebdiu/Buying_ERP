<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B6: AQL পরিকল্পনা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aql_plans', function (Blueprint $t) {
            $t->id();
            $t->string('name', 191)->nullable();
            $t->string('inspection_level', 30)->nullable();
            $t->decimal('aql_critical', 7, 4)->default(0);
            $t->decimal('aql_major', 7, 4)->default(0);
            $t->decimal('aql_minor', 7, 4)->default(0);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aql_plans');
    }
};
