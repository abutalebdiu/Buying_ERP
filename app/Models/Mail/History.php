<?php

namespace App\Models\Mail;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class History extends Model
{
    use HasFactory;

    // The badge used `Status::CONTINUE` / `Status::COMPLETED`, which do not exist, so any row that
    // was not pending was a fatal error. The states live here, with the model that owns them.
    public const PENDING   = 0;
    public const SENDING   = 1;
    public const COMPLETED = 2;
    public const FAILED    = 3;

    protected $guarded = ["id"];

    public function statusBadge(): Attribute
    {
        return new Attribute(function () {
            return match ((int) $this->status) {
                self::SENDING   => '<span class="badge bg-primary">' . e(trans("Sending")) . '</span>',
                self::COMPLETED => '<span class="badge bg-success">' . e(trans("Successful")) . '</span>',
                self::FAILED    => '<span class="badge bg-danger">' . e(trans("Failed")) . '</span>',
                default         => '<span class="badge bg-warning">' . e(trans("Pending")) . '</span>',
            };
        });
    }
}
