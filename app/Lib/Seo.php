<?php

namespace App\Lib;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

/**
 * Everything a public page tells search engines and social networks about
 * itself: title, description, canonical address, share image, robots rule and
 * structured data. The wording typed on the SEO screen wins; otherwise the
 * page's own content; otherwise the defaults below.
 */
class Seo
{
    /** Route name => the fixed pages an admin can word, with their default text. "{site}" is the company's name. */
    public const PAGES = [
        'home' => [
            'label'       => 'Home',
            'title'       => '{site} | Garment Sourcing & Export from Bangladesh',
            'description' => '{site} sources and exports knitwear, woven garments, sweaters and denim from audited factories in Bangladesh, with QC inspection before every shipment.',
        ],
        'products' => [
            'label'       => 'Products',
            'title'       => 'Products - {site}',
            'description' => 'Knitwear, woven shirts, sweaters, denim and kids wear made in Bangladesh: fabrics, minimum order quantities and lead times.',
        ],
        'sourcing' => [
            'label'       => 'Sourcing & Factories',
            'title'       => 'Sourcing & Factories - {site}',
            'description' => 'Partner factories in Bangladesh, their monthly capacity and the product groups they make for overseas buyers.',
        ],
        'quality' => [
            'label'       => 'Quality & Compliance',
            'title'       => 'Quality & Compliance - {site}',
            'description' => 'Inline and final AQL inspections, lab tests and factory compliance audits (BSCI, WRAP, OEKO-TEX and more) for every order.',
        ],
        'how.to.order' => [
            'label'       => 'How to Order',
            'title'       => 'How to Order - {site}',
            'description' => 'From inquiry to shipment: sampling, costing, order confirmation, production follow-up, inspection and shipping from Bangladesh.',
        ],
        'aboutus' => [
            'label'       => 'About Us',
            'title'       => 'About Us - {site}',
            'description' => 'Who we are: a Bangladesh buying house and garment exporter working for brands and importers overseas.',
        ],
        'faq' => [
            'label'       => 'FAQ',
            'title'       => 'FAQ - {site}',
            'description' => 'Answers about minimum orders, samples, lead times, payment terms, inspections and shipping from Bangladesh.',
        ],
        'contact' => [
            'label'       => 'Contact',
            'title'       => 'Contact - {site}',
            'description' => 'Call, email or WhatsApp our merchandising team in Bangladesh.',
        ],
        'inquiry' => [
            'label'       => 'Send an Inquiry',
            'title'       => 'Send an Inquiry - {site}',
            'description' => 'Tell us the style, quantity, destination and ship date. We reply with factory options, a costing and a sample plan.',
        ],
    ];

    /** Pages that must stay out of search results. */
    private const PRIVATE_ROUTES = ['user.*', 'support.*'];

    /** @return array{page:array<string,array>,image?:string} the SEO screen's saved wording */
    public static function settings(): array
    {
        $saved = gs('web_seo');

        return is_array($saved) ? $saved : [];
    }

    /**
     * @param array $page what the view knows: title, description, image, plus
     *                    $product / $category variables
     */
    public static function meta(array $page): array
    {
        $route = (string) request()->route()?->getName();
        $saved = self::settings()['pages'][$route] ?? [];
        $default = array_map([self::class, 'fill'], self::PAGES[$route] ?? []);

        // Section text arrives already escaped by Blade; it is escaped again on output.
        $own = fn (string $key) => trim(html_entity_decode((string) ($page[$key] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $title = trim((string) ($saved['title'] ?? ''))
            ?: ($default['title'] ?? self::withSite($own('title')));
        // A fixed page's written description beats text lifted from its body: that is
        // a paragraph cut at 150 characters, and it read "…With…" on the home page.
        $description = trim((string) ($saved['description'] ?? ''))
            ?: ($default['description'] ?? ($own('description') ?: self::fill(self::PAGES['home']['description'])));
        $canonical = url()->current();
        $private = request()->routeIs(...self::PRIVATE_ROUTES);
        $robots = $private ? 'noindex, nofollow' : null;

        if (($item = $page['product'] ?? null) && $route === 'products.show') {
            $title = ($item['seo_title'] ?? '') ?: rtrim($item['name_en'] ?? $item['name'], '. ') . ' - ' . self::siteName();
            $description = ($item['meta_description'] ?? '') ?: ($item['description'] ?: trim(($item['name_en'] ?? $item['name']) . ' made in Bangladesh by ' . self::siteName() . '.'));
        }

        if (in_array($route, ['policy.pages', 'cookie.policy'], true) && $own('description') === '') {
            $description = 'The ' . preg_replace('/\s*-\s*' . preg_quote(self::siteName(), '/') . '$/', '', $title) . ' of ' . self::siteName();
        }

        if ($route === 'products') {
            // A category is a page of its own; a search is not.
            if ($category = $page['category'] ?? null) {
                $title = $category['title'] . ' - Products - ' . self::siteName();
                $description = $category['title'] . ' made in Bangladesh and exported by ' . self::siteName() . '.';
                $canonical = route('products', ['category' => $category['id']]);
            }
            if (request()->filled('q')) {
                $robots = 'noindex, follow';
            }
        }

        $title = trim(preg_replace('/\s+/u', ' ', $title));
        $description = self::shorten(trim(preg_replace('/\s+/u', ' ', strip_tags($description))));

        // A product shown through its maker's site has no section of its own for the picture.
        $image = $own('image') ?: ($route === 'products.show' ? (string) ($page['product']['image'] ?? '') : '');
        $share = self::shareImage($image ?: self::defaultImage());

        return compact('title', 'description', 'canonical', 'robots', 'private') + [
            'image'  => $share['url'],
            'width'  => $share['width'],
            'height' => $share['height'],
            'schema' => $private ? [] : self::schema($route, $page, $canonical),
        ];
    }

    /** The site's name, as every title and share card spells it. */
    public static function siteName(): string
    {
        return Site::englishName();
    }

    /** A default page text with the company's name put in. */
    private static function fill(?string $text): ?string
    {
        return $text === null ? null : str_replace('{site}', self::siteName(), $text);
    }

    /** "About" becomes "About - <company>"; a title already naming the company is left alone. */
    private static function withSite(string $title): string
    {
        if ($title === '') {
            return self::siteName();
        }

        return stripos($title, self::siteName()) !== false ? $title : $title . ' - ' . self::siteName();
    }

    /**
     * At most 160 characters, which is what search results and share cards show.
     * A long text ends at its last whole sentence when one ends past 80 characters,
     * so a card reads "…we deliver." rather than "…We learned to…".
     */
    private static function shorten(string $text): string
    {
        if (mb_strlen($text) <= 160) {
            return $text;
        }

        // One character more, so a sentence ending exactly at 160 still shows its ". ".
        $cut = mb_substr($text, 0, 161);
        $end = max(mb_strrpos($cut, '. ') ?: 0, mb_strrpos($cut, '! ') ?: 0, mb_strrpos($cut, '? ') ?: 0);

        return $end >= 80 ? mb_substr($cut, 0, $end + 1) : Str::limit($text, 160, '…', true);
    }

    public static function defaultImage(): string
    {
        $uploaded = basename((string) (self::settings()['image'] ?? ''));

        if ($uploaded !== '' && is_file(public_path('assets/images/seo/' . $uploaded))) {
            return asset('assets/images/seo/' . $uploaded);
        }

        return asset('assets/web/images/og-default.jpg');
    }

    /**
     * A 1200×630 copy of one of our own images, which is the shape Facebook and
     * LinkedIn show without cutting it. Made once and kept; anything that is not
     * our file, or cannot be processed, is shared as it is.
     *
     * @return array{url:string,width:?int,height:?int}
     */
    public static function shareImage(string $url): array
    {
        $plain = ['url' => $url, 'width' => null, 'height' => null];
        $base = rtrim(asset(''), '/') . '/';

        if (!str_starts_with($url, $base)) {
            return $plain;
        }

        $path = public_path(rawurldecode(strtok(substr($url, strlen($base)), '?')));
        $real = realpath($path);

        if (!$real || !str_starts_with($real, realpath(public_path())) || !($size = @getimagesize($real))) {
            return $plain;
        }

        [$width, $height] = $size;
        if ($width === 1200 && $height === 630) {
            return ['url' => $url, 'width' => $width, 'height' => $height];
        }

        $name = md5($real . filemtime($real)) . '.jpg';
        $target = public_path('assets/images/og/' . $name);

        if (!is_file($target)) {
            try {
                if (!is_dir(dirname($target))) {
                    mkdir(dirname($target), 0755, true);
                }
                $image = (new ImageManager(new Driver()))->decodePath($real);
                $ratio = $width / max(1, $height);
                // A wide photo can be trimmed; a square product shot is padded so nothing is cut off.
                $ratio > 1.4 && $ratio < 2.4 ? $image->cover(1200, 630) : $image->contain(1200, 630, 'ffffff');
                $image->encodeUsingFormat(Format::JPEG, quality: 85)->save($target);
            } catch (\Throwable $e) {
                Log::warning('Share image not made for ' . $real . ': ' . $e->getMessage());

                return ['url' => $url, 'width' => $width, 'height' => $height];
            }
        }

        return ['url' => asset('assets/images/og/' . $name), 'width' => 1200, 'height' => 630];
    }

    /** The structured data blocks for this page. */
    private static function schema(string $route, array $page, string $canonical): array
    {
        $blocks = [];

        if (in_array($route, ['home', 'contact', 'aboutus'], true)) {
            $blocks = array_merge($blocks, self::organisation());
        }

        if ($route === 'home') {
            $blocks[] = [
                '@type' => 'WebSite',
                'name'  => self::siteName(),
                'url'   => route('home'),
            ];
        }

        if ($route === 'faq' && !empty($page['faqs'])) {
            $blocks[] = [
                '@type'      => 'FAQPage',
                'mainEntity' => array_map(fn ($faq) => [
                    '@type'          => 'Question',
                    'name'           => $faq['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                ], $page['faqs']),
            ];
        }

        $trail = [];

        if (($product = $page['product'] ?? null) && $route === 'products.show') {
            $blocks[] = array_filter([
                '@type'           => 'Product',
                'name'            => $product['name_en'] ?? $product['name'],
                'description'     => Str::limit((string) $product['description'], 300),
                'image'           => $product['image'],
                'category'        => $product['category'] ?: null,
                'countryOfOrigin' => 'Bangladesh',
                'url'             => $canonical,
            ]);
            $trail = [['Products', route('products')], [$product['name_en'] ?? $product['name'], $canonical]];
        } elseif ($route !== 'home' && isset(self::PAGES[$route])) {
            $trail = [[self::PAGES[$route]['label'], route($route)]];
            if ($route === 'products' && ($category = $page['category'] ?? null)) {
                $trail[] = [$category['title'], $canonical];
            }
        }

        if ($trail) {
            array_unshift($trail, ['Home', route('home')]);
            $blocks[] = [
                '@type'           => 'BreadcrumbList',
                'itemListElement' => array_map(fn ($step, $i) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $step[0], 'item' => $step[1],
                ], $trail, array_keys($trail)),
            ];
        }

        return array_map(fn ($block) => ['@context' => 'https://schema.org'] + $block, $blocks);
    }

    /** The company and its offices, from the website's own contact settings. */
    private static function organisation(): array
    {
        $site = Site::settings();
        $name = self::siteName();
        $id = route('home') . '#organization';
        $logo = Site::logo();

        $blocks = [array_filter([
            '@type'       => 'Organization',
            '@id'         => $id,
            'name'        => $name,
            'url'         => route('home'),
            'logo'        => $logo,
            'email'       => @$site->email,
            'description' => @$site->tagline,
            'telephone'   => @$site->phone,
            'sameAs'      => array_values(array_filter([@$site->facebook_url, @$site->linkedin_url, @$site->instagram_url, @$site->youtube_url])),
        ])];

        foreach (['head_office' => 'Head office', 'secondary_office' => 'Second office'] as $field => $label) {
            if (!($address = trim((string) @$site->$field))) {
                continue;
            }
            $blocks[] = array_filter([
                '@type'              => 'LocalBusiness',
                'name'               => $name . ' - ' . $label,
                'parentOrganization' => ['@id' => $id],
                'url'                => route('contact'),
                'image'              => $logo,
                'telephone'          => @$site->phone,
                'address'            => [
                    '@type'          => 'PostalAddress',
                    'streetAddress'  => $address,
                    'addressCountry' => 'BD',
                ],
            ]);
        }

        return $blocks;
    }

    /** An editor's free-text date as Y-m-d, only when it plainly names a full date. */
    private static function date(?string $text): ?string
    {
        $text = trim((string) $text);

        if (!preg_match('/\b(19|20)\d{2}\b/', $text) || !preg_match('/\b\d{1,2}\b/', $text)) {
            return null;
        }

        $time = strtotime($text);

        return $time ? date('Y-m-d', $time) : null;
    }
}
