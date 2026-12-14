<?php


namespace App\Traits;

use Illuminate\Support\Facades\Storage;

trait FileUpload
{
    /**
     * Keeps an uploaded document OUTSIDE public/ (SEC-11) and returns where, relative to the
     * `local` disk. It used to land in public/assets/documents/ as `<slug>-<4 digits>.<ext>`,
     * which anybody could guess and download without signing in. Only the application reads it
     * back (the mail job attaches it); nothing links to it.
     */
    public function fileUpload($query, $old = null): string
    {
        $allowExt = ['jpeg', 'png', 'jpg', 'gif', 'pdf'];
        $ext = strtolower($query->getClientOriginalExtension());

        if ($query->getSize() > 5100000) {
            abort('406', "max file size:5MB");
        }

        if (!in_array($ext, $allowExt)) {
            abort('406', "only allow : jpeg, png, jpg, gif, pdf");
        }

        // the stored extension comes from the file's content when it can be read
        $real = strtolower((string) $query->guessExtension());
        if ($real === 'jpeg') {
            $real = 'jpg';
        }
        if ($real !== '' && !in_array($real, $allowExt)) {
            abort('406', "only allow : jpeg, png, jpg, gif, pdf");
        }

        if ($old != null) {
            self::deleteImage($old);
        }

        $name = bin2hex(random_bytes(16)) . '.' . ($real ?: ($ext === 'jpeg' ? 'jpg' : $ext));

        $stored = Storage::disk('local')->putFileAs('mail-attachments', $query, $name);

        return $stored ?: '';
    }

    protected function deleteImage($path)
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
