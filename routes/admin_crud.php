<?php

/*
| Routes for screens made by `php artisan erp:make-crud`.
| Loaded inside the admin group of routes/admin.php, so every route here is
| already behind the admin login and the permission check, with the
| `admin.` name prefix. The generator adds one line per table; edit freely.
| After adding routes run `php artisan permission:sync`.
*/

use Illuminate\Support\Facades\Route;

// erp:make-crud:routes
Route::resource('currency', \App\Http\Controllers\Admin\Setting\CurrencyController::class);
Route::resource('exchangerate', \App\Http\Controllers\Admin\Setting\ExchangeRateController::class);
