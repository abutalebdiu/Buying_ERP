<?php

namespace App\Http\Controllers;

use App\Lib\AiCrawlers;
use App\Lib\ProductCategories;
use App\Lib\Seo;
use App\Models\Setting\Frontend;
use Illuminate\Support\Str;

/** sitemap.xml, robots.txt and llms.txt, built from what the website currently holds. */
class SitemapController extends Controller
{
    public function sitemap()
    {
        $urls = [];
        $add = function (string $loc, $updated = null) use (&$urls) {
            $urls[$loc] = $updated?->toDateString();
        };

        foreach (array_keys(Seo::PAGES) as $route) {
            // The FAQ page exists only while there is a question to show.
            if ($route === 'faq' && !Frontend::where('data_keys', 'faq_section.element')->exists()) {
                continue;
            }
            $add(route($route));
        }

        $products = Frontend::where('data_keys', 'products.element')->orderBy('id')->get();

        // Only categories that show something: an empty listing is not worth indexing.
        $tree = ProductCategories::tree();
        $used = $products->flatMap(fn ($row) => (array) (@$row->data_values->category_ids ?? []))->map(fn ($id) => (int) $id)->unique();
        foreach ($tree as $category) {
            if ($used->intersect(ProductCategories::withDescendants($category['id'], $tree))->isNotEmpty()) {
                $add(route('products', ['category' => $category['id']]));
            }
        }

        foreach ($products as $row) {
            $add(route('products.show', $row->id), $row->updated_at);
        }

        foreach (Frontend::where('data_keys', 'events_section.element')->orderBy('id')->get() as $row) {
            $data = $row->data_values;
            $hasDetail = trim(strip_tags((string) @$data->details)) !== '' || !empty($data->gallery);

            // An event that only links elsewhere has no page of its own to list.
            if ($hasDetail || trim((string) @$data->url) === '') {
                $add(route('events.show', $row->id), $row->updated_at);
            }
        }

        foreach (Frontend::where('data_keys', 'policy_pages.element')->orderBy('id')->get() as $row) {
            $add(route('policy.pages', [slug((string) @$row->data_values->title) ?: 'policy', $row->id]), $row->updated_at);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $loc => $updated) {
            $xml .= '  <url><loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                . ($updated ? '<lastmod>' . $updated . '</lastmod>' : '') . "</url>\n";
        }

        return response($xml . "</urlset>\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /employee',
            'Disallow: /user/',
            'Disallow: /support',
            'Disallow: /change/',
            'Disallow: /cookie/accept',
        ];

        // Crawlers allowed everywhere need no group of their own: the rules above cover them.
        $settings = Seo::settings();
        foreach (AiCrawlers::GROUPS as $key => $group) {
            if (($settings[$key] ?? null) === 'block') {
                $lines[] = '';
                foreach ($group['agents'] as $agent) {
                    $lines[] = 'User-agent: ' . $agent;
                }
                $lines[] = 'Disallow: /';
            }
        }

        $lines[] = '';
        $lines[] = 'Sitemap: ' . route('sitemap');

        return $this->text(implode("\n", $lines) . "\n");
    }

    /**
     * A plain summary of the company for AI assistants (llmstxt.org). It is a
     * proposal rather than a standard, and says nothing the pages do not.
     */
    public function llms()
    {
        $site = getContent('site_settings.content', true)?->data_values;
        $line = fn ($text) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $link = fn ($label, $url, $note = '') => '- [' . str_replace(['[', ']'], ['(', ')'], $line($label)) . '](' . $url . ')'
            . ($note !== '' ? ': ' . Str::limit($line($note), 200) : '');

        $out = ['# ' . $line(@$site->company_name ?: 'Tetra Technology Ltd.'), ''];
        $out[] = '> ' . $line(@$site->tagline ?: Seo::PAGES['home']['description']);
        $out[] = '';
        $out[] = '## Contact';
        foreach (['Head office' => @$site->head_office, 'Second office' => @$site->secondary_office, 'Phone' => @$site->phone, 'WhatsApp' => @$site->whatsapp, 'Email' => @$site->email] as $label => $value) {
            if ($line($value) !== '') {
                $out[] = '- ' . $label . ': ' . $line($value);
            }
        }
        $out[] = $link('Contact form', route('contact'));

        $out[] = '';
        $out[] = '## Products';
        foreach (Frontend::where('data_keys', 'products.element')->orderBy('id')->get() as $row) {
            $data = $row->data_values;
            $out[] = $link(@$data->name ?: @$data->title, route('products.show', $row->id), (string) (@$data->description ?: @$data->product_type));
        }

        $partners = array_filter(array_map(fn ($partner) => $line($partner['name'] ?? ''), \App\Lib\WebPartners::items()));
        if ($partners) {
            $out[] = '';
            $out[] = '## Technology partners';
            $out[] = implode(', ', $partners);
        }

        $faqs = Frontend::where('data_keys', 'faq_section.element')->orderBy('id')->get();
        if ($faqs->isNotEmpty()) {
            $out[] = '';
            $out[] = '## Frequently asked questions';
            foreach ($faqs as $row) {
                $out[] = '- ' . $line(@$row->data_values->question) . ' ' . $line(@$row->data_values->answer);
            }
        }

        $out[] = '';
        $out[] = '## Pages';
        foreach (['aboutus', 'company.profile', 'solutions', 'products', 'partners', 'events'] as $route) {
            $out[] = $link(Seo::PAGES[$route]['label'], route($route), Seo::PAGES[$route]['description']);
        }

        return $this->text(implode("\n", $out) . "\n");
    }

    private function text(string $body)
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
