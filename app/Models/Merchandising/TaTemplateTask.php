<?php

namespace App\Models\Merchandising;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class TaTemplateTask extends Model
{
    use Searchable;

    protected $table = 'ta_template_tasks';

    protected $guarded = ['id'];

    public function role()
    {
        return $this->belongsTo(\App\Models\Role::class, 'role_id');
    }
}
