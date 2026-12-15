<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;

class AdminPermissionMiddleware {
    /**
     * Routes every signed-in admin may always reach.
     *
     * These are self-service: an admin's own profile, their own password, and
     * the dashboard they are sent to. None of them is a privileged operation,
     * and none has a row in `permissions`, so without this list the permission
     * check denied them to everyone except admin id 1.
     *
     * It also has to hold `admin.profile`, because that is where a denied
     * request is redirected: when profile was itself denied, any staff member
     * hitting a route they lacked ended up in a redirect loop rather than
     * seeing a refusal.
     */
    protected const ALWAYS_ALLOWED = [
        'admin.dashboard',
        'admin.profile',
        'admin.profile.update',
        'admin.password',
        'admin.password.update',
        'admin.logout',
        // My Security: my own two-step sign-in, my sign-ins open now, my sign-in history (design 7.16).
        'admin.mysecurity.index',
        'admin.mysecurity.mfastart',
        'admin.mysecurity.mfaconfirm',
        'admin.mysecurity.mfacodes',
        'admin.mysecurity.mfaoff',
        'admin.mysecurity.endsession',
        'admin.mysecurity.endothers',
        // Files on a record: AttachmentController checks the record's own show / update permission.
        'admin.attachment.store',
        'admin.attachment.download',
        'admin.attachment.destroy',
        'admin.attachment.portal',
        'admin.find',
        // My Approvals lists only the kinds the user holds the permission to act on.
        'admin.myapprovals.index',
        // Each user's own screen language.
        'admin.language',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next) {
        $admin = auth('admin')->user();
        if($admin->id != 1 && $admin->status == 0){
            auth('admin')->logout();
            $notify[]=['error','Your account has been blocked'];
            return back()->withNotify($notify);
        }

        if (in_array($request->route()?->getName(), self::ALWAYS_ALLOWED, true)) {
            return $next($request);
        }

        if (!Role::hasPermission()) {
            $notify[] = ['error', 'You do not have permission to access that page'];
            return redirect()->route('admin.dashboard')->withNotify($notify);
        }
        return $next($request);
    }
}
