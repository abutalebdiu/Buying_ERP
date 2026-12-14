<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * The same form is not processed twice.
 *
 * `public/assets/admin/js/submit-guard.js` stops a second click in the browser and adds a token
 * (`_once`) to every POST form it guards. This is the half that does not depend on the browser
 * behaving: a request that comes in with a token this session has already used, for the same
 * address, is refused instead of run again — which is how a payment, a deposit or a transfer
 * posts twice (FUN-03 of docs/audit-2026-12-02.md).
 *
 * It acts only on a request that carries a well-formed token. Anything without one — an API
 * client, a form the script does not touch, a browser with JavaScript off — runs as it always
 * did, so this can never lock out a legitimate request.
 *
 * The token is released when the request did not do its work: a validation bounce, a refusal the
 * screen reported as an error, or a server error. Otherwise the person who fixes a typo and presses
 * Submit again — on a page the browser kept as it was — would be told their first, failed, attempt
 * had already gone through.
 */
class RejectDuplicateSubmission
{
    /** Longer than any request should take, shorter than anyone will sit on a page. */
    public const MINUTES = 10;

    public function handle(Request $request, Closure $next)
    {
        $token = $request->input('_once');

        if ($request->isMethodSafe() || !$request->hasSession() || !is_string($token)
            || !preg_match('/^[A-Za-z0-9-]{16,64}$/', $token)) {
            return $next($request);
        }

        // The address is part of the key because one form on a page can be pointed at several
        // actions (the delete-confirmation modal is reused for every row).
        $key = 'once:' . sha1($request->session()->getId() . '|' . $request->path() . '|' . $token);

        if (!Cache::add($key, 1, now()->addMinutes(self::MINUTES))) {
            return $this->refuse($request);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            Cache::forget($key);

            throw $e;
        }

        if ($this->didNotWork($request, $response)) {
            Cache::forget($key);
        }

        return $response;
    }

    private function refuse(Request $request)
    {
        $message = 'That form was already submitted, so it was not processed a second time.';

        if ($request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => $message], 409);
        }

        return back()->withNotify([['warning', $message]]);
    }

    /**
     * A bounce back to the form, an error notice, or a failure: the work was not done.
     *
     * Only what THIS request flashed counts (`_flash.new`). What an earlier request left behind is
     * still readable until a page consumes it, and reading that would mistake a successful request
     * for a failed one and hand its token back.
     */
    private function didNotWork(Request $request, $response): bool
    {
        if ($response->getStatusCode() >= 400) {
            return true;
        }

        $session = $request->session();
        $flashed = (array) $session->get('_flash.new', []);

        if (in_array('errors', $flashed, true)) {
            $errors = $session->get('errors');

            if ($errors && count($errors->all()) > 0) {
                return true;
            }
        }

        if (in_array('notify', $flashed, true)) {
            foreach ((array) $session->get('notify', []) as $notice) {
                if (($notice[0] ?? null) === 'error') {
                    return true;
                }
            }
        }

        return false;
    }
}
