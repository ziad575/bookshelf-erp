<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CatalogMetadataController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryMovementExportController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\InventoryReportExportController;
use App\Http\Controllers\InventoryTransferController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PurchaseOrderReceivingController;
use App\Http\Controllers\PurchaseOrderReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleExportController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\SalesReportExportController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\SalesReturnReportController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierReportController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::middleware(EnsureRole::class.':admin,staff')->group(function () {
        Route::get('/account/password', [PasswordController::class, 'edit'])
            ->name('password.edit');

        Route::put('/account/password', [PasswordController::class, 'update'])
            ->name('password.update');
    });

    Route::middleware(EnsureRole::class.':admin,staff')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/books', [BookController::class, 'index'])
            ->name('books.index');

        Route::get('/books/{book}/cover', [BookController::class, 'cover'])
            ->name('books.cover');

        Route::get('/books/export', [BookController::class, 'export'])
            ->name('books.export');

        Route::get('/inventory', [InventoryController::class, 'index'])
            ->name('inventory.index');

        Route::get('/inventory/movements/export', [InventoryMovementExportController::class, 'export'])
            ->name('inventory.movements.export');

        Route::get('/reports/inventory', [InventoryReportController::class, 'index'])
            ->name('reports.inventory');

        Route::get('/reports/inventory/export', [InventoryReportExportController::class, 'export'])
            ->name('reports.inventory.export');

        Route::get('/reports/inventory/export/csv', [InventoryReportExportController::class, 'exportCsv'])
            ->name('reports.inventory.export.csv');

        Route::get('/sales', [SaleController::class, 'index'])
            ->name('sales.index');

        Route::get('/sales/export', [SaleExportController::class, 'export'])
            ->name('sales.export');

        Route::get('/sales/create', [SaleController::class, 'create'])
            ->name('sales.create');

        Route::post('/sales', [SaleController::class, 'store'])
            ->name('sales.store');

        Route::get('/sales/{sale}/returns/create', [SalesReturnController::class, 'create'])
            ->name('sales-returns.create');

        Route::post('/sales/{sale}/returns', [SalesReturnController::class, 'store'])
            ->name('sales-returns.store');

        Route::get('/sales/{sale}', [SaleController::class, 'show'])
            ->name('sales.show');
    });

    Route::middleware(EnsureRole::class.':admin')->group(function () {
        Route::get('/books/metadata', [CatalogMetadataController::class, 'index'])
            ->name('books.metadata');

        Route::post('/books/metadata/genres', [CatalogMetadataController::class, 'storeGenre'])
            ->name('books.metadata.genres.store');

        Route::put('/books/metadata/genres/{genre}', [CatalogMetadataController::class, 'updateGenre'])
            ->name('books.metadata.genres.update');
              Route::delete('/books/metadata/genres/{genre}', [CatalogMetadataController::class, 'destroyGenre'])
            ->name('books.metadata.genres.destroy');

        Route::post('/books/metadata/authors', [CatalogMetadataController::class, 'storeAuthor'])
            ->name('books.metadata.authors.store');

        Route::put('/books/metadata/authors/{author}', [CatalogMetadataController::class, 'updateAuthor'])
            ->name('books.metadata.authors.update');

        Route::post('/books/metadata/publishers', [CatalogMetadataController::class, 'storePublisher'])
            ->name('books.metadata.publishers.store');

        Route::put('/books/metadata/publishers/{publisher}', [CatalogMetadataController::class, 'updatePublisher'])
            ->name('books.metadata.publishers.update');

        Route::get('/branches', [BranchController::class, 'index'])
            ->name('branches.index');

        Route::post('/branches', [BranchController::class, 'store'])
            ->name('branches.store');

        Route::put('/branches/{branch}', [BranchController::class, 'update'])
            ->name('branches.update');

        Route::patch('/branches/{branch}/status', [BranchController::class, 'toggleStatus'])
            ->name('branches.status');

        Route::get('/books/create', [BookController::class, 'create'])
            ->name('books.create');

        Route::post('/books', [BookController::class, 'store'])
            ->name('books.store');

        Route::get('/books/{book}/edit', [BookController::class, 'edit'])
            ->name('books.edit');

        Route::put('/books/{book}', [BookController::class, 'update'])
            ->name('books.update');

        Route::patch('/books/{book}/status', [BookController::class, 'toggleStatus'])
            ->name('books.status');

        Route::get('/inventory/transfers/export', [InventoryTransferController::class, 'export'])
            ->name('inventory.transfers.export');

        Route::get('/inventory/transfers', [InventoryTransferController::class, 'index'])
            ->name('inventory.transfers.index');

        Route::post('/inventory/movements', [InventoryController::class, 'store'])
            ->name('inventory.movements.store');

        Route::post('/inventory/transfers', [InventoryController::class, 'transfer'])
            ->name('inventory.transfers.store');

        Route::post('/inventory/reorder-levels', [InventoryController::class, 'saveReorderLevel'])
            ->name('inventory.reorder-levels.store');

        Route::get('/suppliers', [SupplierController::class, 'index'])
            ->name('suppliers.index');

        Route::get('/suppliers/export', [SupplierController::class, 'export'])
            ->name('suppliers.export');

        Route::post('/suppliers', [SupplierController::class, 'store'])
            ->name('suppliers.store');

        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])
            ->name('suppliers.show');

        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
            ->name('suppliers.edit');

        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])
            ->name('suppliers.update');

        Route::patch('/suppliers/{supplier}/status', [SupplierController::class, 'toggleStatus'])
            ->name('suppliers.status');

        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])
            ->name('purchase-orders.index');

        Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])
            ->name('purchase-orders.store');

        Route::get('/purchase-orders/{purchaseOrder}/edit', [PurchaseOrderController::class, 'edit'])
            ->name('purchase-orders.edit');

        Route::put('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])
            ->name('purchase-orders.update');

        Route::get('/purchase-orders/{purchaseOrder}/print', [PurchaseOrderController::class, 'print'])
            ->name('purchase-orders.print');

        Route::patch('/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])
            ->name('purchase-orders.approve');

        Route::patch('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])
            ->name('purchase-orders.cancel');

        Route::get(
            '/purchase-orders/{purchaseOrder:order_number}/receiving',
            [PurchaseOrderReceivingController::class, 'show']
        )->name('purchase-orders.receiving.show');

        Route::get(
            '/purchase-orders/{purchaseOrder:order_number}/receiving/export',
            [PurchaseOrderReceivingController::class, 'export']
        )->name('purchase-orders.receiving.export');

        Route::post(
            '/purchase-orders/{purchaseOrder:order_number}/receiving',
            [PurchaseOrderReceivingController::class, 'receive']
        )->name('purchase-orders.receiving.store');

        Route::patch(
            '/purchase-orders/{purchaseOrder:order_number}/close',
            [PurchaseOrderReceivingController::class, 'close']
        )->name('purchase-orders.close');

        Route::get('/reports/sales', [SalesReportController::class, 'index'])
            ->name('reports.sales');

        Route::get('/reports/sales/export', [SalesReportExportController::class, 'export'])
            ->name('reports.sales.export');

        Route::get('/reports/sales/export/csv', [SalesReportExportController::class, 'exportCsv'])
            ->name('reports.sales.export.csv');

        Route::get('/reports/sales-returns/export', [SalesReturnReportController::class, 'export'])
            ->name('reports.sales-returns.export');

        Route::get('/reports/sales-returns', [SalesReturnReportController::class, 'index'])
            ->name('reports.sales-returns');

        Route::get('/reports/purchase-orders', [PurchaseOrderReportController::class, 'index'])
            ->name('reports.purchase-orders');

        Route::get('/reports/purchase-orders/export', [PurchaseOrderReportController::class, 'export'])
            ->name('reports.purchase-orders.export');

        Route::get('/reports/purchase-orders/export/csv', [PurchaseOrderReportController::class, 'exportCsv'])
            ->name('reports.purchase-orders.export.csv');

        Route::get('/reports/suppliers', [SupplierReportController::class, 'index'])
            ->name('reports.suppliers');

        Route::get('/reports/suppliers/export', [SupplierReportController::class, 'export'])
            ->name('reports.suppliers.export');

        Route::get('/reports/suppliers/export/csv', [SupplierReportController::class, 'exportCsv'])
            ->name('reports.suppliers.export.csv');

        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::get('/users/export', [UserController::class, 'export'])
            ->name('users.export');

        Route::get('/users/create', [UserController::class, 'create'])
            ->name('users.create');

        Route::post('/users', [UserController::class, 'store'])
            ->name('users.store');

        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->name('users.edit');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->name('users.update');

        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])
            ->name('users.status');
    });
});
