<?php

namespace App\Models\Website;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;

class WebsiteLead extends Model
{
    public const STATUSES = ['New', 'Contacted', 'Won', 'Lost'];

    public const TYPES = ['contact' => 'Contact', 'quote' => 'Quotation request'];

    protected $fillable = [
        'type', 'name', 'phone', 'email', 'company', 'subject', 'message',
        'product_id', 'product_name', 'source', 'referrer', 'landing_page',
    ];

    public function handler()
    {
        return $this->belongsTo(Admin::class, 'handled_by');
    }

    /** The number as wa.me wants it: digits only, with the country code. */
    public function whatsappNumber(): ?string
    {
        return \App\Lib\WhatsApp::number($this->phone);
    }
}
