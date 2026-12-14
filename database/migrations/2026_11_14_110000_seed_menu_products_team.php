<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->content('company_profile.content', [
            'kicker' => 'ABOUT US',
            'title' => 'Company Profile',
            'description' => '<p>Tetra Technology Ltd. is a technology and automation solutions provider for the apparel and textile industries in Bangladesh.</p>',
            'button_text' => 'View Company Profile',
        ]);

        $this->content('management_team.content', [
            'kicker' => 'ABOUT US',
            'title' => 'Management Team',
            'description' => 'The people who lead Tetra Technology Ltd.',
        ]);

        // Team. Added in this order; featured members are shown on top with their speech.
        if (!DB::table('frontends')->where('data_keys', 'management_team.element')->exists()) {
            $team = [
                ['name' => 'MD. Ahashanul Haque', 'designation' => 'Chairman', 'mobile' => '01713375893', 'email' => 'info@tetramns.com', 'featured' => '0'],
                ['name' => 'Md. Nahidul Islam', 'designation' => 'Managing Director', 'mobile' => '01622225533', 'email' => 'nahid76@gmail.com', 'featured' => '1'],
                ['name' => 'MD. Raqibul Islam', 'designation' => 'Director', 'mobile' => '01622225522', 'email' => 'raqib.tetramns@mail.com', 'featured' => '0'],
                ['name' => 'Md Soni Miah', 'designation' => 'Director', 'mobile' => '', 'email' => 'sony.tetramns@gmail.com', 'featured' => '0'],
            ];
            foreach ($team as $member) {
                $this->insert('management_team.element', $member + ['speech' => '']);
            }
        }

        // Categories & origins
        $categoryIds = [];
        if (!DB::table('frontends')->where('data_keys', 'product_categories.element')->exists()) {
            foreach (['TKT', 'GEMINI'] as $title) {
                $categoryIds[$title] = $this->insert('product_categories.element', ['title' => $title, 'description' => '']);
            }
        }
        if (!DB::table('frontends')->where('data_keys', 'product_origins.element')->exists()) {
            foreach (['China', 'Others'] as $title) {
                $this->insert('product_origins.element', ['title' => $title]);
            }
        }

        // Existing products: old "category" text becomes "product_type", old "url" becomes "company_url".
        foreach (DB::table('frontends')->where('data_keys', 'products.element')->get() as $row) {
            $v = json_decode($row->data_values, true) ?: [];
            if (isset($v['link_type'])) {
                continue;
            }
            $url = $v['url'] ?? '';
            $external = $url !== '' && preg_match('#^https?://#i', $url) && !str_contains($url, 'tetramns.com');

            $v['product_type'] = $v['product_type'] ?? ($v['category'] ?? '');
            unset($v['category'], $v['url']);
            $v['company_url'] = $external ? $url : '';
            $v['link_type'] = 'detail';
            $v['details'] = $v['details'] ?? '';

            if (!isset($v['category_id'])) {
                $host = parse_url($url, PHP_URL_HOST) ?: '';
                $cat = str_contains($host, 'tkt') ? 'TKT' : (str_contains($host, 'gemini') ? 'GEMINI' : null);
                $v['category_id'] = $cat && isset($categoryIds[$cat]) ? (string) $categoryIds[$cat] : '';
                $v['origin_id'] = '';
            }

            DB::table('frontends')->where('id', $row->id)->update(['data_values' => json_encode($v), 'updated_at' => now()]);
        }

        // WhatsApp number for the product page tabs (admin fills it in).
        $site = DB::table('frontends')->where('data_keys', 'site_settings.content')->first();
        if ($site) {
            $v = json_decode($site->data_values, true) ?: [];
            if (!array_key_exists('whatsapp', $v)) {
                $v['whatsapp'] = '';
                DB::table('frontends')->where('id', $site->id)->update(['data_values' => json_encode($v)]);
            }
        }
    }

    private function content(string $key, array $values): void
    {
        if (!DB::table('frontends')->where('data_keys', $key)->exists()) {
            $this->insert($key, $values);
        }
    }

    private function insert(string $key, array $values): int
    {
        return DB::table('frontends')->insertGetId([
            'data_keys' => $key,
            'data_values' => json_encode($values),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('frontends')->whereIn('data_keys', [
            'company_profile.content', 'management_team.content', 'management_team.element',
            'product_categories.element', 'product_origins.element',
        ])->delete();
    }
};
