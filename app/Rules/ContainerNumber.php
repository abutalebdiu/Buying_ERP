<?php

namespace App\Rules;

use App\Support\Logistics;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A container number in ISO 6346 form (owner code, category U/J/Z, serial, check digit), not
 * already listed on the same shipment. Spaces and dashes are ignored, letters may be lower case.
 */
class ContainerNumber implements ValidationRule
{
    private ?int $exceptId;

    public function __construct(private $shipmentId = null, $except = null)
    {
        $this->exceptId = is_object($except) ? (int) $except->getKey() : (is_numeric($except) ? (int) $except : null);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($problem = Logistics::containerNoProblem($value)) {
            $fail($problem);

            return;
        }
        if (! is_numeric($this->shipmentId)) {
            return;
        }
        $no = Logistics::cleanContainerNo($value);
        $taken = DB::table('containers')->whereNull('deleted_at')->where('shipment_id', $this->shipmentId)->where('container_no', $no)
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))->exists();
        if ($taken) {
            $fail(__('Container :no is already on this shipment.', ['no' => $no]));
        }
    }
}
