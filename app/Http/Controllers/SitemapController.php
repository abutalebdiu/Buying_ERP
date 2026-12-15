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

        $products = \App\Lib\Site::products();

        // Only groups that show something: an empty listing is not worth indexing.
        $tree = ProductCategories::tree();
        $used = $products->pluck('category_id')->filter()->unique();
        foreach ($tree as $category) {
            if ($used->intersect(ProductCategories::withDescendants($category['id'], $tree))->isNotEmpty()) {
                $add(route('products', ['category' => $category['id']]));
            }
        }

        foreach ($products as $product) {
            $add($product['url'], $product['updated_at']);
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
        $site = \App\Lib\Site::settings();
        $line = fn ($text) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $link = fn ($label, $url, $note = '') => '- [' . str_replace(['[', ']'], ['(', ')'], $line($label)) . '](' . $url . ')'
            . ($note !== '' ? ': ' . Str::limit($line($note), 200) : '');
        $fill = fn ($text) => str_replace('{site}', Seo::siteName(), (string) $text);

        $out = ['# ' . $line(Seo::siteName()), ''];
        $out[] = '> ' . $line(@$site->tagline ?: $fill(Seo::PAGES['home']['description']));
        $out[] = '';
        $out[] = '## Contact';
        foreach (['Office' => @$site->head_office, 'Second office' => @$site->secondary_office, 'Phone' => @$site->phone, 'WhatsApp' => @$site->whatsapp, 'Email' => @$site->email] as $label => $value) {
            if ($line($value) !== '') {
                $out[] = '- ' . $label . ': ' . $line($value);
            }
        }
        $out[] = $link('Send an inquiry', route('inquiry'));
        $out[] = $link('Contact form', route('contact'));

        $products = \App\Lib\Site::products();
        if ($products->isNotEmpty()) {
            $out[] = '';
            $out[] = '## Products';
            foreach ($products as $p) {
                $out[] = $link($p['name_en'], $p['url'], trim(@$p['moq'] ? $p['description'] . ' MOQ ' . $p['moq'] . '.' : $p['description']));
            }
        }

        $markets = Frontend::where('data_keys', 'markets_section.element')->orderBy('id')->get()
            ->map(fn ($row) => $line(@$row->data_values->country))->filter()->all();
        if ($markets) {
            $out[] = '';
            $out[] = '## Markets';
            $out[] = implode(', ', $markets);
        }

        $certificates = Frontend::where('data_keys', 'certifications_section.element')->orderBy('id')->get()
            ->map(fn ($row) => $line(@$row->data_values->name))->filter()->all();
        if ($certificates) {
            $out[] = '';
            $out[] = '## Certificates and compliance';
            $out[] = implode(', ', $certificates);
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
        foreach (['aboutus', 'products', 'sourcing', 'quality', 'how.to.order', 'inquiry'] as $route) {
            $out[] = $link(Seo::PAGES[$route]['label'], route($route), $fill(Seo::PAGES[$route]['description']));
        }

        return $this->text(implode("\n", $out) . "\n");
    }

    private function text(string $body)
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
