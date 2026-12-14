<?php

namespace App\Http\Controllers;

use App\Lib\Theme;
use Illuminate\Http\Request;

/**
 * One endpoint for all three portals.
 *
 * It saves against whichever guard is signed in, so the same switcher works in
 * the admin panel, the employee panel and the customer portal without three
 * copies of this logic. A guest gets a successful response and keeps the choice
 * in their own browser only — there is no account to store it against.
 */
class ThemeController extends Controller
{
    public function update(Request $request)
    {
        $request->validate([
            'theme_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_mode'  => ['nullable', 'in:' . implode(',', Theme::MODES)],
        ]);

        $account = Theme::account();

        if ($account) {
            if ($request->filled('theme_color')) {
                $account->theme_color = Theme::sanitizeColor($request->theme_color);
            }

            if ($request->filled('theme_mode')) {
                $account->theme_mode = Theme::sanitizeMode($request->theme_mode);
            }

            $account->save();
        }

        if ($request->ajax()) {
            return response()->json([
                'status'    => true,
                'persisted' => (bool) $account,
                'color'     => Theme::color(),
                'mode'      => Theme::mode(),
            ]);
        }

        return back()->withNotify([['success', 'Theme updated']]);
    }
}
