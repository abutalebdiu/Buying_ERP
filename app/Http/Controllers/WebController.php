<?php

namespace App\Http\Controllers;

use App\Constants\Status;
use App\Lib\Site;
use App\Models\Setting\Frontend;
use App\Models\Setting\Language;
use App\Models\Setting\Page;
use App\Models\Setting\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * The public, export-oriented website: what we make, where we source it, how
 * quality is checked, how a buyer orders, and the inquiry form that becomes an
 * ERP inquiry. All wording and pictures come from Website → Edit Website Content.
 */
class WebController extends Controller
{
    public function index()
    {
        return view('web.home', [
            'pageTitle' => Site::englishName(),
            'hero' => Site::content('hero_section'),
            'stats' => Site::elements('stats_section')->map(fn ($r) => [
                'value' => (string) @$r->data_values->value,
                'label' => (string) Site::t($r->data_values, 'label'),
            ])->filter(fn ($s) => $s['value'] !== '')->values(),
            'categories' => Site::categories()->where('depth', 0)->values(),
            'productContent' => Site::content('products'),
            'products' => Site::products()->take(6),
            'markets' => $this->markets(),
            'marketContent' => Site::content('markets_section'),
            'steps' => $this->steps(),
            'processContent' => Site::content('process_section'),
            'certificates' => $this->certificates(),
            'certContent' => Site::content('certifications_section'),
            'sourcing' => Site::content('sourcing_section'),
            'quality' => Site::content('quality_section'),
        ]);
    }

    public function products(Request $request)
    {
        $categories = Site::categories();
        $active = (int) $request->query('category');
        if (!$categories->firstWhere('id', $active)) {
            $active = 0;
        }
        $search = Str::limit(trim((string) $request->query('q')), 80, '');
        $ids = $active ? \App\Lib\ProductCategories::withDescendants($active, \App\Lib\ProductCategories::tree()) : [];

        $products = Site::products()
            ->when($active, fn ($items) => $items->filter(fn ($p) => in_array($p['category_id'], $ids, true)))
            ->when($search !== '', fn ($items) => $items->filter(fn ($p) => \App\Lib\ProductSearch::matches(
                $search,
                [$p['name'], $p['name_en'], $p['description'], $p['category'], $p['fabrics']],
            )))
            ->values();

        if ($search !== '' && !$active) {
            \App\Lib\WebRecorder::search($request, $search, $products->count());
        }

        return view('web.products', [
            'pageTitle' => 'Products',
            'productContent' => Site::content('products'),
            'products' => $products,
            'categories' => $categories,
            'active' => $active,
            'seoCategory' => $active ? $categories->firstWhere('id', $active) : null,
            'search' => $search,
        ]);
    }

    public function productShow($id)
    {
        Frontend::where('data_keys', 'products.element')->findOrFail($id);
        $all = Site::products();
        $product = $all->firstWhere('id', (int) $id);
        abort_if(!$product, 404);

        $others = $all->where('id', '!=', $product['id']);
        $related = $others->where('category_id', $product['category_id'])->merge($others)->unique('id')->take(3)->values();

        return view('web.product_show', [
            'pageTitle' => $product['name_en'],
            'product' => $product,
            'related' => $related,
        ]);
    }

    public function sourcing()
    {
        return view('web.sourcing', [
            'pageTitle' => 'Sourcing & Factories',
            'section' => Site::content('sourcing_section'),
            'points' => $this->points('sourcing_section'),
            'categories' => Site::categories()->where('depth', 0)->values(),
            'markets' => $this->markets(),
        ]);
    }

    public function quality()
    {
        return view('web.quality', [
            'pageTitle' => 'Quality & Compliance',
            'section' => Site::content('quality_section'),
            'points' => $this->points('quality_section'),
            'certContent' => Site::content('certifications_section'),
            'certificates' => $this->certificates(),
        ]);
    }

    public function howToOrder()
    {
        return view('web.how_to_order', [
            'pageTitle' => 'How to Order',
            'processContent' => Site::content('process_section'),
            'steps' => $this->steps(),
            'faqs' => $this->faqs()->take(6)->values()->all(),
        ]);
    }

    public function aboutus()
    {
        return view('web.aboutus', [
            'pageTitle' => 'About Us',
            'about' => Site::content('about_section'),
            'stats' => Site::elements('stats_section')->map(fn ($r) => [
                'value' => (string) @$r->data_values->value,
                'label' => (string) Site::t($r->data_values, 'label'),
            ])->filter(fn ($s) => $s['value'] !== '')->values(),
            'certificates' => $this->certificates(),
            'markets' => $this->markets(),
        ]);
    }

    public function contact()
    {
        return view('web.contact', [
            'pageTitle' => 'Contact',
            'contactContent' => Site::content('contact_section'),
        ]);
    }

    public function inquiry(Request $request)
    {
        $products = Site::products();

        return view('web.inquiry', [
            'pageTitle' => 'Send an Inquiry',
            'inquiryContent' => Site::content('inquiry_section'),
            'products' => $products,
            'categories' => Site::categories(),
            // Set when the visitor came from a product page.
            'product' => $products->firstWhere('id', (int) $request->query('product')),
            'countries' => \App\Lib\Countries::names(),
        ]);
    }

    public function faq()
    {
        $faqs = $this->faqs()->all();
        abort_if(!$faqs, 404);

        return view('web.faq', [
            'pageTitle' => 'FAQ',
            'faqContent' => Site::content('faq_section'),
            'faqs' => $faqs,
        ]);
    }

    public function changeLanguage($lang = null)
    {
        if (!Language::where('code', $lang)->exists()) {
            $lang = Language::where('is_default', Status::ENABLE)->value('code') ?: 'en';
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
        $title = $policy->lang('title');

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
        $validator = validator()->make($request->all(), [
            'email' => 'required|email|max:190|unique:subscribers,email',
        ], [
            'email.unique' => 'You have already subscribed',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->getMessages()]);
        }

        $subscribe = new Subscriber();
        $subscribe->email = $request->email;
        $subscribe->save();

        return response()->json(['success' => true, 'message' => 'Thanks for subscribing — we will keep you posted.']);
    }

    /** @return array<int, array{country:string,region:string,note:string}> */
    private function markets(): array
    {
        return Site::elements('markets_section')->map(fn ($r) => [
            'country' => (string) Site::t($r->data_values, 'country'),
            'region' => (string) @$r->data_values->region,
            'note' => (string) Site::t($r->data_values, 'note'),
        ])->filter(fn ($m) => $m['country'] !== '')->values()->all();
    }

    private function steps(): array
    {
        return Site::elements('process_section')->map(fn ($r) => [
            'title' => (string) Site::t($r->data_values, 'title'),
            'text' => (string) Site::t($r->data_values, 'text'),
            'duration' => (string) Site::t($r->data_values, 'duration'),
        ])->filter(fn ($s) => $s['title'] !== '')->values()->all();
    }

    private function certificates(): array
    {
        return Site::elements('certifications_section')->map(fn ($r) => [
            'name' => (string) @$r->data_values->name,
            'text' => (string) Site::t($r->data_values, 'text'),
            'logo' => Site::image('certifications_section', @$r->data_values->logo),
        ])->filter(fn ($c) => $c['name'] !== '')->values()->all();
    }

    private function points(string $section): array
    {
        return Site::elements($section)->map(fn ($r) => [
            'title' => (string) Site::t($r->data_values, 'title'),
            'value' => (string) Site::t($r->data_values, 'value'),
            'text' => (string) Site::t($r->data_values, 'text'),
        ])->filter(fn ($p) => $p['title'] !== '')->values()->all();
    }

    private function faqs()
    {
        return Site::elements('faq_section')->map(fn ($item) => [
            'question' => trim((string) Site::t($item->data_values, 'question')),
            'answer' => trim(strip_tags((string) Site::t($item->data_values, 'answer'))),
        ])->filter(fn ($faq) => $faq['question'] !== '' && $faq['answer'] !== '')->values();
    }
}
