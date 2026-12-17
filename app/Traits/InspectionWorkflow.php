<?php

namespace App\Traits;

use App\Support\Qc;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * An inspection takes its number from the system (INS-2026-0001), its sample size from its AQL plan and
 * lot (ISO 2859-1), and its defect counts from its defect lines. Finishing it works out pass or fail;
 * after that it is fixed: it is neither changed nor deleted, only followed by corrective actions.
 */
trait InspectionWorkflow
{
    public static function bootInspectionWorkflow(): void
    {
        static::creating(function ($inspection) {
            $inspection->code = $inspection->code ?: self::nextCode();
        });

        static::saving(function ($inspection) {
            if ($inspection->exists && $inspection->getOriginal('result') !== null) {
                $changed = array_diff(array_keys($inspection->getDirty()), ['status', 'edit_id', 'updated_at', 'remarks']);
                if ($changed === ['deleted_id'] || array_values($changed) === ['deleted_id']) {
                    throw ValidationException::withMessages(['result' => __('A finished inspection is kept as the record. It cannot be deleted.')]);
                }
                if ($changed) {
                    throw ValidationException::withMessages(['result' => __('A finished inspection is not changed. Write a corrective action, or inspect again.')]);
                }
            }
            if ($inspection->getOriginal('result') === null && $inspection->aql_plan_id && (float) $inspection->lot_qty >= 1) {
                $plan = Qc::plan((float) $inspection->lot_qty, $inspection->aql_plan_id);
                $inspection->sample_qty = $plan['sample'] ?? 0;
            }
            foreach (['critical', 'major', 'minor'] as $severity) {
                $inspection->{$severity} = (int) $inspection->{$severity};
            }
        });

        static::deleting(function ($inspection) {
            if ($inspection->result !== null) {
                throw ValidationException::withMessages(['result' => __('A finished inspection is kept as the record. It cannot be deleted.')]);
            }
            DB::table('inspection_defects')->where('inspection_id', $inspection->id)->delete();
        });
    }

    public static function nextCode(): string
    {
        $prefix = 'INS-' . now()->year . '-';
        $last = DB::table('inspections')->where('code', 'like', $prefix . '%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    /** Critical, major and minor = the defect lines added up by severity. */
    public function refreshCounts(): void
    {
        $sums = DB::table('inspection_defects')->where('inspection_id', $this->id)
            ->groupBy('severity')->selectRaw('severity, sum(qty) as qty')->pluck('qty', 'severity');
        $this->forceFill([
            'critical' => (int) ($sums['critical'] ?? 0), 'major' => (int) ($sums['major'] ?? 0), 'minor' => (int) ($sums['minor'] ?? 0),
        ])->saveQuietly();
    }

    public function samplingPlan(): array
    {
        return $this->aql_plan_id ? Qc::plan((float) $this->lot_qty, $this->aql_plan_id) : [];
    }

    /** Defects are recorded until the inspection is finished; corrective actions only after. */
    public function childLocked(string $child): bool
    {
        return $child === 'capas' ? $this->result === null : $this->result !== null;
    }

    /** A finished inspection is the record: its page offers no Edit or Delete. */
    public function getRecordLockedAttribute(): bool
    {
        return $this->result !== null;
    }

    public function getChildrenLockedAttribute(): bool
    {
        return $this->result !== null;
    }

    public function getResultLabelAttribute(): string
    {
        return $this->result ? __(Qc::RESULT_LABELS[$this->result ?? ''] ?? $this->result) : __('In progress');
    }

    public function getTypeLabelAttribute(): string
    {
        return __(Qc::TYPES[$this->type ?? ''] ?? (string) $this->type);
    }
}
