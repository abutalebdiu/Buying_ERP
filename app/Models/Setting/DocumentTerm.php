<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Model;

/** One reusable term in the "Terms & Conditions" library. */
class DocumentTerm extends Model
{
    /** Printed documents a term can be offered on. */
    public const TYPES = [
        'quotation'   => 'Quotation',
        'order'       => 'Invoice (Sale Order)',
        'challan'     => 'Challan',
        'requisition' => 'Requisition',
        'purchase'    => 'Purchase',
    ];

    protected $fillable = ['title', 'body', 'applies_to', 'is_default', 'status', 'sort_order'];

    protected $casts = [
        'applies_to' => 'array',
        'is_default' => 'boolean',
        'status'     => 'boolean',
    ];

    public function scopeFor($query, string $type)
    {
        return $query->where('status', true)
            ->whereJsonContains('applies_to', $type)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
