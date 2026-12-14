<?php

namespace App\Models\Crm;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class BuyerVisitMember extends Model
{
    use Searchable;

    protected $table = 'buyer_visit_members';

    protected $guarded = ['id'];
}
