<?php

namespace App\Http\Controllers\Admin\Account;

class SupplierSettlementController extends SettlementController
{
    protected function party(): string
    {
        return 'supplier';
    }

    protected function moduleId(): int
    {
        return 35;
    }
}
