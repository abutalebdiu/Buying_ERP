<?php

namespace App\Models\Website;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;

class WebsiteLead extends Model
{
    public const STATUSES = ['New', 'Contacted', 'Won', 'Lost'];

    public const TYPES = ['inquiry' => 'Buyer inquiry', 'contact' => 'Contact', 'quote' => 'Quotation request'];

    protected $fillable = [
        'type', 'name', 'phone', 'email', 'company', 'country', 'subject', 'message',
        'product_id', 'product_name', 'quantity', 'ship_by', 'target_price',
        'source', 'referrer', 'landing_page',
    ];

    protected $casts = [
        'ship_by' => 'date',
        'target_price' => 'decimal:2',
    ];

    /** The ERP inquiry made from this lead, once someone has made one. */
    public function inquiry()
    {
        return $this->belongsTo(\App\Models\Costing\Inquiry::class, 'inquiry_id');
    }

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
