<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A file kept against a record (see App\Support\Attachments for which records).
 * attachable_type holds the record's short key (e.g. "lc"), not a class name.
 */
class Attachment extends Model
{
    use SoftDeletes;

    protected $table = 'attachments';

    protected $guarded = ['id'];

    public function scopeFor($query, string $key, int $id)
    {
        return $query->where('attachable_type', $key)->where('attachable_id', $id);
    }

    public function extension(): string
    {
        return strtolower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION));
    }

    public function isImage(): bool
    {
        return in_array($this->extension(), \App\Support\Attachments::IMAGES, true);
    }

    public function uploader()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'entry_id');
    }
}
