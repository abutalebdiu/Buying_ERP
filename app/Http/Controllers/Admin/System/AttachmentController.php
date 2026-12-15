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

        $request->validate(Attachments::uploadRules() + [
            'category' => ['nullable', 'string', 'in:' . implode(',', Attachments::CATEGORIES)],
        ], Attachments::uploadMessages());

        $saved = Attachments::save($request->file('files'), $type, (int) $record->getKey(), $request->input('category') ?: null, auth('admin')->id());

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

    /** Show or hide a staff file in the buyer / factory portal (only on records the portal shows). */
    public function portal(Attachment $attachment)
    {
        $this->record($attachment->attachable_type, $attachment->attachable_id, true);
        abort_unless(in_array($attachment->attachable_type, \App\Support\Portal::FILE_TYPES, true), 404);

        if ($attachment->party_id) {
            return back()->withNotify([['error', 'This file came from the party itself, so it always shows to them.']]);
        }

        $attachment->forceFill(['portal' => ! $attachment->portal, 'edit_id' => auth('admin')->id()])->save();

        return back()->withNotify([['success', $attachment->portal ? 'File now shows in the portal' : 'File hidden from the portal']]);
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
