<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * The commercial invoice behind a presentation to the bank: final, drawn under this LC, of a
 * shipment that has left, and handed to the bank once.
 */
class LcSubmissionInvoice implements ValidationRule
{
    public function __construct(private $lcId, private $exceptId = null)
    {
        $this->exceptId = is_object($this->exceptId) ? $this->exceptId->getKey() : (is_numeric($this->exceptId) ? (int) $this->exceptId : null);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $ci = is_numeric($value) ? DB::table('commercial_invoices')->whereNull('deleted_at')->where('id', $value)->first() : null;
        if (! $ci) {
            return;
        }
        $stage = DB::table('shipments')->where('id', $ci->shipment_id)->value('stage');
        if (($ci->stage ?: 'draft') !== 'final') {
            $fail(__('Make the invoice final before it goes to the bank.'));
        } elseif (is_numeric($this->lcId) && (int) $ci->lc_id !== (int) $this->lcId) {
            $fail(__('This invoice is not drawn under this LC. Pick the LC on the invoice first.'));
        } elseif ($stage !== 'shipped') {
            $fail(__('The shipment of this invoice has not left yet (no bill of lading).'));
        } elseif (DB::table('lc_document_submissions')->whereNull('deleted_at')->where('commercial_invoice_id', $ci->id)
            ->when($this->exceptId, fn ($q) => $q->where('id', '!=', $this->exceptId))->exists()) {
            $fail(__('These documents are already with the bank.'));
        }
    }
}
