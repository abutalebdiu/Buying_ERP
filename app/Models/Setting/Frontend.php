<?php

namespace App\Models\Setting;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Session;

class Frontend extends Model
{
    protected $casts = [
        'data_values' => 'object',
    ];

    public static function scopeGetContent($data_keys)
    {
        return Frontend::where('data_keys', $data_keys);
    }

    /**
     * A field in the visitor's language: `title_bn` when the site is shown in
     * Bangla and that field has been filled, otherwise the main (English) one.
     */
    public function lang($colum = null)
    {
        if (!$colum) {
            return 'Colum name empty';
        }

        return \App\Lib\Site::t($this->data_values, $colum);
    }
}
