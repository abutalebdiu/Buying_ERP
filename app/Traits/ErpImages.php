<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Picture columns on generated screens (a style's photo ...). The controller lists them in
 * $imageColumns as column => folder under public/. The request has already checked the file
 * (type, size, pixels); here it is scaled down, saved under a random name and the old one removed.
 */
trait ErpImages
{
    protected function withImages(Request $request, array $data, $item = null): array
    {
        foreach ($this->imageColumns as $column => $folder) {
            unset($data[$column]);
            $old = $item?->{$column};

            if ($request->hasFile($column)) {
                $data[$column] = $this->saveErpImage($request->file($column), $folder);
            } elseif ($request->boolean("remove_{$column}")) {
                $data[$column] = null;
            } else {
                continue;
            }

            // Only once the new value is ready; the model is saved right after.
            if ($old) {
                File::delete(public_path($folder . '/' . basename($old)));
            }
        }

        return $data;
    }

    protected function saveErpImage(\Illuminate\Http\UploadedFile $file, string $folder): string
    {
        $path = public_path($folder);
        File::ensureDirectoryExists($path);

        // The extension comes from what the file contains, never from its name.
        $name = Str::random(24) . '.' . $file->guessExtension();

        (new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver()))
            ->decodePath($file->getRealPath())
            ->scaleDown(1200, 1200)
            ->save($path . DIRECTORY_SEPARATOR . $name);

        return $name;
    }
}
