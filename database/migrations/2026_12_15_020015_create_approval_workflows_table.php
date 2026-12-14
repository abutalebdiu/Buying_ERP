<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: কোন ডকুমেন্টে কয় ধাপের অনুমোদন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_workflows', function (Blueprint $t) {
            $t->id();
            $t->string('doc_type', 30)->nullable();
            $t->string('name', 191)->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->decimal('min_amount', 20, 2)->default(0);
            $t->decimal('max_amount', 20, 2)->default(0);
            $t->boolean('is_active')->default(false);
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('branch_id', 'approval_workflows_branch_id_fk')->references('id')->on('branches')->restrictOnDelete();
            $t->index('doc_type', 'approval_workflows_doc_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_workflows');
    }
};
