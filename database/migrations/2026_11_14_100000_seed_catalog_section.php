<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('frontends')->where('data_keys', 'catalog_section.content')->exists()) {
            return;
        }

        DB::table('frontends')->insert([
            'data_keys' => 'catalog_section.content',
            'data_values' => json_encode([
                'label' => 'Company Profile',
                'title' => 'Our Catalog',
                'description' => 'Browse our products and solutions in the digital catalog. Click to open and flip through every page.',
                'button_text' => 'View Catalog',
                'url' => 'https://book.yunzhan365.com/sdwvd/lcuc/mobile/index.html',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('frontends')->where('data_keys', 'catalog_section.content')->delete();
    }
};
