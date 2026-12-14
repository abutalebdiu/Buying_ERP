<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    use \App\Traits\ComparesNumericStrings;


    protected $casts = ['mail_config' => 'object', 'sms_config' => 'object', 'global_shortcodes' => 'object', 'web_seo' => 'array'];

    protected $hidden = ['email_template', 'mail_config', 'sms_config', 'system_info'];

    protected static function boot()
    {
        parent::boot();
        static::saved(function () {
            \Cache::forget('GeneralSetting');
        });
    }
}
