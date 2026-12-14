<?php

namespace App\Models\Crm;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PartyAddress extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'party_addresses';

    protected $guarded = ['id'];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function country()
    {
        return $this->belongsTo(\App\Models\Setting\Country::class, 'country_id');
    }

    public function port()
    {
        return $this->belongsTo(\App\Models\Setting\Port::class, 'port_id');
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
