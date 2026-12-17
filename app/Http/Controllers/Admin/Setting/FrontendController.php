<?php

namespace App\Http\Controllers\Admin\Setting;


use App\Lib\CmsText;
use Illuminate\Http\Request;
use App\Rules\FileTypeValidate;
use App\Models\Setting\Frontend;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;

class FrontendController extends Controller
{


    /** The old SEO form fed a layout the public site no longer uses. */
    public function seoEdit()
    {
        return to_route('admin.websiteseo.index');
    }

    public function frontendContent(Request $request, $key)
    {
        // The type has to be known before anything is cleaned: it is what
        // `sections.json` files the field declarations under, and the
        // declaration is what says whether a field may hold HTML at all.
        $type = $request->type;
        if (!$type) {
            abort(404);
        }

        $inputContentValue = [];
        $valInputs = $request->except(
            '_token',
            'image_input',
            'video_input',
            'remove_video',
            'document_input',
            'remove_document',
            'gallery_input',
            'remove_gallery',
            'key',
            'status',
            'type',
            'id',
            'has_image',
            'has_video',
            'has_document',
            'has_gallery'
        );
        foreach ($valInputs as $keyName => $input) {
            if (is_array($input)) {
                // Id lists (`multi-select-from:`) and filenames. Never markup,
                // whatever arrives — so plain, every level down.
                array_walk_recursive($input, function (&$v) {
                    if (is_string($v)) {
                        $v = CmsText::plain($v);
                    }
                });
                $inputContentValue[$keyName] = $input;
                continue;
            }
            $inputContentValue[$keyName] = CmsText::sanitize($input, @getPageSections()->$key->$type->$keyName);
        }

        $imgJson = @getPageSections()->$key->$type->images;
        $videoJson = @getPageSections()->$key->$type->videos;
        $documentJson = @getPageSections()->$key->$type->documents;
        $galleryJson = @getPageSections()->$key->$type->galleries;
        $validationRule = [];
        $validationMessage = [];
        foreach ($request->except('_token', 'video_input', 'remove_video', 'document_input', 'remove_document', 'gallery_input', 'remove_gallery') as $inputField => $val) {
            if ($inputField == 'has_gallery' && $galleryJson) {
                foreach ($galleryJson as $galKey => $galConfig) {
                    $validationRule['gallery_input.' . $galKey] = ['nullable', 'array', 'max:' . (@$galConfig->max_files ?: 30)];
                    $validationRule['gallery_input.' . $galKey . '.*'] = ['image', 'mimes:jpg,jpeg,png,webp', 'max:' . (@$galConfig->max_kb ?: 10240)];
                    $validationMessage['gallery_input.' . $galKey . '.*.image'] = 'Each gallery file must be an image';
                    $validationMessage['gallery_input.' . $galKey . '.*.max'] = 'Each gallery image may not be larger than ' . round((@$galConfig->max_kb ?: 10240) / 1024) . ' MB';
                }
                continue;
            }
            if ($inputField == 'has_document' && $documentJson) {
                foreach ($documentJson as $docKey => $docConfig) {
                    $types = array_map('trim', explode(',', @$docConfig->types ?: 'pdf'));
                    $maxSize = @$docConfig->max ?: 51200;
                    $validationRule['document_input.' . $docKey] = ['nullable', 'file', 'max:' . $maxSize, new FileTypeValidate($types)];
                    $validationMessage['document_input.' . $docKey . '.max'] = keyToTitle($docKey) . ' may not be larger than ' . round($maxSize / 1024) . ' MB';
                }
                continue;
            }
            if ($inputField == 'has_image' && $imgJson) {
                foreach ($imgJson as $imgValKey => $imgJsonVal) {
                    $validationRule['image_input.' . $imgValKey] = ['nullable', 'image', new FileTypeValidate(['jpg', 'jpeg', 'png'])];
                    $validationMessage['image_input.' . $imgValKey . '.image'] = keyToTitle($imgValKey) . ' must be an image';
                    $validationMessage['image_input.' . $imgValKey . '.mimes'] = keyToTitle($imgValKey) . ' file type not supported';
                }
                continue;
            } elseif ($inputField == 'has_video' && $videoJson) {
                foreach ($videoJson as $videoKey => $videoConfig) {
                    $types = array_map('trim', explode(',', @$videoConfig->types ?: 'mp4,webm,ogg'));
                    $maxSize = @$videoConfig->max ?: 102400;
                    $validationRule['video_input.' . $videoKey] = [
                        'nullable',
                        'file',
                        'max:' . $maxSize,
                        new FileTypeValidate($types),
                    ];
                    $validationMessage['video_input.' . $videoKey . '.max'] = keyToTitle($videoKey) . ' may not be larger than ' . round($maxSize / 1024) . ' MB';
                }
                continue;
            } elseif ($inputField == 'seo_image') {
                $validationRule['image_input'] = ['nullable', 'image', new FileTypeValidate(['jpeg', 'jpg', 'png'])];
                continue;
            }
            $fieldType = @getPageSections()->$key->$type->$inputField;
            $isOptional = is_string($fieldType)
                && (str_ends_with($fieldType, '-optional') || str_starts_with($fieldType, 'select-from:') || str_starts_with($fieldType, 'multi-select-from:'));
            $validationRule[$inputField] = $isOptional ? 'nullable' : 'required';
        }
        $request->validate($validationRule, $validationMessage, ['image_input' => 'image']);
        if ($request->id) {
            $content = Frontend::findOrFail($request->id);
        } else {
            $content = Frontend::where('data_keys', $key . '.' . $request->type)->first();
            if (!$content || $request->type == 'element') {
                $content = new Frontend();
                $content->data_keys = $key . '.' . $request->type;
                $content->save();
            }
        }
        if ($type == 'data') {
            $inputContentValue['image'] = @$content->data_values->image;
            if ($request->hasFile('image_input')) {
                try {
                    $inputContentValue['image'] = fileUploader($request->image_input, getFilePath('seo'), getFileSize('seo'), @$content->data_values->image);
                } catch (\Exception $exp) {
                    $notify[] = ['error', 'Couldn\'t upload the image'];
                    return back()->withNotify($notify);
                }
            }
        } else {

            if ($imgJson) {
                foreach ($imgJson as $imgKey => $imgValue) {
                    $imgData = @$request->image_input[$imgKey];
                    if ($imgData && is_file($imgData)) {
                        try {
                            $inputContentValue[$imgKey] = $this->storeImage($imgJson, $type, $key, $imgData, $imgKey, @$content->data_values->$imgKey);
                        } catch (\Exception $exp) {
                            $notify[] = ['error', 'Couldn\'t upload the image'];
                            return back()->withNotify($notify);
                        }
                    } else if (isset($content->data_values->$imgKey)) {
                        $inputContentValue[$imgKey] = $content->data_values->$imgKey;
                    }
                }
            }

            if ($videoJson) {
                foreach ($videoJson as $videoKey => $videoConfig) {
                    $oldVideo = @$content->data_values->$videoKey;

                    if ($request->boolean('remove_video.' . $videoKey)) {
                        $this->deleteVideo($key, $oldVideo);
                        $oldVideo = null;
                    }

                    $video = $request->file('video_input.' . $videoKey);
                    if ($video && $video->isValid()) {
                        try {
                            $inputContentValue[$videoKey] = $this->storeVideo($key, $video, $oldVideo);
                        } catch (\Exception $exp) {
                            $notify[] = ['error', 'Couldn\'t upload the video'];
                            return back()->withNotify($notify);
                        }
                    } elseif ($oldVideo) {
                        $inputContentValue[$videoKey] = $oldVideo;
                    }
                }
            }

            if ($documentJson) {
                foreach ($documentJson as $docKey => $docConfig) {
                    $oldDoc = @$content->data_values->$docKey;

                    if ($request->boolean('remove_document.' . $docKey)) {
                        $this->deleteDocument($key, $oldDoc);
                        $oldDoc = null;
                    }

                    $doc = $request->file('document_input.' . $docKey);
                    if ($doc && $doc->isValid()) {
                        try {
                            $this->deleteDocument($key, $oldDoc);
                            $directory = public_path('assets/documents/frontend/' . $key);
                            File::ensureDirectoryExists($directory);
                            $filename = uniqid($key . '_', true) . '.pdf';
                            $doc->move($directory, $filename);
                            $inputContentValue[$docKey] = $filename;
                        } catch (\Exception $exp) {
                            $notify[] = ['error', 'Couldn\'t upload the document'];
                            return back()->withNotify($notify);
                        }
                    } elseif ($oldDoc) {
                        $inputContentValue[$docKey] = $oldDoc;
                    }
                }
            }

            if ($galleryJson) {
                foreach ($galleryJson as $galKey => $galConfig) {
                    $kept = array_values(array_diff(
                        (array) @$content->data_values->$galKey,
                        array_map('basename', (array) $request->input('remove_gallery.' . $galKey, []))
                    ));
                    foreach (array_diff((array) @$content->data_values->$galKey, $kept) as $gone) {
                        $this->deleteGalleryFile($key, $gone);
                    }
                    foreach ((array) $request->file('gallery_input.' . $galKey) as $upload) {
                        if (!$upload || !$upload->isValid() || count($kept) >= (@$galConfig->max_files ?: 30)) {
                            continue;
                        }
                        try {
                            $kept[] = $this->storeGalleryImage($key, $upload);
                        } catch (\Exception $exp) {
                            $notify[] = ['error', 'Couldn\'t upload one of the gallery images'];
                            return back()->withNotify($notify);
                        }
                    }
                    $inputContentValue[$galKey] = $kept;
                }
            }
        }
        $content->data_values = $inputContentValue;

        $content->save();
        $notify[] = ['success', 'Content updated successfully'];
        return back()->withNotify($notify);
    }

    public function frontendSections($key)
    {

        $section = @getPageSections()->$key;
        abort_if(!$section || !$section->builder, 404);
        $content = Frontend::where('data_keys', $key . '.content')->orderBy('id', 'desc')->first();
        $elements = Frontend::where('data_keys', $key . '.element')->orderBy('id')->orderBy('id', 'desc')->get();
        return view('admin.frontend.index', compact('section', 'content', 'elements', 'key'));
    }


    protected function storeImage($imgJson, $type, $key, $image, $imgKey, $old_image = null)
    {
        $path = 'assets/images/frontend/' . $key;
        if ($type == 'element' || $type == 'content') {
            $size = @$imgJson->$imgKey->size;
            $thumb = @$imgJson->$imgKey->thumb;
        } else {
            $path = getFilePath($key);
            $size = getFileSize($key);
            $thumb = @fileManager()->$key()->thumb;
        }
        return fileUploader($image, $path, $size, $old_image, $thumb);
    }

    protected function storeVideo(string $key, $video, ?string $oldVideo = null): string
    {
        $directory = public_path('assets/videos/frontend/' . $key);
        File::ensureDirectoryExists($directory);
        $this->deleteVideo($key, $oldVideo);

        $filename = uniqid($key . '_', true) . '.' . strtolower($video->getClientOriginalExtension());
        $video->move($directory, $filename);

        return $filename;
    }

    protected function storeGalleryImage(string $key, $upload): string
    {
        $directory = public_path('assets/images/frontend/' . $key . '/gallery');
        File::ensureDirectoryExists($directory);

        $ext = strtolower($upload->getClientOriginalExtension());
        $ext = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'jpg';
        $filename = uniqid('g_', true) . '.' . $ext;

        $image = (new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver()))->decodeSplFileInfo($upload);
        $image->scaleDown(width: 1800);
        $image->save($directory . '/' . $filename);

        return $filename;
    }

    protected function deleteGalleryFile(string $key, ?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $path = public_path('assets/images/frontend/' . $key . '/gallery/' . basename($filename));
        if (File::isFile($path)) {
            File::delete($path);
        }
    }

    protected function deleteDocument(string $key, ?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $path = public_path('assets/documents/frontend/' . $key . '/' . basename($filename));
        if (File::isFile($path)) {
            File::delete($path);
        }
    }

    protected function deleteVideo(string $key, ?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $path = public_path('assets/videos/frontend/' . $key . '/' . basename($filename));
        if (File::isFile($path)) {
            File::delete($path);
        }
    }

    public function frontendElement($key, $id = null)
    {
        $section = @getPageSections()->$key;
        if (!$section) {
            return abort(404);
        }

        unset($section->element->modal);
        $title = $section->name . ' Items';
        if ($id) {
            $data = Frontend::findOrFail($id);
            return view('admin.frontend.element', compact('section', 'key', 'title', 'data'));
        }
        return view('admin.frontend.element', compact('section', 'key', 'title'));
    }

    public function remove($id)
    {
        $content = Frontend::findOrFail($id);
        $key = explode('.', $content->data_keys)[0];
        $type = explode('.', $content->data_keys)[1] ?? null;
        $section = @getPageSections()->$key;
        $images = @$section->$type->images;
        $videos = @$section->$type->videos;
        $documents = @$section->$type->documents;
        $galleries = @$section->$type->galleries;

        if ($images) {
            foreach ($images as $imageKey => $imageConfig) {
                $filename = @$content->data_values->$imageKey;
                if ($filename) {
                    $path = public_path('assets/images/frontend/' . $key . '/' . $filename);
                    if (File::isFile($path)) {
                        File::delete($path);
                    }
                }
            }
        }

        if ($videos) {
            foreach ($videos as $videoKey => $videoConfig) {
                $this->deleteVideo($key, @$content->data_values->$videoKey);
            }
        }

        if ($documents) {
            foreach ($documents as $docKey => $docConfig) {
                $this->deleteDocument($key, @$content->data_values->$docKey);
            }
        }

        if ($galleries) {
            foreach ($galleries as $galKey => $galConfig) {
                foreach ((array) @$content->data_values->$galKey as $file) {
                    $this->deleteGalleryFile($key, $file);
                }
            }
        }

        $content->delete();
        $notify[] = ['success', 'Content deleted successfully'];

        return back()->withNotify($notify);
    }

}
