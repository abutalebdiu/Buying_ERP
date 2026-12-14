<?php

namespace App\Lib;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Everything a public page tells search engines and social networks about
 * itself: title, description, canonical address, share image, robots rule and
 * structured data. The wording typed on the SEO screen wins; otherwise the
 * page's own content; otherwise the defaults below.
 */
class Seo
{
    private const SITE = 'Tetra Technology Ltd.';

    /** Route name => the fixed pages an admin can word, with their default text. */
    public const PAGES = [
        'home' => [
            'label'       => 'Home',
            'title'       => 'Tetra Technology Ltd. | Apparel & Textile Machinery in Bangladesh',
            'description' => 'Tetra Technology Ltd. supplies CAD/CAM, cutting, plotting and automation machinery to apparel and textile factories in Bangladesh, with training and service.',
        ],
        'aboutus' => [
            'label'       => 'About Us',
            'title'       => 'About Us - Tetra Technology Ltd.',
            'description' => 'Who we are: Tetra Technology Ltd. brings technology and automation to the apparel and textile industries of Bangladesh from offices in Dhaka and Chittagong.',
        ],
        'company.profile' => [
            'label'       => 'Company Profile',
            'title'       => 'Company Profile - Tetra Technology Ltd.',
            'description' => 'Company profile of Tetra Technology Ltd.: machinery, software, parts and service for apparel and textile manufacturers in Bangladesh.',
        ],
        'management.team' => [
            'label'       => 'Management Team',
            'title'       => 'Management Team - Tetra Technology Ltd.',
            'description' => 'Meet the people who lead Tetra Technology Ltd. and its sales, installation and after-sales service for apparel and textile factories in Bangladesh.',
        ],
        'products' => [
            'label'       => 'Products',
            'title'       => 'Products - Tetra Technology Ltd.',
            'description' => 'CAD/CAM systems, plotters, cutting and spreading machines and automation equipment for garment factories in Bangladesh.',
        ],
        'solutions' => [
            'label'       => 'Solutions',
            'title'       => 'Solutions - Tetra Technology Ltd.',
            'description' => 'Technology and automation solutions for apparel product development, cutting rooms and production in Bangladesh.',
        ],
        'partners' => [
            'label'       => 'Partners',
            'title'       => 'Technology Partners - Tetra Technology Ltd.',
            'description' => 'The international machinery and software makers Tetra Technology Ltd. represents in Bangladesh.',
        ],
        'events' => [
            'label'       => 'Events',
            'title'       => 'Events - Tetra Technology Ltd.',
            'description' => 'Software demonstrations, training sessions and product showcases from Tetra Technology Ltd.',
        ],
        'faq' => [
            'label'       => 'FAQ',
            'title'       => 'FAQ - Tetra Technology Ltd.',
            'description' => 'Answers about the machines, installation, training, service and quotations of Tetra Technology Ltd. in Bangladesh.',
        ],
        'contact' => [
            'label'       => 'Contact',
            'title'       => 'Contact - Tetra Technology Ltd.',
            'description' => 'Call, email or visit Tetra Technology Ltd. in Uttara, Dhaka or Khulshi, Chittagong for sales, parts and service.',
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
     *                    $product / $event / $products-filter variables
     */
    public static function meta(array $page): array
    {
        $route = (string) request()->route()?->getName();
        $saved = self::settings()['pages'][$route] ?? [];
        $default = self::PAGES[$route] ?? [];

        // Section text arrives already escaped by Blade; it is escaped again on output.
        $own = fn (string $key) => trim(html_entity_decode((string) ($page[$key] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $title = trim((string) ($saved['title'] ?? ''))
            ?: ($default['title'] ?? self::withSite($own('title')));
        // A fixed page's written description beats text lifted from its body: that is
        // a paragraph cut at 150 characters, and it read "…With…" on the home page.
        $description = trim((string) ($saved['description'] ?? ''))
            ?: ($default['description'] ?? ($own('description') ?: self::PAGES['home']['description']));
        $canonical = url()->current();
        $private = request()->routeIs(...self::PRIVATE_ROUTES);
        $robots = $private ? 'noindex, nofollow' : null;

        if ($item = $page['product'] ?? null) {
            if ($route === 'products.show') {
                $title = ($item['seo_title'] ?? '') ?: rtrim($item['name'], '. ') . ' - ' . self::SITE;
                $description = ($item['meta_description'] ?? '') ?: $item['description'];
                // No description written: say what it is and lead with its first feature.
                if ($description === \App\Http\Controllers\WebController::NO_PRODUCT_DESCRIPTION) {
                    $description = trim($item['name']) . ' from ' . self::SITE . ' ' . ($item['features'][0] ?? '');
                }
            }
        }

        if (($item = $page['event'] ?? null) && $route === 'events.show') {
            $title = ($item['seo_title'] ?? '') ?: rtrim($item['title'], '. ') . ' - ' . self::SITE;
            // Link-only events have no text of their own; the events page describes them better than the home page.
            $description = ($item['meta_description'] ?? '') ?: (strip_tags((string) ($item['summary'] ?: $item['details'])) ?: self::PAGES['events']['description']);
        }

        if (in_array($route, ['policy.pages', 'cookie.policy'], true) && $own('description') === '') {
            $description = 'The ' . preg_replace('/\s*-\s*' . preg_quote(self::SITE, '/') . '$/', '', $title) . ' of ' . self::SITE;
        }

        if ($route === 'products') {
            // A category is a page of its own; a search or an origin filter is not.
            if ($category = $page['category'] ?? null) {
                $title = $category['title'] . ' - Products - ' . self::SITE;
                $description = $category['title'] . ' machines and solutions from ' . self::SITE . ' for apparel and textile factories in Bangladesh.';
                $canonical = route('products', ['category' => $category['id']]);
            }
            if (request()->filled('q') || request()->filled('origin')) {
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
        return self::SITE;
    }

    /** "About" becomes "About - Tetra Technology Ltd."; a title already naming the company is left alone. */
    private static function withSite(string $title): string
    {
        if ($title === '') {
            return self::SITE;
        }

        return stripos($title, 'Tetra Technology') !== false ? $title : $title . ' - ' . self::SITE;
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
                $image = (new ImageManager(new Driver()))->read($real);
                $ratio = $width / max(1, $height);
                // A wide photo can be trimmed; a square product shot is padded so nothing is cut off.
                $ratio > 1.4 && $ratio < 2.4 ? $image->cover(1200, 630) : $image->contain(1200, 630, 'ffffff');
                $image->toJpeg(85)->save($target);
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
                'name'  => self::SITE,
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
                'name'            => $product['name'],
                'description'     => Str::limit($product['description'], 300),
                'image'           => $product['image'],
                'category'        => $product['category'],
                'brand'           => $product['category_names'] ? ['@type' => 'Brand', 'name' => $product['category_names'][0]] : null,
                'countryOfOrigin' => $product['origin_name'],
                'url'             => $canonical,
            ]);
            $trail = [['Products', route('products')], [$product['name'], $canonical]];
        } elseif (($event = $page['event'] ?? null) && $route === 'events.show') {
            // Google needs a real start date for an Event; without one, say nothing.
            if ($date = self::date($event['date'] ?? null)) {
                $blocks[] = [
                    '@type'       => 'Event',
                    'name'        => $event['title'],
                    'startDate'   => $date,
                    'image'       => $event['image'],
                    'description' => Str::limit(strip_tags((string) ($event['summary'] ?: $event['details'])), 300),
                    'organizer'   => ['@type' => 'Organization', 'name' => self::SITE, 'url' => route('home')],
                    'url'         => $canonical,
                ];
            }
            $trail = [['Events', route('events')], [$event['title'], $canonical]];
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

    /** The company and its two offices, from the website's own contact settings. */
    private static function organisation(): array
    {
        $site = getContent('site_settings.content', true)?->data_values;
        $name = @$site->company_name ?: self::SITE;
        $id = route('home') . '#organization';

        $blocks = [array_filter([
            '@type'     => 'Organization',
            '@id'       => $id,
            'name'      => $name,
            'url'       => route('home'),
            'logo'      => asset('assets/web/images/tetra-logo.png'),
            'email'     => @$site->email,
            'description' => @$site->tagline,
            'areaServed'  => ['@type' => 'Country', 'name' => 'Bangladesh'],
            'telephone' => @$site->phone,
            'sameAs'    => array_values(array_filter([@$site->facebook_url, @$site->linkedin_url, @$site->youtube_url])),
        ])];

        foreach (['head_office' => 'Dhaka', 'secondary_office' => 'Chattogram'] as $field => $city) {
            if (!($address = @$site->$field)) {
                continue;
            }
            $blocks[] = array_filter([
                '@type'              => 'LocalBusiness',
                'name'               => $name . ' - ' . $city,
                'parentOrganization' => ['@id' => $id],
                'url'                => route('contact'),
                'image'              => asset('assets/web/images/tetra-logo.png'),
                'telephone'          => @$site->phone,
                'address'            => [
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => $address,
                    'addressLocality' => $city,
                    'addressCountry'  => 'BD',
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
