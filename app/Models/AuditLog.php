<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read side of `audit_logs`; written only by App\Lib\Audit. */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
}
