<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\GlobalSearch;
use Illuminate\Http\Request;

/** The top-bar search over record numbers (and a page for it, for phones and the Enter key). */
class FindController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = (string) ($request->validate(['q' => ['nullable', 'string', 'max:80']])['q'] ?? '');
        $groups = GlobalSearch::find($q, $request->wantsJson() ? 5 : 25);

        if ($request->wantsJson()) {
            return response()->json(['q' => $q, 'groups' => $groups]);
        }

        return view('admin.find', ['title' => 'Search'] + compact('q', 'groups'));
    }
}
