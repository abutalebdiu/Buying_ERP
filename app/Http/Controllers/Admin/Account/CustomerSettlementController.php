<?php

namespace App\Http\Controllers\Admin\Account;

class CustomerSettlementController extends SettlementController
{
    protected function party(): string
    {
        return 'customer';
    }

    protected function moduleId(): int
    {
        return 34;
    }
}
