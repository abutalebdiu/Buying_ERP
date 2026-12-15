<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\System\Attachment;
use App\Support\Attachments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Files on a record: add (many at once, from a computer or a phone camera), open, remove.
 * Each action checks the parent record's own permission, so whoever may see a record
 * sees its files, and whoever may edit it adds or removes them.
 */
class AttachmentController extends Controller
{
    public function store(Request $request, string $type, $id)
    {
        $record = $this->record($type, $id, true);

        $maxKb = (int) floor(Attachments::maxMb() * 1024);
        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['required', 'file', 'mimes:' . implode(',', Attachments::EXTENSIONS), 'max:' . $maxKb],
            'category' => ['nullable', 'string', 'in:' . implode(',', Attachments::CATEGORIES)],
        ], [
            'files.required' => 'Choose at least one file.',
            'files.max' => 'At most 10 files at a time.',
            'files.*.mimes' => 'Only these file kinds are taken: ' . implode(', ', Attachments::EXTENSIONS) . '.',
            'files.*.max' => 'Each file can be at most ' . rtrim(rtrim(number_format($maxKb / 1024, 1), '0'), '.') . ' MB.',
            'files.*.uploaded' => 'A file was too large for the server to take.',
        ]);

        $saved = 0;
        foreach ($request->file('files') as $file) {
            $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
            $ext = $ext === 'jpeg' ? 'jpg' : $ext;
            if (! in_array($ext, Attachments::EXTENSIONS, true)) {
                continue;
            }
            $name = Str::limit(preg_replace('/[^\pL\pN ._()-]+/u', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file', 150, '') . '.' . $ext;
            $path = $file->storeAs("attachments/$type/{$record->getKey()}", Str::uuid() . '.' . $ext, 'local');

            Attachment::create([
                'attachable_type' => $type,
                'attachable_id' => $record->getKey(),
                'category' => $request->input('category') ?: (in_array($ext, Attachments::IMAGES, true) ? 'Photo' : 'Document'),
                'file_path' => $path,
                'file_name' => $name,
                'mime' => $file->getMimeType(),
                'size_kb' => (int) ceil($file->getSize() / 1024),
                'status' => 'Active',
                'entry_id' => auth('admin')->id(),
            ]);
            $saved++;
        }

        $notify[] = $saved ? ['success', $saved . ' ' . ($saved === 1 ? 'file added' : 'files added')] : ['error', 'No file was added'];

        return back()->withNotify($notify);
    }

    public function download(Attachment $attachment)
    {
        $this->record($attachment->attachable_type, $attachment->attachable_id, false);

        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        $inline = $attachment->isImage() || $attachment->extension() === 'pdf';
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'"];

        return $inline
            ? Storage::disk('local')->response($attachment->file_path, $attachment->file_name, $headers)
            : Storage::disk('local')->download($attachment->file_path, $attachment->file_name, $headers);
    }

    public function destroy(Attachment $attachment)
    {
        $this->record($attachment->attachable_type, $attachment->attachable_id, true);

        // Soft delete: the file stays on disk so a mistaken removal can be restored from the database.
        $attachment->update(['deleted_id' => auth('admin')->id()]);
        $attachment->delete();

        $notify[] = ['success', 'File removed'];

        return back()->withNotify($notify);
    }

    private function record(string $type, $id, bool $change)
    {
        abort_unless(Attachments::has($type), 404);
        abort_unless($change ? Attachments::canChange($type) : Attachments::canView($type), 403);
        $record = Attachments::find($type, $id);
        abort_unless($record, 404);

        return $record;
    }
}
