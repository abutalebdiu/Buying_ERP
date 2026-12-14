<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: বায়ারের মন্তব্য ও ফল
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_comments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sample_id');
            $t->date('commented_on')->nullable();
            $t->text('comment')->nullable();
            $t->string('result', 30)->nullable();
            $t->timestamps();
            $t->foreign('sample_id', 'sample_comments_sample_id_fk')->references('id')->on('samples')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_comments');
    }
};
