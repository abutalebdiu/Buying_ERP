<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;

/**
 * The top bar's "Cache Clear" button (SEC-04). It was an unnamed GET closure with only the
 * `admin` middleware: no permission row, no blocked-admin check, and any page an admin
 * visited could fire it with an <img src>. Now a named POST behind `adminPermission`, and
 * restricted to the top role by App\Lib\PermissionPolicy::PRIVILEGED.
 */
class CacheClearController extends Controller
{
    public function __invoke()
    {
        Artisan::call('optimize:clear');

        return back()->withNotify([['success', 'Caches cleared.']]);
    }
}
