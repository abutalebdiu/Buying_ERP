<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B3: users.type gets the new party kinds. 'customer' stays (current code uses it for buyers);
// converting it to 'buyer' happens together with the code change in the party-master step.
return new class extends Migration
{
    private array $old = ['customer', 'supplier'];

    private array $new = ['customer', 'supplier', 'buyer', 'factory', 'forwarder', 'cnf', 'bank', 'lab', 'agent', 'hotel', 'transport'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->enum('type', $this->new)->default('customer')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->enum('type', $this->old)->default('customer')->change();
        });
    }
};
