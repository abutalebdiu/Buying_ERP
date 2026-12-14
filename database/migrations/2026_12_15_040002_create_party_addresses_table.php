<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B4: বিল, শিপ, নোটিফাই ঠিকানা
// Buying ERP Database Design v1.0 (docs/plan/Buying_ERP_Database_Design.md)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('party_addresses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('type', 30)->nullable();
            $t->text('address')->nullable();
            $t->unsignedBigInteger('country_id')->nullable();
            $t->unsignedBigInteger('port_id')->nullable();
            $t->string('status', 30)->default('Active')->index();
            $t->unsignedBigInteger('entry_id')->nullable(); // admins.id
            $t->unsignedBigInteger('edit_id')->nullable(); // admins.id
            $t->unsignedBigInteger('deleted_id')->nullable(); // admins.id
            $t->timestamps();
            $t->softDeletes();
            $t->foreign('user_id', 'party_addresses_user_id_fk')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('country_id', 'party_addresses_country_id_fk')->references('id')->on('countries')->restrictOnDelete();
            $t->foreign('port_id', 'party_addresses_port_id_fk')->references('id')->on('ports')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_addresses');
    }
};
