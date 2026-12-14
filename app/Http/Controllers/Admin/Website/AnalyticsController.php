<?php

namespace App\Http\Controllers\Admin\Website;

use App\Http\Controllers\Controller;
use App\Lib\WebAnalytics;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $days = (int) $request->query('days', 30);
        if (!isset(WebAnalytics::RANGES[$days])) {
            $days = 30;
        }

        return view('admin.website_analytics.index', ['days' => $days, 'report' => WebAnalytics::report($days)]);
    }
}
