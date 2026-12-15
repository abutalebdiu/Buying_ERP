<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Support\Approvals;
use Illuminate\Support\Facades\Cache;

/**
 * My Approvals: one list of everything waiting for the signed-in user to approve, verify or post,
 * and what that user made that waits for someone else. Each kind shows only to holders of its
 * permission, so the page itself needs none (it is in the always-allowed list).
 */
class MyApprovalsController extends Controller
{
    public function index()
    {
        $me = (int) auth('admin')->id();
        Cache::forget('myApprovals.' . $me);

        return view('admin.system.myapprovals', [
            'pageTitle' => 'My Approvals',
            'groups' => Approvals::groups($me),
            'mine' => Approvals::groups($me, true),
        ]);
    }
}
