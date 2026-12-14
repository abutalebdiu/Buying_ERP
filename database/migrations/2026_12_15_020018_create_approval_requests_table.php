<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B2: একটা ডকুমেন্টের চলমান অনুমোদন
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_requests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('approval_workflow_id')->nullable();
            $t->string('approvable_type', 191)->nullable();
            $t->unsignedBigInteger('approvable_id')->nullable();
            $t->integer('current_step')->nullable();
            $t->decimal('amount', 20, 2)->default(0);
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->dateTime('decided_at')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('approval_workflow_id', 'approval_requests_approval_workflow_id_fk')->references('id')->on('approval_workflows')->restrictOnDelete();
            $t->foreign('requested_by', 'approval_requests_requested_by_fk')->references('id')->on('admins')->restrictOnDelete();
            $t->index(['approvable_type', 'approvable_id'], 'approval_requests_approvable_type_approvable_id_idx');
            $t->index('status', 'approval_requests_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
    }
};
