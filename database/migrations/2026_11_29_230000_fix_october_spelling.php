<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Month 10 was seeded as "Octorbar", which every payroll screen and report printed. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('months')) {
            DB::table('months')->where('name', 'Octorbar')->update(['name' => 'October']);
        }
    }

    public function down(): void
    {
        // A spelling correction is not worth undoing.
    }
};
