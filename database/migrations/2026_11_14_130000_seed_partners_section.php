<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('frontends')->where('data_keys', 'partners_section.content')->exists()) {
            $this->insert('partners_section.content', [
                'label' => 'We are Representing',
                'title' => 'Our Technology Partners and Solutions',
                'description' => 'The brands and technology partners whose solutions we bring to the apparel and textile industries in Bangladesh.',
                'button_text' => 'View all partners',
            ]);
        }

        if (DB::table('frontends')->where('data_keys', 'partners_section.element')->exists()) {
            return;
        }

        // Logo files were cut from the company partner sheet into
        // public/assets/images/frontend/partners_section/.
        $partners = [
            ['gemini', 'Gemini', 'a Lectra company'],
            ['tkt', 'TKT Brain Power', 'Plotter, Spain'],
            ['sinajet', 'Sinajet', 'Cut better'],
            ['t-jet', 'T-JET', 'Plotter / Pattern / Spreading (China)'],
            ['tesan', 'Tesan', 'Automatic Fabric Spreader (Turkey)'],
            ['serkon', 'Serkon Makina', ''],
            ['yyc', 'YYC Technology', ''],
            ['orox', 'Orox Group', ''],
            ['focus', 'Focus Garment Tech', ''],
            ['vitoni', 'Vitoni Automation', ''],
            ['nisho', 'Nisho Apparel Machinery', ''],
            ['gbos', 'Gbos', 'Denim Jeans Laser'],
            ['doyan', 'Doyan', 'Screen Printing'],
            ['richpeace', 'Richpeace', ''],
            ['gaa', 'GAA', ''],
            ['bosen', 'Bosen Machinery', ''],
        ];
        foreach ($partners as [$file, $name, $tagline]) {
            $this->insert('partners_section.element', [
                'logo' => $file . '.jpg',
                'name' => $name,
                'tagline' => $tagline,
                'url' => '',
            ]);
        }
    }

    private function insert(string $key, array $values): void
    {
        DB::table('frontends')->insert([
            'data_keys' => $key,
            'data_values' => json_encode($values),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('frontends')->whereIn('data_keys', ['partners_section.content', 'partners_section.element'])->delete();
    }
};
