<?php

namespace App\Models;

use App\Traits\GlobalStatus;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    use Searchable, GlobalStatus;

    protected $guard = 'admin';

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password_changed_at' => 'datetime',
    ];

    /** The hash before this save, so it can go into the password history once the save is done. */
    private ?string $previousHash = null;

    protected static function booted(): void
    {
        static::saving(function (Admin $admin) {
            if ($admin->isDirty('password')) {
                $admin->previousHash = $admin->exists ? $admin->getOriginal('password') : null;
                $admin->password_changed_at = now();
            }
        });
        static::saved(function (Admin $admin) {
            if ($admin->wasChanged('password') || $admin->wasRecentlyCreated) {
                \App\Support\Security::passwordChanged($admin, $admin->previousHash);
                // Other browsers signed in with the old password are ended (this one stays).
                if (! $admin->wasRecentlyCreated && \Illuminate\Support\Facades\Schema::hasTable('admin_sessions')) {
                    $mine = auth('admin')->id() === $admin->id && request()->hasSession() ? request()->session()->get('admin_sess_key') : null;
                    \Illuminate\Support\Facades\DB::table('admin_sessions')->where('admin_id', $admin->id)->whereNull('ended_at')
                        ->when($mine, fn ($q) => $q->where('session_key', '!=', $mine))
                        ->update(['ended_at' => now(), 'end_reason' => 'password', 'ended_by' => auth('admin')->id()]);
                }
                $admin->previousHash = null;
            }
        });
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}
