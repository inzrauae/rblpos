<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\DamageController;
// Purchasing
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\GrnController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\WhatsAppController;

// ─── Guest-only routes ────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    // Max 5 login attempts per minute per IP, to stop password guessing.
    Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:5,1');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ─── Authenticated routes ─────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    // Dashboard (all roles)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // POS Terminal (all roles)
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/',                  [POSController::class, 'index'])->name('index');
        Route::get('/products',          [POSController::class, 'getProducts'])->name('products');
        Route::post('/order',            [POSController::class, 'placeOrder'])->name('order');
        Route::post('/promotion-preview', [POSController::class, 'previewPromotion'])->name('promotion-preview');
        Route::get('/receipt/{orderId}', [POSController::class, 'getOrderReceipt'])->name('receipt');
    });

    // WhatsApp receipt (all auth roles)
    Route::get('/whatsapp/receipt/{order}', [WhatsAppController::class, 'orderReceipt'])->name('whatsapp.receipt');

    // Orders — view (all roles)
    Route::get('/orders',         [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/payments',   [OrderController::class, 'addPayment'])->name('orders.payments.store');
    Route::get('/orders/{order}/invoice',     [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('/orders/{order}/invoice/pdf', [OrderController::class, 'invoicePdf'])->name('orders.invoice.pdf');

    // Customers — view + create (all roles); edit/delete manager+
    Route::get('/customers',            [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/search',     [CustomerController::class, 'search'])->name('customers.search');
    Route::get('/customers/create',     [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/customers',           [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::middleware('role:manager')->group(function () {
        Route::get('/customers/{customer}/edit',  [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}',       [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}',    [CustomerController::class, 'destroy'])->name('customers.destroy');
    });

    // Returns (all roles)
    Route::prefix('returns')->name('returns.')->group(function () {
        Route::get('/',             [ReturnController::class, 'index'])->name('index');
        Route::get('/create',       [ReturnController::class, 'create'])->name('create');
        Route::post('/',            [ReturnController::class, 'store'])->name('store');
        Route::get('/search-order', [ReturnController::class, 'searchOrder'])->name('search-order');
        Route::get('/{return}',     [ReturnController::class, 'show'])->name('show');
    });

    // ── Manager+ routes ───────────────────────────────────────────────────────
    Route::middleware('role:manager')->group(function () {

        // Services dashboard (revenue, cost, profit)
        Route::get('/services/dashboard', [\App\Http\Controllers\ServiceDashboardController::class, 'index'])->name('services.dashboard');

        // Edit an invoice
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}',      [OrderController::class, 'update'])->name('orders.update');

        // Worker salaries (deducted from profit)
        Route::get('/salaries',              [\App\Http\Controllers\SalaryController::class, 'index'])->name('salaries.index');
        Route::post('/salaries',             [\App\Http\Controllers\SalaryController::class, 'store'])->name('salaries.store');
        Route::put('/salaries/{salary}',     [\App\Http\Controllers\SalaryController::class, 'update'])->name('salaries.update');
        Route::delete('/salaries/{salary}',  [\App\Http\Controllers\SalaryController::class, 'destroy'])->name('salaries.destroy');

        // Products
        Route::resource('products', ProductController::class);
        Route::post('/products/{product}/add-batch', [ProductController::class, 'addBatch'])->name('products.add-batch');

        // Categories
        Route::resource('categories', CategoryController::class)->except(['show', 'edit', 'create']);
        Route::get('/categories/{category}/generate-sku', [CategoryController::class, 'generateSku'])->name('categories.generate-sku');

        // Inventory
        Route::prefix('inventory')->name('inventory.')->group(function () {
            Route::get('/',        [InventoryController::class, 'index'])->name('index');
            Route::post('/adjust', [InventoryController::class, 'adjust'])->name('adjust');
        });

        // Damage Stock
        Route::prefix('damage')->name('damage.')->group(function () {
            Route::get('/',  [DamageController::class, 'index'])->name('index');
            Route::post('/', [DamageController::class, 'store'])->name('store');
        });

        // Promotions
        Route::resource('promotions', PromotionController::class);
        Route::post('/promotions/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('promotions.toggle');

        // Analytics
        Route::prefix('analytics')->name('analytics.')->group(function () {
            Route::get('/',             [AnalyticsController::class, 'index'])->name('index');
            Route::get('/export/pdf',   [AnalyticsController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [AnalyticsController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/csv',   [AnalyticsController::class, 'exportCsv'])->name('export.csv');
        });

        // ── Purchasing / Supply Chain ─────────────────────────────────────────

        // Suppliers
        Route::resource('suppliers', SupplierController::class);

        // Purchase Orders
        Route::resource('purchase-orders', PurchaseOrderController::class)->except(['edit','update']);
        Route::post('/purchase-orders/{purchase_order}/send',   [PurchaseOrderController::class, 'markSent'])->name('purchase-orders.send');
        Route::post('/purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::get('/purchase-orders/{purchase_order}/print',   [PurchaseOrderController::class, 'print'])->name('purchase-orders.print');

        // GRN (Goods Received Note)
        Route::get('/grn',              [GrnController::class, 'index'])->name('grn.index');
        Route::get('/grn/create',       [GrnController::class, 'create'])->name('grn.create');
        Route::post('/grn',             [GrnController::class, 'store'])->name('grn.store');
        Route::get('/grn/{grn}',        [GrnController::class, 'show'])->name('grn.show');
        Route::get('/grn/{grn}/print',  [GrnController::class, 'print'])->name('grn.print');

        // Purchase Returns
        Route::get('/purchase-returns',                         [PurchaseReturnController::class, 'index'])->name('purchase-returns.index');
        Route::get('/purchase-returns/create',                  [PurchaseReturnController::class, 'create'])->name('purchase-returns.create');
        Route::post('/purchase-returns',                        [PurchaseReturnController::class, 'store'])->name('purchase-returns.store');
        Route::get('/purchase-returns/{purchaseReturn}',        [PurchaseReturnController::class, 'show'])->name('purchase-returns.show');
        Route::post('/purchase-returns/{purchaseReturn}/status',[PurchaseReturnController::class, 'updateStatus'])->name('purchase-returns.status');
        Route::get('/purchase-returns/{purchaseReturn}/print',  [PurchaseReturnController::class, 'print'])->name('purchase-returns.print');
    });

    // ── Admin only ────────────────────────────────────────────────────────────
    Route::middleware('role:admin')->group(function () {

        // Settings
        Route::get('/settings',  [SettingsController::class, 'index'])->name('settings.index');
        Route::match(['POST','PUT'], '/settings', [SettingsController::class, 'update'])->name('settings.update');

        // User management
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
    });
});

