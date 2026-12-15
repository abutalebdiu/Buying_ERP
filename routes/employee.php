<?php

/*
|--------------------------------------------------------------------------
| Employee Panel Routes
|--------------------------------------------------------------------------
|
| Registered in App\Providers\RouteServiceProvider with:
|     prefix 'employee', name 'employee.', middleware ['web']
|
| Guard: `employee` (config/auth.php) -> App\Models\HR\Employee.
| Everything past the login screen sits behind `auth.employee`
| (App\Http\Middleware\EmployeeAuthenticate), which enforces BOTH that the
| visitor is authenticated on the `employee` guard AND that their row is still
| status = 'Active'.
|
| These routes are deliberately NOT under the admin permission system — an
| employee is not an admin. Ownership is enforced in the controllers: an
| employee only ever sees rows whose employee_id is their own.
|
*/

use App\Http\Controllers\Employee\Auth\LoginController;
use App\Http\Controllers\Employee\DashboardController;
use App\Http\Controllers\Employee\ExpenseController;
use App\Http\Controllers\Employee\QuotationController;
use App\Http\Controllers\Employee\RequisitionController;
use App\Http\Controllers\Employee\ServiceInvoiceController;
use Illuminate\Support\Facades\Route;

Route::controller(LoginController::class)->group(function () {
    Route::get('login', 'create')->name('login');
    Route::post('login', 'store')->middleware('throttle:login-ip')->name('login.store');
});

Route::middleware('auth.employee')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Attendance: today's check in / out, the month, and correction requests
    Route::controller(\App\Http\Controllers\Employee\AttendanceController::class)->group(function () {
        Route::get('attendance', 'index')->name('attendance.index');
        Route::post('attendance/check-in', 'checkIn')->name('attendance.checkin');
        Route::post('attendance/check-out', 'checkOut')->name('attendance.checkout');
        Route::post('attendance/request', 'store')->name('attendance.store');
        Route::post('attendance/request/{id}/delete', 'destroy')->name('attendance.destroy');
    });

    Route::controller(\App\Http\Controllers\Employee\LeaveController::class)->group(function () {
        Route::get('leave', 'index')->name('leave.index');
        Route::post('leave', 'store')->name('leave.store');
        Route::post('leave/{id}/delete', 'destroy')->name('leave.destroy');
    });

    Route::controller(\App\Http\Controllers\Employee\ConveyanceController::class)->group(function () {
        Route::get('conveyance', 'index')->name('conveyance.index');
        Route::post('conveyance', 'store')->name('conveyance.store');
        Route::post('conveyance/{id}/delete', 'destroy')->name('conveyance.destroy');
    });

    // Salary advance and loan requests
    Route::controller(\App\Http\Controllers\Employee\MoneyRequestController::class)->group(function () {
        Route::get('advance-loan', 'index')->name('money.index');
        Route::post('advance', 'advance')->name('money.advance');
        Route::post('loan', 'loan')->name('money.loan');
        Route::post('advance-loan/{kind}/{id}/delete', 'destroy')->name('money.destroy');
    });

    Route::get('salary', [\App\Http\Controllers\Employee\SalaryController::class, 'index'])->name('salary.index');
    Route::get('salary/payslip/{id}', [\App\Http\Controllers\Employee\SalaryController::class, 'payslip'])->name('salary.payslip');

    Route::get('profile', [\App\Http\Controllers\Employee\ProfileController::class, 'index'])->name('profile');
    Route::post('profile/password', [\App\Http\Controllers\Employee\ProfileController::class, 'password'])->name('profile.password');

    // Quotations — submit for approval, and manage your own while still Pending.
    // Both are local-sale requests, closed for new ones under the export flow (App\Support\OldSales).
    Route::controller(QuotationController::class)->middleware('oldsales:employee.dashboard')->group(function () {
        Route::get('quotations', 'index')->name('quotation.index');
        Route::get('quotation/create', 'create')->name('quotation.create');
        Route::post('quotation', 'store')->name('quotation.store');
        Route::get('quotation/{id}', 'show')->name('quotation.show');
        Route::post('quotation/{id}/delete', 'destroy')->name('quotation.destroy');

        // Pickers for the create screen (line items are built client-side)
        Route::get('quotation-search/product', 'searchProduct')->name('quotation.searchProduct');
        Route::get('quotation-search/customer', 'searchCustomer')->name('quotation.searchCustomer');
    });

    // Requisitions
    Route::controller(RequisitionController::class)->middleware('oldsales:employee.dashboard')->group(function () {
        Route::get('requisitions', 'index')->name('requisition.index');
        Route::get('requisition/create', 'create')->name('requisition.create');
        Route::post('requisition', 'store')->name('requisition.store');
        Route::get('requisition/{id}', 'show')->name('requisition.show');
        Route::post('requisition/{id}/delete', 'destroy')->name('requisition.destroy');
        Route::get('requisition-search/product', 'searchProduct')->name('requisition.searchProduct');
    });

    // Expense claims
    Route::controller(ExpenseController::class)->group(function () {
        Route::get('expenses', 'index')->name('expense.index');
        Route::get('expense/create', 'create')->name('expense.create');
        Route::post('expense', 'store')->name('expense.store');
        Route::get('expense/{id}', 'show')->name('expense.show');
        Route::post('expense/{id}/delete', 'destroy')->name('expense.destroy');
    });

    // Service bills
    Route::controller(ServiceInvoiceController::class)->group(function () {
        Route::get('service-bills', 'index')->name('serviceinvoice.index');
        Route::get('service-bill/create', 'create')->name('serviceinvoice.create');
        Route::post('service-bill', 'store')->name('serviceinvoice.store');
        Route::get('service-bill/{id}', 'show')->name('serviceinvoice.show');
        Route::post('service-bill/{id}/delete', 'destroy')->name('serviceinvoice.destroy');
    });
});
