<?php

use App\Http\Controllers\User\Auth\ForgotPasswordController;
use App\Http\Controllers\User\Auth\LoginController;
use App\Http\Controllers\User\Auth\ResetPasswordController;
use App\Http\Controllers\User\Portal\BuyerPortalController;
use App\Http\Controllers\User\Portal\FactoryPortalController;
use App\Http\Controllers\User\Portal\PortalFileController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer / supplier portal
|--------------------------------------------------------------------------
|
| Accounts here are created by admin staff on the customer and supplier
| screens — nobody signs themselves up. The self-registration, KYC and
| email/SMS verification routes that came with the Viser template have been
| removed rather than repaired: they were written against a `users` table with
| username, ev, sv, ver_code, balance, country_code and kyc_data, none of which
| exist in this schema, and they describe a business this one is not.
|
| What is left is what a customer actually needs: sign in, see their orders,
| see what they owe and what they have paid, and print a statement.
|
*/

Route::middleware('guest')->group(function () {
    Route::controller(ForgotPasswordController::class)->prefix('password')->name('password.')->group(function () {
        Route::get('reset', 'showLinkRequestForm')->name('request');
        Route::post('email', 'sendResetCodeEmail')->middleware('throttle:portal-reset-request')->name('email');
        Route::get('code-verify', 'codeVerify')->name('code.verify');
        Route::post('verify-code', 'verifyCode')->middleware('throttle:portal-reset-code')->name('verify.code');
    });

    Route::controller(ResetPasswordController::class)->group(function () {
        Route::post('password/reset', 'reset')->middleware('throttle:portal-reset-submit')->name('password.update');
        Route::get('password/reset/{token}', 'showResetForm')->name('password.reset');
    });
});

Route::controller(LoginController::class)->group(function () {
    Route::get('login', 'create')->name('login');
    Route::post('login', 'store')->middleware('throttle:login-ip')->name('login.store');
    Route::post('logout', 'destroy')->name('logout')->middleware('auth');
});

Route::middleware(['auth', 'check.status'])->group(function () {
    Route::controller(UserController::class)->group(function () {
        Route::get('dashboard', 'home')->name('home');

        Route::get('orders', 'orders')->name('orders');
        Route::get('orders/{id}', 'orderShow')->name('order.show');

        Route::get('payments', 'payments')->name('payments');
        Route::get('statement', 'statement')->name('statement');
    });

    // Buyer portal: own orders, T&A, samples, shipments, papers, invoices.
    Route::controller(BuyerPortalController::class)->middleware('portal.kind:buyer')->prefix('buyer')->name('buyer.')->group(function () {
        Route::get('orders', 'orders')->name('orders');
        Route::get('orders/{id}', 'order')->name('order');
        Route::get('samples', 'samples')->name('samples');
        Route::post('samples/{id}/answer', 'answerSample')->middleware('throttle:30,1')->name('sample.answer');
        Route::get('shipments', 'shipments')->name('shipments');
        Route::get('shipments/{id}', 'shipment')->name('shipment');
        Route::get('invoices', 'invoices')->name('invoices');
        Route::get('ci/{id}/print', 'printCi')->name('ci.print');
        Route::get('pl/{id}/print', 'printPl')->name('pl.print');
    });

    // Factory portal: own POs (PO price only), answer, production with photos, papers, QC results.
    Route::controller(FactoryPortalController::class)->middleware('portal.kind:factory')->prefix('factory')->name('factory.')->group(function () {
        Route::get('purchase-orders', 'pos')->name('pos');
        Route::get('purchase-orders/{id}', 'po')->name('po');
        Route::post('purchase-orders/{id}/answer', 'answer')->middleware('throttle:30,1')->name('po.answer');
        Route::post('purchase-orders/{id}/production', 'report')->middleware('throttle:60,1')->name('po.report');
        Route::post('purchase-orders/{id}/files', 'upload')->middleware('throttle:30,1')->name('po.upload');
        Route::get('qc-results', 'inspections')->name('inspections');
    });

    Route::get('file/{id}', [PortalFileController::class, 'show'])->name('portal.file');

    Route::controller(ProfileController::class)->group(function () {
        Route::get('profile-setting', 'profile')->name('profile.setting');
        Route::post('profile-setting', 'submitProfile')->name('profile.setting.update');
        Route::get('change-password', 'changePassword')->name('change.password');
        Route::post('change-password', 'submitPassword')->name('change.password.update');
    });
});
