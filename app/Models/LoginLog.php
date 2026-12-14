<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read side of `login_logs`; written only by App\Lib\Audit. */
class LoginLog extends Model
{
    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime'];
}
