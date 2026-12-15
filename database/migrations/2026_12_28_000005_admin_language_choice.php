<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin screen language (audit Phase 1, admin Bangla).
 *
 * admins.locale was added with default 'bn', but nothing ever let a user choose it,
 * so every value in it is that default, not a choice. The admin side now reads this
 * column: empty means English (as before), 'bn' means Bangla. Clearing the unchosen
 * defaults keeps every existing user on English until they pick বাংলা themselves.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('admins', 'locale')) {
            Schema::table('admins', fn ($t) => $t->string('locale', 5)->nullable());
        } else {
            Schema::table('admins', fn ($t) => $t->string('locale', 5)->nullable()->default(null)->change());
            DB::table('admins')->update(['locale' => null]);
        }
    }

    public function down(): void
    {
        DB::table('admins')->whereNull('locale')->update(['locale' => 'bn']);
        Schema::table('admins', fn ($t) => $t->string('locale', 5)->default('bn')->change());
    }
};
