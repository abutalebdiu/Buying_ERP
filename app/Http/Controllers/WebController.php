<?php

namespace App\Http\Controllers;

use App\Models\Language;
use App\Constants\Status;
use App\Models\Setting\Subscriber;
use App\Models\Setting\Page;
use App\Models\Setting\Frontend;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class WebController extends Controller
{
    /** Shown for a product with no description; App\Lib\Seo looks for it to write a better one. */
    public const NO_PRODUCT_DESCRIPTION = 'Production-ready technology from Tetra Technology Ltd.';

    public function index()
    {
        $hero = $this->content('hero_section');

        return view('web.home', [
            'pageTitle' => 'Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'hero' => $hero,
            'stats' => $this->homeStats($hero),
            'software' => $this->content('software_section'),
            'softwarePoints' => $this->elements('software_section'),
            'productContent' => $this->content('products'),
            'products' => $this->webProducts(4),
            'eventContent' => $this->content('events_section'),
            'events' => $this->events(),
            'catalog' => $this->catalog(),
        ]);
    }

    /** Counters for the home hero strip — all derived from live data, never typed in. */
    private function homeStats(?object $hero): array
    {
        $stats = [];
        if (preg_match('/\b(19|20)\d{2}\b/', (string) @$hero->kicker, $m) && (int) $m[0] < now()->year) {
            $stats[] = ['value' => now()->year - (int) $m[0], 'suffix' => '+', 'label' => 'Years in the industry'];
        }
        $stats[] = ['value' => $this->elements('products')->count(), 'suffix' => '', 'label' => 'Machines & solutions'];
        $stats[] = ['value' => count(\App\Lib\WebPartners::items()), 'suffix' => '', 'label' => 'Technology partners'];
        $stats[] = ['value' => $this->elements('events_section')->count(), 'suffix' => '', 'label' => 'Events & trainings'];

        return array_values(array_filter($stats, fn ($s) => $s['value'] > 0));
    }

    private function catalog(): ?array
    {
        $data = $this->content('catalog_section');
        if (!$data) {
            return null;
        }

        $pdf = @$data->pdf ? 'assets/documents/frontend/catalog_section/' . basename($data->pdf) : null;
        $url = $pdf && is_file(public_path($pdf)) ? asset($pdf) : $this->link(@$data->url);
        if ($url === '#') {
            return null;
        }

        return [
            'label' => @$data->label,
            'title' => @$data->title,
            'description' => @$data->description,
            'button' => @$data->button_text ?: 'View Catalog',
            'url' => $url,
            'cover' => @$data->cover && is_file(public_path('assets/images/frontend/catalog_section/' . $data->cover))
                ? asset('assets/images/frontend/catalog_section/' . $data->cover)
                : null,
        ];
    }

    public function partners()
    {
        return view('web.partners', [
            'pageTitle' => 'Technology Partners - Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'partnersContent' => \App\Lib\WebPartners::content(),
            'partners' => \App\Lib\WebPartners::items(),
        ]);
    }

    public function eventsPage()
    {
        return view('web.events', [
            'pageTitle' => 'Events - Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'eventContent' => $this->content('events_section'),
            'events' => array_reverse($this->events()),
        ]);
    }

    public function eventShow($id)
    {
        $events = collect($this->events());
        $event = $events->firstWhere('id', (int) $id);
        abort_if(!$event, 404);

        $others = $events->where('id', '!=', $event['id'])->reverse()->take(3)->values()->all();

        return view('web.event_show', [
            'pageTitle' => $event['title'] . ' - Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'event' => $event,
            'others' => $others,
        ]);
    }

    public function aboutus()
    {
        return view('web.aboutus', [
            'pageTitle' => 'About Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'about' => $this->content('about_section'),
            'solutions' => $this->solutionsData(),
            'mission' => $this->content('our_mission_section'),
            'vision' => $this->content('our_vision_section'),
            'valueContent' => $this->content('our_values_section'),
            'values' => $this->values(),
        ]);
    }

    public function contact(Request $request)
    {
        $user = auth()->user();
        return view('web.contact', [
            'pageTitle' => 'Contact - Tetra Technology Ltd.',
            'user' => $user,
            'site' => $this->content('site_settings'),
            'contactContent' => $this->content('contact_section'),
            // Set when the visitor came from a product page.
            'product' => $this->webProducts(null)->firstWhere('id', (int) $request->query('product')),
        ]);
    }
    
    public function products(Request $request)
    {
        $origins = $this->elements('product_origins');
        $tree = \App\Lib\ProductCategories::tree();
        $activeCategory = (int) $request->query('category');
        if (!$tree->firstWhere('id', $activeCategory)) {
            $activeCategory = 0;
        }
        $originId = (int) $request->query('origin');
        $search = Str::limit(trim((string) $request->query('q')), 80, '');

        // ancestors + the category itself; each level gets its own row of children
        $trail = [];
        for ($id = $activeCategory, $guard = 0; $id && $guard++ < 20; $id = (int) @$tree->firstWhere('id', $id)['parent_id']) {
            array_unshift($trail, $id);
        }
        $filterRows = [['parent' => 0, 'items' => $tree->where('parent_id', 0)->values()]];
        foreach ($trail as $id) {
            $children = $tree->where('parent_id', $id)->values();
            if ($children->isNotEmpty()) {
                $filterRows[] = ['parent' => $id, 'items' => $children];
            }
        }

        $ids = $activeCategory ? \App\Lib\ProductCategories::withDescendants($activeCategory, $tree) : [];
        $products = $this->webProducts(null)
            ->when($activeCategory, fn ($items) => $items->filter(fn ($p) => array_intersect($p['category_ids'], $ids)))
            ->when($originId, fn ($items) => $items->where('origin_id', $originId))
            ->when($search !== '', fn ($items) => $items->filter(fn ($p) => \App\Lib\ProductSearch::matches(
                $search,
                [$p['name'], $p['description'], $p['category'], $p['origin_name'], implode(' ', $p['category_names'])],
            )))
            ->values();

        // Counted only when the words alone were searched: a filter would make the count misleading.
        if ($search !== '' && !$activeCategory && !$originId) {
            \App\Lib\WebRecorder::search($request, $search, $products->count());
        }

        return view('web.products', [
            'pageTitle' => 'Products - Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'productContent' => $this->content('products'),
            'products' => $products,
            'filterRows' => $filterRows,
            'trail' => $trail,
            'hasCategories' => $tree->isNotEmpty(),
            'origins' => $origins,
            'activeCategory' => $activeCategory,
            'seoCategory' => $activeCategory ? $tree->firstWhere('id', $activeCategory) : null,
            'activeOrigin' => $originId,
            'search' => $search,
        ]);
    }

    public function productShow($id)
    {
        $item = Frontend::where('data_keys', 'products.element')->findOrFail($id);
        $all = $this->webProducts(null);
        $product = $all->firstWhere('id', $item->id);
        abort_if(!$product, 404);

        // Same category first, then the rest of the range, so the strip is never empty.
        $others = $all->where('id', '!=', $product['id']);
        $related = $others->filter(fn ($p) => array_intersect($p['category_ids'], $product['category_ids']))
            ->merge($others)->unique('id')->take(3)->values();

        $site = $this->content('site_settings');
        $data = [
            'pageTitle' => $product['name'] . ' - Tetra Technology Ltd.',
            'site' => $site,
            'product' => $product,
            'related' => $related,
            'contactTabs' => $this->contactTabs($site, $product),
        ];

        if ($product['link_type'] === 'company_url' && $product['company_url']) {
            if ($this->canEmbed($product['company_url'])) {
                return view('web.product_embed', $data);
            }
            $data['embedBlocked'] = true;
        }

        return view('web.product_show', $data);
    }

    public function managementTeam()
    {
        $members = $this->elements('management_team')->map(function ($row) {
            $d = $row->data_values;
            return [
                'name' => @$d->name,
                'designation' => @$d->designation,
                'mobile' => @$d->mobile,
                'email' => @$d->email,
                'speech' => @$d->speech,
                'featured' => (string) @$d->featured === '1',
                'photo' => @$d->photo && is_file(public_path('assets/images/frontend/management_team/' . $d->photo))
                    ? asset('assets/images/frontend/management_team/' . $d->photo)
                    : null,
            ];
        });

        return view('web.management_team', [
            'pageTitle' => 'Management Team - Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'teamContent' => $this->content('management_team'),
            'featured' => $members->where('featured', true)->values(),
            'members' => $members->where('featured', false)->values(),
        ]);
    }

    public function companyProfile()
    {
        $profile = $this->content('company_profile');
        $image = @$profile->image && is_file(public_path('assets/images/frontend/company_profile/' . $profile->image))
            ? asset('assets/images/frontend/company_profile/' . $profile->image)
            : null;

        return view('web.company_profile', [
            'pageTitle' => 'Company Profile - Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'profile' => $profile,
            'profileImage' => $image,
            'catalog' => $this->catalog(),
        ]);
    }

    public function faq()
    {
        $faqs = $this->elements('faq_section')->map(fn ($item) => [
            'question' => trim((string) @$item->data_values->question),
            'answer' => trim(strip_tags((string) @$item->data_values->answer)),
        ])->filter(fn ($faq) => $faq['question'] !== '' && $faq['answer'] !== '')->values()->all();

        abort_if(!$faqs, 404);

        return view('web.faq', [
            'pageTitle' => 'FAQ - Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'faqContent' => $this->content('faq_section'),
            'faqs' => $faqs,
        ]);
    }

    public function solutions()
    {
        return view('web.solutions', [
            'pageTitle' => 'Solutions - Tetra Technology Ltd.',
            'site' => $this->content('site_settings'),
            'solutionContent' => $this->content('solutions_section'),
            'solutions' => $this->solutionsData(),
        ]);
    }

    public function changeLanguage($lang = null)
    {
        $language = Language::where('code', $lang)->first();
        if (!$language) {
            $lang = 'en';
        }

        session()->put('lang', $lang);

        return back();
    }

    public function cookieAccept()
    {
        Cookie::queue('gdpr_cookie', gs('site_name'), 43200);
    }

    public function cookiePolicy()
    {
        $cookie = Frontend::where('data_keys', 'cookie.data')->first();
        return view('cookie', compact('cookie'));
    }

    public function pages($slug)
    {
        $page = Page::where('slug', $slug)->firstOrFail();

        $title = $page->name;
        $sections = $page->secs;

        return view('pages', compact('title', 'sections'));
    }

    public function policyPages($slug, $id)
    {
        $policy = Frontend::where('id', $id)->where('data_keys', 'policy_pages.element')->firstOrFail();
        $title = $policy->data_values->title;
        return view('policy', compact('policy', 'title'));
    }

    public function maintenance()
    {
        if (gs('maintenance_mode') == Status::DISABLE) {
            return to_route('home');
        }
        $maintenance = Frontend::where('data_keys', 'maintenance.data')->first();
        return view('maintenance', compact('maintenance'));
    }

    public function subscribe(Request $request)
    {
        $rules = [
            'email' => 'required|email|unique:subscribers,email',
        ];
        $message = [
            "email.unique" => 'You have already subscribed',
        ];
        $validator = validator()->make($request->all(), $rules, $message);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->getMessages()]);
        }

        $subscribe = new Subscriber();
        $subscribe->email = $request->email;
        $subscribe->save();

        return response()->json(['success' => true, 'message' => 'Thanks for subscribing — we will keep you posted.']);
    }

    private function content(string $section): ?object
    {
        return Frontend::where('data_keys', $section . '.content')->latest('id')->first()?->data_values;
    }

    private function elements(string $section)
    {
        return Frontend::where('data_keys', $section . '.element')->orderBy('id')->get();
    }

    private function webProducts(?int $limit = 24)
    {
        $fallbackImages = [
            'assets/web/images/product-cad-cam.jpg',
            'assets/web/images/product-printing-dot.jpg',
            'assets/web/images/product-t-jet-cutter.jpg',
            'assets/web/images/product-orox-icut.jpg',
        ];
        $categories = \App\Lib\ProductCategories::tree()->keyBy('id');
        $origins = $this->elements('product_origins')->keyBy('id');

        return $this->elements('products')
            ->when($limit, fn ($items) => $items->take($limit))
            ->values()
            ->map(function ($product, $index) use ($fallbackImages, $categories, $origins) {
                $data = $product->data_values;
                $features = preg_split('/\r\n|\r|\n|<br\s*\/?>/i', strip_tags((string) @$data->features, '<br>'));
                $companyUrl = trim((string) @$data->company_url);

                return [
                    'id' => $product->id,
                    'category_ids' => $categoryIds = array_values(array_filter(array_map('intval', (array) (@$data->category_ids ?? (@$data->category_id ? [$data->category_id] : []))))),
                    'category_names' => collect($categoryIds)->map(fn ($id) => @$categories[$id]['title'])->filter()->values()->all(),
                    'catalog' => @$data->catalog && is_file(public_path('assets/documents/frontend/products/' . basename($data->catalog)))
                        ? asset('assets/documents/frontend/products/' . basename($data->catalog))
                        : null,
                    'origin_id' => (int) @$data->origin_id,
                    'origin_name' => @$origins[(int) @$data->origin_id]->data_values->title,
                    'category' => @$data->product_type ?: 'Technology',
                    'name' => @$data->name ?: @$data->title,
                    'seo_title' => trim((string) @$data->seo_title),
                    'meta_description' => trim((string) @$data->meta_description),
                    'description' => strip_tags(@$data->description ?: @$data->content ?: self::NO_PRODUCT_DESCRIPTION),
                    'details' => @$data->details,
                    // editors often paste lines that already start with a bullet; the page draws its own
                    'features' => array_values(array_filter(array_map(fn ($f) => trim(preg_replace('/^[\s•·▪●\-\*]+/u', '', $f)), $features ?: []))),
                    'image' => $this->sectionImage('products', @$data->image, $fallbackImages[$index % count($fallbackImages)]),
                    'link_type' => @$data->link_type ?: 'detail',
                    'company_url' => $companyUrl !== '' ? $this->link($companyUrl) : null,
                    'url' => route('products.show', $product->id),
                    'link_text' => @$data->button_text ?: 'View details',
                ];
            });
    }

    /** WhatsApp / contact tabs shown on product pages. */
    private function contactTabs(?object $site, array $product): array
    {
        return [
            'whatsapp' => \App\Lib\WhatsApp::link(@$site->whatsapp, 'Hello, I am interested in ' . $product['name']),
            'contact' => route('contact', ['product' => $product['id']]),
        ];
    }

    /** Whether the remote site allows being shown in an iframe (cached for a day). */
    private function canEmbed(string $url): bool
    {
        return \Illuminate\Support\Facades\Cache::remember('embed:' . md5($url), 86400, function () use ($url) {
            try {
                $res = \Illuminate\Support\Facades\Http::timeout(6)->withHeaders(['User-Agent' => 'Mozilla/5.0'])->get($url);
            } catch (\Throwable $e) {
                return true; // cannot tell, let the browser try
            }

            if (strtolower($res->header('X-Frame-Options')) !== '') {
                return false;
            }
            $csp = strtolower($res->header('Content-Security-Policy'));
            if ($csp !== '' && preg_match('/frame-ancestors\s+([^;]*)/', $csp, $m)) {
                return str_contains($m[1], '*') && !str_contains($m[1], "'none'");
            }

            return true;
        });
    }

    private function solutionsData(): array
    {
        return $this->elements('solutions_section')->map(fn ($item) => [
            'title' => @$item->data_values->title,
            'text' => strip_tags(@$item->data_values->description ?: @$item->data_values->content),
        ])->all();
    }

    private function values(): array
    {
        return $this->elements('our_values_section')->map(fn ($item) => [
            'title' => @$item->data_values->title,
            'text' => strip_tags(@$item->data_values->description ?: @$item->data_values->designation),
        ])->all();
    }

    private function events(): array
    {
        $fallbackImages = [
            'assets/web/images/event-software-demo.jpg',
            'assets/web/images/event-training.jpg',
            'assets/web/images/event-product-showcase.jpg',
        ];

        return $this->elements('events_section')->values()->map(function ($item, $index) use ($fallbackImages) {
            $data = $item->data_values;
            $gallery = collect((array) @$data->gallery)
                ->filter(fn ($file) => is_file(public_path('assets/images/frontend/events_section/gallery/' . basename($file))))
                ->map(fn ($file) => asset('assets/images/frontend/events_section/gallery/' . basename($file)))
                ->values()
                ->all();
            $hasDetail = trim(strip_tags((string) @$data->details)) !== '' || $gallery !== [];
            $extraUrl = trim((string) @$data->url);

            return [
                'id' => $item->id,
                'label' => @$data->label,
                'date' => @$data->event_date,
                'title' => @$data->title,
                'seo_title' => trim((string) @$data->seo_title),
                'meta_description' => trim((string) @$data->meta_description),
                'summary' => @$data->summary,
                'details' => @$data->details,
                'gallery' => $gallery,
                'image' => $this->sectionImage('events_section', @$data->image, $fallbackImages[$index % count($fallbackImages)]),
                'has_detail' => $hasDetail,
                'extra_url' => $extraUrl !== '' ? $this->link($extraUrl) : null,
                'extra_text' => @$data->button_text ?: 'Learn more',
                // slider: events with details open their page, older link-only items keep their link
                'url' => $hasDetail || $extraUrl === '' ? route('events.show', $item->id) : $this->link($extraUrl),
                'button' => $hasDetail || $extraUrl === '' ? 'View details' : (@$data->button_text ?: 'Learn more'),
            ];
        })->all();
    }

    private function sectionImage(string $section, ?string $image, string $fallback): string
    {
        if ($image) {
            $path = 'assets/images/frontend/' . $section . '/' . $image;
            if (is_file(public_path($path))) {
                return asset($path);
            }
        }

        return asset($fallback);
    }

    private function link(?string $url): string
    {
        if (!$url) {
            return '#';
        }

        return Str::startsWith($url, ['http://', 'https://', '#', 'mailto:', 'tel:'])
            ? $url
            : url($url);
    }
}
