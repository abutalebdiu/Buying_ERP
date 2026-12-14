<?php

namespace App\Lib;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The record of who changed what, and who signed in.
 *
 * Every Eloquent create, update and delete made by a signed-in admin or
 * employee is written to `audit_logs`, with the values before and after. Rows
 * are only ever added.
 *
 * What it does NOT see: query-builder writes (`->delete()` on a relation,
 * `DB::table()`), which fire no model events. Where such a write destroys
 * something worth keeping, call record() beside it — Journal and the sale order
 * lines do.
 *
 * Nothing is logged from the console unless `audit.console` is set, so the
 * rolled-back harnesses and artisan commands leave no trace.
 */
class Audit
{
    /** Models that are themselves logs or housekeeping. */
    private const SKIP = ['AdminNotification', 'NotificationLog', 'UserLogin', 'AdminPasswordReset', 'PasswordReset'];

    /** Never stored, whatever the model. */
    private const SECRET = '/password|token|secret|ver_code|_config$/i';

    private const IGNORE = ['updated_at', 'edit_at'];

    private const MAX = 2000;

    public static function enabled(): bool
    {
        return !app()->runningInConsole() || config('audit.console') === true;
    }

    /** The model event listener. */
    public static function observe(string $event, Model $model): void
    {
        if (!str_starts_with($model::class, 'App\\Models\\') || in_array(class_basename($model), self::SKIP, true)) {
            return;
        }

        if ($event === 'updated') {
            $new = array_diff_key($model->getChanges(), array_flip(self::IGNORE));

            if (!$new) {
                return;
            }

            $old = [];

            foreach (array_keys($new) as $column) {
                $old[$column] = $model->getRawOriginal($column);
            }
        } else {
            $attributes = $model->getAttributes();
            [$old, $new] = $event === 'deleted' ? [$attributes, null] : [null, $attributes];
        }

        self::record($event, $model, $old, $new);
    }

    public static function record(string $event, Model $model, ?array $old, ?array $new): void
    {
        if (!self::enabled()) {
            return;
        }

        $admin    = Auth::guard('admin')->user();
        $employee = Auth::guard('employee')->user();

        if (!$admin && !$employee) {
            return;
        }

        try {
            DB::table('audit_logs')->insert([
                'admin_id'    => $admin?->id,
                'employee_id' => $employee?->id,
                'actor'       => mb_substr((string) ($admin?->name ?: $admin?->username ?: $employee?->name), 0, 120),
                'event'       => mb_substr($event, 0, 20),   // the column holds 20 characters
                // A plain table row wrapped in an anonymous model (settings, desks) is named by its table.
                'model'       => (new \ReflectionClass($model))->isAnonymous() ? \Illuminate\Support\Str::studly(\Illuminate\Support\Str::singular($model->getTable())) : class_basename($model),
                'record_id'   => is_numeric($model->getKey()) ? $model->getKey() : null,
                'old_values'  => self::encode($old),
                'new_values'  => self::encode($new),
                'route'       => request()->route()?->getName(),
                'ip'          => request()->ip(),
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            // A failure to log must not lose the business write; it is reported.
            report($e);
        }
    }

    public static function login(string $event, string $guard, $user = null, ?string $username = null): void
    {
        if (!self::enabled()) {
            return;
        }

        try {
            DB::table('login_logs')->insert([
                'guard'      => $guard,
                'user_id'    => $user?->getKey(),
                'username'   => mb_substr((string) ($username ?: $user?->username ?: $user?->emp_id ?: $user?->email), 0, 120),
                'event'      => $event,
                'ip'         => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function encode(?array $values): ?string
    {
        if ($values === null) {
            return null;
        }

        foreach ($values as $key => $value) {
            if (preg_match(self::SECRET, (string) $key)) {
                $values[$key] = '***';
            } elseif (is_string($value) && mb_strlen($value) > self::MAX) {
                $values[$key] = mb_substr($value, 0, self::MAX) . '…';
            }
        }

        return json_encode($values, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
