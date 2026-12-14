<?php

namespace App\Http\Controllers;

use App\Lib\LeadNotifier;
use App\Lib\TrafficSource;
use App\Lib\WebRecorder;
use App\Models\AdminNotification;
use App\Models\Setting\Frontend;
use App\Models\Website\WebsiteClick;
use App\Models\Website\WebsiteLead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** What the public pages send back: enquiries, page views, searches and link clicks. */
class WebLeadController extends Controller
{
    /** Enquiries one address may send in ten minutes. */
    private const LIMIT = 5;

    private const THANKS = 'Thank you! We have received your message and will contact you soon.';

    public function store(Request $request)
    {
        // A field people never see. A form filled in by a script usually has it.
        if ($request->filled('website_url')) {
            return back()->withNotify([['success', self::THANKS]]);
        }

        $input = $request->only(['type', 'name', 'phone', 'email', 'company', 'subject', 'message', 'product_id']);

        // Bangla digits are a normal way to type a phone number here.
        if (is_string($input['phone'] ?? null)) {
            $input['phone'] = trim(str_replace(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9), $input['phone']));
        }

        $quote = ($input['type'] ?? null) === 'quote';

        $validator = Validator::make($input, [
            'type'       => 'nullable|in:contact,quote',
            'name'       => 'required|string|max:120',
            'phone'      => ['nullable', 'required_without:email', 'string', 'regex:/^\+?[0-9(][0-9 ()\-]{5,24}$/'],
            'email'      => 'nullable|required_without:phone|email|max:190',
            'company'    => 'nullable|string|max:150',
            'subject'    => ($quote ? 'nullable' : 'required') . '|string|max:255',
            'message'    => ($quote ? 'nullable' : 'required') . '|string|max:3000',
            'product_id' => ($quote ? 'required' : 'nullable') . '|integer',
        ], [
            'phone.required_without' => 'Please give a phone number or an email address.',
            'email.required_without' => 'Please give a phone number or an email address.',
            'phone.regex'            => 'Please enter a valid phone number.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        if (!verifyCaptcha()) {
            return back()->withInput()->withNotify([['error', 'Invalid captcha provided']]);
        }

        $key = 'website-lead:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, self::LIMIT)) {
            return back()->withInput()->withNotify([['error', 'Too many messages. Please try again in a few minutes, or call us.']]);
        }

        // The product name comes from our own record, never from the form.
        $product = empty($data['product_id']) ? null
            : Frontend::where('data_keys', 'products.element')->find($data['product_id']);
        $productName = $product ? (@$product->data_values->name ?: @$product->data_values->title) : null;

        if ($quote && !$product) {
            return back()->withInput()->withNotify([['error', 'That product is no longer listed.']]);
        }

        RateLimiter::hit($key, 600);

        $lead = WebsiteLead::create(array_merge($data, TrafficSource::current($request), [
            'type'         => $data['type'] ?? 'contact',
            'product_id'   => $product?->id,
            'product_name' => $productName,
            'subject'      => ($data['subject'] ?? null) ?: Str::limit('Quotation request: ' . $productName, 250),
        ]));

        $notification = new AdminNotification();
        $notification->user_id = 0;
        $notification->title = 'New website lead from ' . Str::limit($lead->name, 60);
        $notification->click_url = urlPath('admin.websitelead.show', $lead->id);
        $notification->save();

        // After the page is sent, so a slow mail server never keeps the visitor waiting.
        if (LeadNotifier::recipients()) {
            dispatch(fn () => LeadNotifier::send($lead))->afterResponse();
        }

        $request->session()->regenerateToken();
        // Lets Analytics and the Pixel count the enquiry on the next page.
        $request->session()->flash('lead_sent', $lead->type);

        return back()->withNotify([['success', self::THANKS]]);
    }

    /** A page opened in a browser. Reported by script, so most robots are never counted. */
    public function view(Request $request)
    {
        $data = $request->validate(['page' => 'required|string|max:255']);

        WebRecorder::view($request, $data['page']);

        return response()->noContent();
    }

    /** A search made in the header box that did not go to the results page. */
    public function search(Request $request)
    {
        $data = $request->validate(['term' => 'required|string|max:80']);

        WebRecorder::search($request, $data['term']);

        return response()->noContent();
    }

    public function click(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:' . implode(',', array_keys(WebsiteClick::TYPES)),
            'page' => 'nullable|string|max:255',
        ]);

        if (WebRecorder::counts($request)) {
            WebsiteClick::create($data + ['source' => TrafficSource::current($request)['source']]);
        }

        return response()->noContent();
    }
}
