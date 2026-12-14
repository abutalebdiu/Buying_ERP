<?php

namespace App\Traits;

/**
 * A party's bank account must be checked again whenever the account itself changes,
 * because a changed account number is the usual way payment fraud starts.
 */
trait ResetsBankVerification
{
    protected static function bootResetsBankVerification(): void
    {
        static::saving(function ($model) {
            if ($model->exists && $model->isDirty(['bank_name', 'account_name', 'account_no', 'swift', 'currency_id'])) {
                $model->verified_by = null;
            }
        });
    }
}
