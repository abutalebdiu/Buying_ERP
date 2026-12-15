<?php

namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\Board;
use App\Support\Security;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The management dashboard (design 7.16): a tab each for management, merchandising, commercial and accounts.
 * A user sees a tab only when they may open the screens behind it. Read only; nothing here writes to the books.
 */
class BoardController extends Controller
{
    public function index(Request $request)
    {
        $tabs = Board::tabs();
        $request->validate([
            'tab' => ['nullable', 'string', 'in:' . implode(',', array_keys(Board::TABS))],
            'month' => ['nullable', 'string', 'regex:/^20\d{2}-(0[1-9]|1[0-2])$/'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ], [], ['tab' => __('Tab'), 'month' => __('Month'), 'branch_id' => __('Branch')]);

        $tab = $request->query('tab', $tabs[0] ?? 'owner');
        if (! in_array($tab, $tabs, true)) {
            abort(403, __('You may not open this tab.'));
        }
        $month = $request->query('month', now()->format('Y-m'));
        $branchId = $request->filled('branch_id') ? (int) $request->query('branch_id') : null;

        $data = match ($tab) {
            'merchandising' => Board::merchandising($branchId),
            'commercial' => Board::commercial(),
            'accounts' => Board::accounts(),
            'owner' => Board::owner($month, $branchId),
            default => Board::management($month, $branchId),
        };
        $branches = DB::table('branches')->whereNull('deleted_at')->orderBy('name')->pluck('name', 'id');
        $home = Board::setting('dashboard.home');

        return view('admin.board.index', compact('tabs', 'tab', 'month', 'branchId', 'data', 'branches', 'home'));
    }

    /** Which page opens after sign-in. */
    public function settings(Request $request)
    {
        $data = $request->validate(['dashboard_home' => ['required', 'in:' . implode(',', array_keys(Board::HOMES))]], [],
            ['dashboard_home' => __(Board::SETTINGS['dashboard.home'][0])]);
        Security::saveSettings(['dashboard.home' => $data['dashboard_home']]);

        return redirect()->route('admin.board.index')->withNotify([['success', __('Dashboard setting saved.')]]);
    }
}
