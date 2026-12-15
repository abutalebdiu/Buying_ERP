<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Support\GoLive;

/** System Health: the go-live check on a page (read-only), for the person setting the software up on cPanel. */
class SystemHealthController extends Controller
{
    public function index()
    {
        $checks = GoLive::checks();
        $groups = collect($checks)->groupBy('group');
        $count = GoLive::summary($checks);
        $hostMatches = parse_url((string) config('app.url'), PHP_URL_HOST) === request()->getHost();

        return view('admin.system.health.index', [
            'title' => 'System Health', 'basePath' => base_path(),
        ] + compact('groups', 'count', 'hostMatches'));
    }
}
