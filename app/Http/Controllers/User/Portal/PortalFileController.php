<?php

namespace App\Http\Controllers\User\Portal;

use App\Http\Controllers\Controller;
use App\Models\System\Attachment;
use App\Support\Portal;
use Illuminate\Support\Facades\Storage;

/** Opens a file in the buyer or factory portal, only if it is shown there and belongs to this party's record. */
class PortalFileController extends Controller
{
    public function show($id)
    {
        $file = Attachment::query()->findOrFail((int) $id);
        abort_unless(Portal::fileAllowed($file, auth()->user()), 404);
        abort_unless(Storage::disk('local')->exists($file->file_path), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'"];

        return ($file->isImage() || $file->extension() === 'pdf')
            ? Storage::disk('local')->response($file->file_path, $file->file_name, $headers)
            : Storage::disk('local')->download($file->file_path, $file->file_name, $headers);
    }
}
