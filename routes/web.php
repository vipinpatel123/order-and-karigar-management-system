<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KarigarController;
use App\Http\Controllers\KarigarSettingController;
use App\Http\Controllers\OrderManagementController;
use App\Http\Controllers\OrderSettingController;
use App\Http\Controllers\PurchaseBillController;
use App\Http\Controllers\SellBillController;
use Illuminate\Support\Facades\Route;

Route::controller(DashboardController::class)->group(function () {
    Route::get('/', 'index')->name('dashboard');
    Route::get('/dashboard', 'index')->name('dashboard.index');
});

Route::controller(OrderSettingController::class)
    ->prefix('orders/settings')
    ->name('orders.settings.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
        Route::match(['get', 'post'], '/preview', 'preview')->name('preview');
    });

Route::prefix('orders')
    ->name('orders.')
    ->controller(OrderManagementController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/dashboard-data', 'dashboardData')->name('dashboard-data');
        Route::get('/summary-data', 'summaryData')->name('summary-data');
        Route::get('/deleted-data', 'deletedData')->name('deleted-data');
        Route::post('/', 'storeOrder')->name('store');
        Route::put('/{order}', 'updateOrder')->name('update');
        Route::delete('/{order}', 'destroyOrder')->name('destroy');
        Route::post('/{id}/restore', 'restoreOrder')->name('restore');
        Route::get('/export/excel', 'exportExcel')->name('export.excel');
        Route::get('/export/pdf', 'exportPdf')->name('export.pdf');

        Route::get('/{order}/print', 'printOrder')->whereNumber('order')->name('print');
        Route::get('/{order}/pdf', 'downloadOrderPdf')->whereNumber('order')->name('pdf');

        Route::get('/customers/search', 'searchCustomers')->name('customers.search');
        Route::get('/customers/{customer}/balance', 'customerBalance')->name('customer-balance');
        Route::get('/karigars/search', 'searchKarigars')->name('karigars.search');

        Route::post('/items/{item}/assign-karigar', 'assignKarigar')->name('assign-karigar');
        Route::post('/items/{item}/receive-work', 'receiveWork')->name('receive-work');
        Route::post('/items/{item}/confirm-delivery', 'confirmDelivery')->name('confirm-delivery');

        Route::post('/jobs/{job}/issue-material', 'issueMaterial')->name('jobs.issue-material');
        Route::post('/jobs/{job}/complete', 'completeJob')->name('jobs.complete');

        Route::get('/items/{item}/purchase', 'redirectToPurchase')->name('purchase');
        Route::get('/items/{item}/sell', 'redirectToSell')->name('sell');
    });

Route::prefix('purchases')
    ->name('purchases.')
    ->controller(PurchaseBillController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
    });

Route::prefix('sales')
    ->name('sales.')
    ->controller(SellBillController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
    });

Route::prefix('karigar/settings')
    ->name('karigar.settings.')
    ->controller(KarigarSettingController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'update')->name('update');
        Route::post('/reset', 'reset')->name('reset');
        Route::get('/preview-pdf', 'previewPdf')->name('preview-pdf');
    });

Route::prefix('karigar/settings')
    ->name('karigar.settings.')
    ->controller(\App\Http\Controllers\KarigarSettingController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'update')->name('update');
        Route::post('/reset', 'reset')->name('reset');
        Route::get('/preview-pdf', 'previewPdf')->name('preview-pdf');
    });

Route::prefix('karigar')
    ->name('karigar.')
    ->controller(KarigarController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/issue-work', 'issueWorkPage')->name('issue-work');
        Route::get('/advance-emergency', 'advanceEmergencyPage')->name('advance-emergency');
        Route::get('/karigar-report', 'reportPage')->name('report-page');
        Route::get('/data', 'data')->name('data');
        Route::get('/search-karigars', 'searchKarigars')->name('search-karigars');
        Route::post('/karigars', 'storeKarigar')->name('karigars.store');
        Route::post('/jobs', 'storeJob')->name('jobs.store');
        Route::get('/jobs/deleted', 'deletedJobs')->name('jobs.deleted');
        Route::post('/jobs/{id}/restore', 'restoreJob')->name('jobs.restore');
        Route::get('/jobs/{job}', 'showJob')->name('jobs.show');
        Route::put('/jobs/{job}', 'updateJob')->name('jobs.update');
        Route::delete('/jobs/{job}', 'deleteJob')->name('jobs.delete');
        Route::post('/jobs/{job}/receive', 'receiveWork')->name('jobs.receive');
        Route::get('/jobs/{job}/print', 'printJobSlip')->name('jobs.print');
        Route::get('/jobs/{job}/gold-settlement', 'goldSettlementPreview')->name('jobs.gold-settlement.show');
        Route::post('/jobs/{job}/gold-settlement', 'settleGold')->name('jobs.gold-settlement.store');
        Route::get('/jobs/{job}/labour-settlement', 'labourSettlementPreview')->name('jobs.labour-settlement.show');
        Route::post('/jobs/{job}/labour-settlement', 'settleLabour')->name('jobs.labour-settlement.store');
        Route::get('/vouchers', 'vouchers')->name('vouchers.index');
        Route::post('/vouchers', 'storeVoucher')->name('vouchers.store');
        Route::post('/vouchers/{voucher}/recover', 'recoverVoucher')->name('vouchers.recover');
        Route::get('/reports', 'reports')->name('reports.index');
        Route::get('/{karigar}/account-page', 'accountPage')->name('account-page');
        Route::get('/{karigar}/account', 'account')->name('account');
        Route::get('/{karigar}/ledger', 'ledger')->name('ledger');
        Route::post('/{karigar}/settle', 'settleLedger')->name('settle');
        Route::get('/export/pdf', 'exportPdf')->name('export.pdf');
        Route::get('/export/xlsx', 'exportXlsx')->name('export.xlsx');
    });
