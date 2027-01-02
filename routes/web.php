<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchasePaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalePaymentController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\StaffReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\TrackActivity;
use Illuminate\Support\Facades\Route;

// people who are NOT logged in (no register: only an admin can create users)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
});

// people who ARE logged in (active time is tracked, permissions are checked from the route names)
Route::middleware(['auth', TrackActivity::class, CheckPermission::class])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::resource('users', UserController::class)->except(['show']);
    Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

    // ===== Reports: export routes FIRST, then the {id} routes =====
    Route::get('reports/staff/export', [StaffReportController::class, 'exportStaff'])->name('reports.staff.export');
    Route::get('reports/staff', [StaffReportController::class, 'index'])->name('reports.staff');
    Route::get('reports/staff/{id}', [StaffReportController::class, 'show'])->name('reports.staff.show');

    Route::get('reports/sales/export-products', [ReportController::class, 'exportSalesV2'])->name('reports.sales.export.v2');
    Route::get('reports/sales/export', [ReportController::class, 'exportSales'])->name('reports.sales.export');
    Route::get('reports/sales', [ReportController::class, 'sales'])->name('reports.sales');

    Route::get('reports/products/export', [ReportController::class, 'exportProducts'])->name('reports.products.export');
    Route::get('reports/products', [ReportController::class, 'products'])->name('reports.products');

    Route::get('reports/customers/export-products', [ReportController::class, 'exportCustomersV2'])->name('reports.customers.export.v2');
    Route::get('reports/customers/export', [ReportController::class, 'exportCustomers'])->name('reports.customers.export');
    Route::get('reports/customers', [ReportController::class, 'customers'])->name('reports.customers');
    Route::get('reports/customers/{id}', [ReportController::class, 'customerInvoices'])->name('reports.customers.show');

    // ===== Stock of every branch + transfers between branches =====
    Route::get('stock/export', [StockController::class, 'export'])->name('stock.export');
    Route::get('stock', [StockController::class, 'index'])->name('stock.index');

    Route::get('transfers/export', [StockTransferController::class, 'export'])->name('transfers.export');
    Route::resource('transfers', StockTransferController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('transfers/{transfer}/approve', [StockTransferController::class, 'approve'])->name('transfers.approve');
    Route::post('transfers/{transfer}/reject', [StockTransferController::class, 'reject'])->name('transfers.reject');
    Route::post('transfers/{transfer}/cancel', [StockTransferController::class, 'cancel'])->name('transfers.cancel');

    Route::resource('sale-returns', SaleReturnController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);

    Route::get('purchases/{id}/payments', [PurchasePaymentController::class, 'index'])->name('purchases.payments');
    Route::post('purchases/{id}/payments', [PurchasePaymentController::class, 'store'])->name('purchases.payments.store');
    Route::delete('purchases/{id}/payments/{paymentId}', [PurchasePaymentController::class, 'destroy'])->name('purchases.payments.destroy');

    Route::get('sales/{id}/payments', [SalePaymentController::class, 'index'])->name('sales.payments');
    Route::post('sales/{id}/payments', [SalePaymentController::class, 'store'])->name('sales.payments.store');
    Route::delete('sales/{id}/payments/{paymentId}', [SalePaymentController::class, 'destroy'])->name('sales.payments.destroy');

    Route::get('sale-payments', [SalePaymentController::class, 'list'])->name('sale-payments.index');
    Route::get('sale-payments/export', [SalePaymentController::class, 'export'])->name('SalePayment.export');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Custom routes (must be BEFORE Route::resource)
    Route::post('purchases/bulk-delete', [PurchaseController::class, 'bulkDelete'])->name('purchases.bulkDelete');
    Route::get('purchases/export', [PurchaseController::class, 'export'])->name('purchases.export');
    Route::post('purchases/import', [PurchaseController::class, 'import'])->name('purchases.import');

    Route::post('warehouses/bulk-delete', [WarehouseController::class, 'bulkDelete'])->name('warehouses.bulkDelete');
    Route::get('warehouses/export', [WarehouseController::class, 'export'])->name('warehouses.export');
    Route::post('warehouses/import', [WarehouseController::class, 'import'])->name('warehouses.import');

    Route::get('/products/export', [ProductController::class, 'export'])->name('products.export');
    Route::post('/products/import', [ProductController::class, 'import'])->name('products.import');
    Route::post('/products/bulk-delete', [ProductController::class, 'bulkDelete'])->name('products.bulkDelete');

    Route::get('/customers/export', [CustomerController::class, 'export'])->name('customers.export');
    Route::post('/customers/import', [CustomerController::class, 'import'])->name('customers.import');
    Route::delete('/customers/bulk-delete', [CustomerController::class, 'bulkDelete'])->name('customers.bulk-delete');

    Route::get('/branches/export', [BranchController::class, 'export'])->name('branches.export');
    Route::post('/branches/import', [BranchController::class, 'import'])->name('branches.import');
    Route::post('/branches/bulk-delete', [BranchController::class, 'bulkDelete'])->name('branches.bulkDelete');

    Route::get('/categories/export', [CategoryController::class, 'export'])->name('categories.export');
    Route::post('/categories/import', [CategoryController::class, 'import'])->name('categories.import');
    Route::post('/categories/bulk-delete', [CategoryController::class, 'bulkDelete'])->name('categories.bulkDelete');

    Route::get('/sales/export', [SaleController::class, 'export'])->name('sales.export');

    // Resources (list each ONCE)
    Route::resource('suppliers', SupplierController::class);
    Route::resource('purchases', PurchaseController::class);
    Route::resource('categories', CategoryController::class);
    Route::resource('products', ProductController::class);
    Route::resource('customers', CustomerController::class);
    Route::resource('units', UnitController::class);
    Route::resource('branches', BranchController::class);
    Route::resource('warehouses', WarehouseController::class);
    Route::resource('sales', SaleController::class);
    Route::resource('roles', RoleController::class);
});
