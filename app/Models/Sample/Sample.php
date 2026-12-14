<?php

namespace App\Models\Sample;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sample extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'samples';

    protected $guarded = ['id'];

    protected $casts = [
        'qty' => 'decimal:3',
        'required_on' => 'date',
        'sent_on' => 'date',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function style()
    {
        return $this->belongsTo(\App\Models\Sample\Style::class, 'style_id');
    }

    public function sampleType()
    {
        return $this->belongsTo(\App\Models\Sample\SampleType::class, 'sample_type_id');
    }

    public function factory()
    {
        return $this->belongsTo(\App\Models\User::class, 'factory_id');
    }

    public function merchandiser()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'merchandiser_id');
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
