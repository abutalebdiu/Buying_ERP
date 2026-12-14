<?php

namespace App\Models\Commercial;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProformaInvoice extends Model
{
    use Searchable, SoftDeletes, \App\Traits\ExportDocument;

    protected $table = 'proforma_invoices';

    protected $guarded = ['id'];

    protected $casts = [
        'pi_date' => 'date',
        'valid_until' => 'date',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
        'total' => 'decimal:4',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order\Order::class, 'order_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
    }

    public function incoterm()
    {
        return $this->belongsTo(\App\Models\Setting\Incoterm::class, 'incoterm_id');
    }

    public function paymentTerm()
    {
        return $this->belongsTo(\App\Models\Setting\PaymentTerm::class, 'payment_term_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'deleted_id');
    }
}
