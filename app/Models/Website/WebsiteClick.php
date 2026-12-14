<?php

namespace App\Models\Website;

use Illuminate\Database\Eloquent\Model;

class WebsiteClick extends Model
{
    public const TYPES = ['call' => 'Call', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'map' => 'Map'];

    public const UPDATED_AT = null;

    protected $fillable = ['type', 'page', 'source'];
}
