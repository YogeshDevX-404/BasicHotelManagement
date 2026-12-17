<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GstReportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

    // Bookings
    Route::middleware('permission:bookings.view')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [BookingController::class, 'create'])->middleware('permission:bookings.create')->name('bookings.create');
        Route::get('/bookings/available-rooms', [BookingController::class, 'availableRooms'])->name('bookings.available-rooms');
        Route::post('/bookings', [BookingController::class, 'store'])->middleware('permission:bookings.create')->name('bookings.store');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->middleware('permission:bookings.edit')->name('bookings.edit');
        Route::put('/bookings/{booking}', [BookingController::class, 'update'])->middleware('permission:bookings.edit')->name('bookings.update');
        Route::post('/bookings/{booking}/confirm', [BookingController::class, 'confirm'])->middleware('permission:bookings.edit')->name('bookings.confirm');
        Route::get('/bookings/{booking}/invoice-pdf', [BookingController::class, 'invoicePdf'])->name('bookings.invoice-pdf');
        Route::get('/bookings/{booking}/invoice-print', [BookingController::class, 'invoicePrint'])->name('bookings.invoice-print');
        Route::post('/bookings/{booking}/check-in', [BookingController::class, 'checkIn'])->middleware('permission:bookings.checkin')->name('bookings.check-in');
        Route::post('/bookings/{booking}/check-out', [BookingController::class, 'checkOut'])->middleware('permission:bookings.checkout')->name('bookings.check-out');
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('permission:bookings.cancel')->name('bookings.cancel');
    });

    // Rooms & Categories
    Route::middleware('permission:rooms.view')->group(function () {
        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
        Route::get('/rooms/availability', [RoomController::class, 'availability'])->name('rooms.availability');
        Route::get('/rooms/categories', [RoomController::class, 'categories'])->name('rooms.categories');
        Route::post('/rooms/categories', [RoomController::class, 'storeCategory'])->middleware('permission:rooms.manage')->name('rooms.categories.store');
        Route::put('/rooms/categories/{category}', [RoomController::class, 'updateCategory'])->middleware('permission:rooms.manage')->name('rooms.categories.update');
        Route::delete('/rooms/categories/{category}', [RoomController::class, 'destroyCategory'])->middleware('permission:rooms.manage')->name('rooms.categories.destroy');
        Route::get('/rooms/create', [RoomController::class, 'create'])->middleware('permission:rooms.manage')->name('rooms.create');
        Route::post('/rooms', [RoomController::class, 'store'])->middleware('permission:rooms.manage')->name('rooms.store');
        Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
        Route::get('/rooms/{room}/edit', [RoomController::class, 'edit'])->middleware('permission:rooms.manage')->name('rooms.edit');
        Route::put('/rooms/{room}', [RoomController::class, 'update'])->middleware('permission:rooms.manage')->name('rooms.update');
        Route::patch('/rooms/{room}/status', [RoomController::class, 'updateStatus'])->middleware('permission:rooms.manage')->name('rooms.status');
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->middleware('permission:rooms.manage')->name('rooms.destroy');
    });

    // Customers
    Route::middleware('permission:customers.view')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/create', [CustomerController::class, 'create'])->middleware('permission:customers.manage')->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->middleware('permission:customers.manage')->name('customers.store');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:customers.manage')->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->middleware('permission:customers.manage')->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:customers.manage')->name('customers.destroy');
    });

    // Inventory
    Route::middleware('permission:inventory.view')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/items', [InventoryController::class, 'storeItem'])->middleware('permission:inventory.manage')->name('inventory.items.store');
        Route::put('/inventory/items/{item}', [InventoryController::class, 'updateItem'])->middleware('permission:inventory.manage')->name('inventory.items.update');
        Route::delete('/inventory/items/{item}', [InventoryController::class, 'destroyItem'])->middleware('permission:inventory.manage')->name('inventory.items.destroy');
        Route::post('/inventory/categories', [InventoryController::class, 'storeCategory'])->middleware('permission:inventory.manage')->name('inventory.categories.store');
        Route::put('/inventory/categories/{category}', [InventoryController::class, 'updateCategory'])->middleware('permission:inventory.manage')->name('inventory.categories.update');
        Route::delete('/inventory/categories/{category}', [InventoryController::class, 'destroyCategory'])->middleware('permission:inventory.manage')->name('inventory.categories.destroy');
        Route::post('/inventory/items/{item}/adjust', [InventoryController::class, 'adjustStock'])->middleware('permission:inventory.manage')->name('inventory.items.adjust');
        Route::get('/inventory/purchases', [InventoryController::class, 'purchases'])->name('inventory.purchases');
        Route::post('/inventory/purchases', [InventoryController::class, 'storePurchase'])->middleware('permission:inventory.manage')->name('inventory.purchases.store');
        Route::get('/inventory/suppliers', [InventoryController::class, 'suppliers'])->name('inventory.suppliers');
        Route::post('/inventory/suppliers', [InventoryController::class, 'storeSupplier'])->middleware('permission:inventory.manage')->name('inventory.suppliers.store');
        Route::put('/inventory/suppliers/{supplier}', [InventoryController::class, 'updateSupplier'])->middleware('permission:inventory.manage')->name('inventory.suppliers.update');
        Route::delete('/inventory/suppliers/{supplier}', [InventoryController::class, 'destroySupplier'])->middleware('permission:inventory.manage')->name('inventory.suppliers.destroy');
        Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
    });

    // Payments & Refunds
    Route::middleware('permission:payments.view')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments', [PaymentController::class, 'store'])->middleware('permission:payments.create')->name('payments.store');
        Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->middleware('permission:payments.refund')->name('payments.refund');
        Route::get('/payments/{payment}/receipt-pdf', [PaymentController::class, 'receiptPdf'])->name('payments.receipt-pdf');
        Route::get('/payments/{payment}/receipt-print', [PaymentController::class, 'receiptPrint'])->name('payments.receipt-print');
    });

    // Reports & GST Reports
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/reports/excel', [ReportController::class, 'exportExcel'])->name('reports.excel');
    });

    Route::middleware('permission:reports.gst')->group(function () {
        Route::get('/gst-reports', [GstReportController::class, 'index'])->name('gst-reports.index');
        Route::get('/gst-reports/pdf', [GstReportController::class, 'exportPdf'])->name('gst-reports.pdf');
        Route::get('/gst-reports/excel', [GstReportController::class, 'exportExcel'])->name('gst-reports.excel');
    });

    // Master Data
    Route::middleware('permission:master_data.manage')->prefix('master-data')->name('master-data.')->group(function () {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');

        Route::post('/countries', [MasterDataController::class, 'storeCountry'])->name('countries.store');
        Route::put('/countries/{country}', [MasterDataController::class, 'updateCountry'])->name('countries.update');
        Route::delete('/countries/{country}', [MasterDataController::class, 'destroyCountry'])->name('countries.destroy');

        Route::post('/states', [MasterDataController::class, 'storeState'])->name('states.store');
        Route::put('/states/{state}', [MasterDataController::class, 'updateState'])->name('states.update');
        Route::delete('/states/{state}', [MasterDataController::class, 'destroyState'])->name('states.destroy');

        Route::post('/cities', [MasterDataController::class, 'storeCity'])->name('cities.store');
        Route::put('/cities/{city}', [MasterDataController::class, 'updateCity'])->name('cities.update');
        Route::delete('/cities/{city}', [MasterDataController::class, 'destroyCity'])->name('cities.destroy');

        Route::post('/currencies', [MasterDataController::class, 'storeCurrency'])->name('currencies.store');
        Route::put('/currencies/{currency}', [MasterDataController::class, 'updateCurrency'])->name('currencies.update');
        Route::delete('/currencies/{currency}', [MasterDataController::class, 'destroyCurrency'])->name('currencies.destroy');

        Route::post('/payment-methods', [MasterDataController::class, 'storePaymentMethod'])->name('payment-methods.store');
        Route::put('/payment-methods/{paymentMethod}', [MasterDataController::class, 'updatePaymentMethod'])->name('payment-methods.update');
        Route::delete('/payment-methods/{paymentMethod}', [MasterDataController::class, 'destroyPaymentMethod'])->name('payment-methods.destroy');

        Route::post('/amenities', [MasterDataController::class, 'storeAmenity'])->name('amenities.store');
        Route::put('/amenities/{amenity}', [MasterDataController::class, 'updateAmenity'])->name('amenities.update');
        Route::delete('/amenities/{amenity}', [MasterDataController::class, 'destroyAmenity'])->name('amenities.destroy');
    });

    // Tax Management
    Route::middleware('permission:taxes.manage')->prefix('taxes')->name('taxes.')->group(function () {
        Route::get('/', [TaxController::class, 'index'])->name('index');
        Route::post('/', [TaxController::class, 'store'])->name('store');
        Route::put('/{tax}', [TaxController::class, 'update'])->name('update');
        Route::delete('/{tax}', [TaxController::class, 'destroy'])->name('destroy');
        Route::patch('/{tax}/toggle', [TaxController::class, 'toggle'])->name('toggle');
        Route::post('/toggle-global', [TaxController::class, 'toggleGlobal'])->name('toggle-global');
    });

    // User & Role Management
    Route::middleware('permission:users.manage')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');

        Route::middleware('permission:roles.manage')->group(function () {
            Route::post('/roles', [UserManagementController::class, 'storeRole'])->name('roles.store');
            Route::put('/roles/{role}', [UserManagementController::class, 'updateRole'])->name('roles.update');
            Route::delete('/roles/{role}', [UserManagementController::class, 'destroyRole'])->name('roles.destroy');
            Route::put('/roles/{role}/permissions', [UserManagementController::class, 'updateRolePermissions'])->name('roles.permissions');
        });
    });

    // Settings
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
