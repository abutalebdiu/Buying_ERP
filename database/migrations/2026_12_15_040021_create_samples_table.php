<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: স্যাম্পল অনুরোধ থেকে অনুমোদন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('samples', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30); $t->unique('code', 'samples_code_unique');
            $t->unsignedBigInteger('style_id')->nullable();
            $t->unsignedBigInteger('sample_type_id')->nullable();
            $t->unsignedBigInteger('factory_id')->nullable();
            $t->decimal('qty', 18, 3)->default(0);
            $t->date('required_on')->nullable();
            $t->date('sent_on')->nullable();
            $t->string('courier', 191)->nullable();
            $t->string('awb_no', 191)->nullable();
            $t->unsignedBigInteger('merchandiser_id')->nullable();
            $t->string('result', 30)->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('style_id', 'samples_style_id_fk')->references('id')->on('styles')->restrictOnDelete();
            $t->foreign('sample_type_id', 'samples_sample_type_id_fk')->references('id')->on('sample_types')->restrictOnDelete();
            $t->foreign('factory_id', 'samples_factory_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('merchandiser_id', 'samples_merchandiser_id_fk')->references('id')->on('employees')->restrictOnDelete();
            $t->index(['style_id', 'status'], 'samples_style_id_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('samples');
    }
};
