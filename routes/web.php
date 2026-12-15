<?php

use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\WebController;
use App\Http\Controllers\WebLeadController;
use App\Http\Middleware\CaptureTrafficSource;
use App\Http\Middleware\CountCrawlers;
use Illuminate\Support\Facades\Route;

// SEC-04: a named POST, permission-checked. It was an unnamed GET closure with no adminPermission.
Route::middleware(['admin', 'adminPermission'])->post('/clear', \App\Http\Controllers\Admin\CacheClearController::class)->name('admin.cache.clear');

// Theme preference — one endpoint shared by the admin, employee and customer
// portals; it saves against whichever guard is signed in.
Route::post('/theme', [\App\Http\Controllers\ThemeController::class, 'update'])->name('theme.update');

// For search engines. Declared before the "/{slug}" catch-all.
Route::middleware(CountCrawlers::class)->group(function () {
    Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
    Route::get('/llms.txt', [SitemapController::class, 'llms'])->name('llms');
});

// Counts reported by the public pages
Route::post('/track/view', [WebLeadController::class, 'view'])->middleware('throttle:120,1,webview')->name('track.view');
Route::post('/track/search', [WebLeadController::class, 'search'])->middleware('throttle:30,1,websearch')->name('track.search');
Route::post('/track/click', [WebLeadController::class, 'click'])->middleware('throttle:60,1,webclick')->name('track.click');

// User Support
Route::controller(SupportController::class)->prefix('support')->name('support.')->group(function () {
    Route::get('/all', 'supportTicket')->name('index');
    Route::get('new', 'openSupport')->name('open');
    Route::post('create', 'storeSupport')->name('store');
    Route::get('view/{number}', 'viewSupport')->name('view');
    Route::post('reply/{number}', 'replySupport')->name('reply');
    Route::post('close/{number}', 'closeSupport')->name('close');
    Route::get('download/{number}', 'supportDownload')->name('download');
});


Route::controller(WebController::class)->middleware([CaptureTrafficSource::class, CountCrawlers::class])->group(function () {
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/contact', [WebLeadController::class, 'store'])->name('contact.submit');
    Route::get('/inquiry', 'inquiry')->name('inquiry');
    Route::post('/inquiry', [WebLeadController::class, 'store'])->name('inquiry.submit');

    Route::get('/aboutus', 'aboutus')->name('aboutus');
    Route::get('/products', 'products')->name('products');
    Route::get('/products/{id}', 'productShow')->whereNumber('id')->name('products.show');
    Route::get('/sourcing', 'sourcing')->name('sourcing');
    Route::get('/quality-compliance', 'quality')->name('quality');
    Route::get('/how-to-order', 'howToOrder')->name('how.to.order');
    Route::get('/faq', 'faq')->name('faq');

    // Pages of the old (machinery) website, sent to their nearest new page so old links and search results still work.
    Route::permanentRedirect('/solutions', '/how-to-order');
    Route::permanentRedirect('/partners', '/sourcing');
    Route::permanentRedirect('/events', '/');
    Route::permanentRedirect('/events/{id}', '/')->whereNumber('id');
    Route::permanentRedirect('/company-profile', '/aboutus');
    Route::permanentRedirect('/management-team', '/aboutus');

    //web
    Route::get('/change/{lang?}', 'changeLanguage')->name('lang');
    Route::get('cookie-policy', 'cookiePolicy')->name('cookie.policy');
    Route::get('/cookie/accept', 'cookieAccept')->name('cookie.accept');
    Route::post('subscribe', 'subscribe')->middleware('throttle:10,1,subscribe')->name('subscribe');
    Route::get('policy/{slug}/{id}', 'policyPages')->name('policy.pages');
    Route::get('/{slug}', 'pages')->name('pages');
    Route::get('/', 'index')->name('home');
});

// routes/auth.php was Laravel Breeze scaffolding, every line of it commented
// out. The user-facing auth routes live in routes/user.php.
