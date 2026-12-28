<?php

use App\Http\Controllers\Admin\AnalyticsExportController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Http\Controllers\Admin\GoogleMapsOAuthController;
use App\Http\Controllers\Admin\InvoicePdfController;
use App\Http\Controllers\Admin\InvoicePrintController;
use App\Http\Controllers\Admin\Pos\ReceiptController;
use App\Http\Controllers\Admin\VatReturnDownloadController;
use App\Http\Middleware\EnsureBranchActiveForPos;
use App\Http\Middleware\EnsureBusinessManageAccess;
use App\Http\Middleware\EnsurePosAccess;
use App\Http\Middleware\RedirectIfBusinessGuest;
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\BusinessSettings;
use App\Livewire\Admin\StorefrontSettings;
use App\Livewire\Catalog\InventoryManager;
use App\Livewire\Catalog\MenuManager;
use App\Livewire\Customers\CustomerHub;
use App\Livewire\Invoices\InvoiceHub;
use App\Livewire\Invoices\IssueInvoice;
use App\Livewire\Operations\TeamHub;
use App\Livewire\Ops\BranchDashboard;
use App\Livewire\Pos\EndOfDay;
use App\Livewire\Pos\Home;
use App\Livewire\Pos\OrderHistory;
use App\Livewire\Pos\Terminal;
use App\Livewire\Reports\OwnerAnalytics;
use App\Livewire\Reports\VatReturns;
use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Route;

Route::middleware(RedirectIfBusinessGuest::class)->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('admin.login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('admin.login.store');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('admin.password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:5,1')->name('admin.password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('admin.password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('admin.password.update');
});

Route::prefix('admin')->middleware('auth:tenant')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('admin.logout');

    Route::middleware('reports.access')->group(function (): void {
        Route::get('/dashboard', AdminDashboard::class)->name('admin.dashboard');
    });

    Route::middleware('team.access')->group(function (): void {
        Route::get('/team', TeamHub::class)->name('admin.team');
    });

    Route::middleware(EnsureBusinessManageAccess::class)->group(function (): void {
        Route::get('/business', BusinessSettings::class)->name('admin.business');
    });

    Route::middleware('inventory.access')->group(function (): void {
        Route::get('/catalog', MenuManager::class)->name('admin.catalog');
        Route::get('/inventory', InventoryManager::class)->name('admin.inventory');
        Route::get('/google-maps/connect', [GoogleMapsOAuthController::class, 'redirect'])->name('admin.google-maps.connect');
        Route::get('/google-maps/callback', [GoogleMapsOAuthController::class, 'callback'])->name('admin.google-maps.callback');
    });

    Route::middleware('reports.access')->group(function (): void {
        Route::get('/reports', OwnerAnalytics::class)->name('admin.reports');
        Route::get('/reports/export.csv', AnalyticsExportController::class)->name('admin.reports.export');
        Route::get('/reports/item-breakdown.pdf', [\App\Http\Controllers\Admin\DailyItemReportExportController::class, 'pdf'])->name('admin.reports.item-breakdown.pdf');
        Route::get('/reports/item-breakdown.xls', [\App\Http\Controllers\Admin\DailyItemReportExportController::class, 'excel'])->name('admin.reports.item-breakdown.excel');
        Route::get('/vat-returns', VatReturns::class)->name('admin.vat-returns');
        Route::get('/vat-returns/{periodKey}/pack.pdf', [VatReturnDownloadController::class, 'packPdf'])->name('admin.vat-returns.pack-pdf');
        Route::get('/vat-returns/{periodKey}/sales-register.csv', [VatReturnDownloadController::class, 'salesRegisterCsv'])->name('admin.vat-returns.sales-register-csv');
        Route::get('/customers', CustomerHub::class)->name('admin.customers');
        Route::get('/storefront', StorefrontSettings::class)->name('admin.storefront');
    });

    Route::middleware('invoices.access')->group(function (): void {
        Route::get('/invoices', InvoiceHub::class)->name('admin.invoices');
        Route::get('/invoices/issue', function () {
            $mode = BusinessSetting::singleton()->defaultInvoiceDocumentType()->value;

            return redirect()->route('admin.invoices.issue', ['mode' => $mode]);
        })->name('admin.invoices.issue.default');
        Route::get('/invoices/issue/{mode}', IssueInvoice::class)
            ->where('mode', 'standard|simplified')
            ->name('admin.invoices.issue');
        Route::get('/invoices/{invoice}/print', InvoicePrintController::class)->name('admin.invoices.print');
        Route::get('/invoices/{invoice}/pdf', InvoicePdfController::class)->name('admin.invoices.pdf');
    });

    Route::middleware(EnsurePosAccess::class)->prefix('pos')->name('admin.pos.')->group(function (): void {
        Route::get('/', Home::class)->name('home');
        Route::get('/branches/{branch}/terminal', Terminal::class)
            ->middleware(EnsureBranchActiveForPos::class)
            ->name('terminal');
        Route::get('/branches/{branch}/history', OrderHistory::class)->name('history');
        Route::get('/branches/{branch}/eod', EndOfDay::class)->name('eod');
        Route::get('/branches/{branch}/ops', BranchDashboard::class)->name('ops');
        Route::get('/orders/{order}/receipt', ReceiptController::class)->name('receipt');
    });
});
