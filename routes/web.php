<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaterialCategoryController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\InboundController;
use App\Http\Controllers\OutboundController;
USe App\Http\Controllers\DestinationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportAdjustmentController;
use App\Http\Controllers\RateController;
use App\Http\Controllers\DisplayController;

Route::get('/', function () {
    return redirect('/login');
});

// =========================================================================
// 1. ROUTE PUBLIC (NON-AUTH) - DAPT DIBUKA TANPA LOGIN
// =========================================================================
Route::get('/display/live', [DisplayController::class, 'showMonitor'])->name('display.live');
Route::get('/display/api/data', [DisplayController::class, 'getMonitorData'])->name('display.api.data');


Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'index'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Area Dashboard 
Route::middleware(['auth', 'single.session', 'update.last.seen'])->group(function () {
    
    /* ==============================================
       UTAMA
       ============================================== */
    // Route::middleware(['can:Dashboard Menu'])->group(function () {
    //     Route::get('/dashboard', function () {
    //         return view('dashboard');
    //     })->name('dashboard');
    // });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /* ==============================================
       OPERASIONAL
       ============================================== */
    Route::middleware(['can:Inbound Menu'])->group(function () {
        Route::delete('inbound/mass-destroy', [InboundController::class, 'massDestroy'])->name('inbound.mass_destroy');
        Route::get('inbound/materials-by-category/{category_id}', [App\Http\Controllers\InboundController::class, 'getMaterialsByCategory'])->name('inbound.materials-by-category');
        Route::get('inbound/template-import', [\App\Http\Controllers\InboundController::class, 'downloadTemplate'])->name('inbound.template');
        Route::post('inbound/import-excel', [\App\Http\Controllers\InboundController::class, 'importExcel'])->name('inbound.import');
        
        Route::get('/inbound/fix-old-data', [App\Http\Controllers\InboundController::class, 'fixOldDataInbound'])->name('inbound.fix_old_data');
        Route::resource('inbound', App\Http\Controllers\InboundController::class);
        // Tambahkan di dalam route group yang sesuai
        Route::post('/warehouses/ajax-store', [\App\Http\Controllers\InboundController::class, 'storeWarehouseAjax'])->name('warehouses.ajax.store');

        
    });

    Route::middleware(['can:Warehouse Menu'])->group(function () {
        Route::resource('stocks', StockController::class);
        Route::put('/stocks/{material_id}/bulk-update-price', [App\Http\Controllers\StockController::class, 'bulkUpdatePrice'])->name('stocks.bulk_update_price');
        Route::post('/stocks/{id}/sync', [App\Http\Controllers\StockController::class, 'syncBuku'])->name('stocks.sync');
        Route::get('/fix', [StockController::class, 'fixOutStockMaterialIdBySequence']);
    });

    Route::middleware(['can:Outbound Menu'])->group(function () {
        
        // =========================================================
        // 1. RUTE KUSTOM OUTBOUND (Wajib di atas rute Resource)
        // =========================================================
        Route::delete('outbounds/mass-destroy', [\App\Http\Controllers\OutboundController::class, 'massDestroy'])->name('outbounds.mass_destroy');
        Route::get('outbounds/materials-by-category/{category_id}', [\App\Http\Controllers\OutboundController::class, 'getMaterialsByCategory']);
        Route::get('outbounds/template-import', [\App\Http\Controllers\OutboundController::class, 'downloadTemplate'])->name('outbounds.template');
        Route::post('outbounds/import-excel', [\App\Http\Controllers\OutboundController::class, 'importExcel'])->name('outbounds.import');
        Route::get('outbounds/fix-old-data', [\App\Http\Controllers\OutboundController::class, 'fixOldDataOutbound'])->name('outbounds.fix_old_data');
        Route::get('outbounds/{id}/print', [\App\Http\Controllers\OutboundController::class, 'print'])->name('outbounds.print');
        
        Route::get('outbounds/mass-update-keterangan', function () {
            $text = "T.A. 2026\nSetelah materiel diterima agar dibuatkan Berita Acara Pengujian Materiel (BAPPM) dan dikirim ke Ditlantas Polda Jateng, Email : gudang_sbstpoldajtg@yahoo.com selambat-lambatnya 3 hari setelah menerima SPPM";
            $count = \App\Models\OutSppm::query()->update(['keterangan' => $text]);
            return "Berhasil mengupdate {$count} dokumen SPPM Keluar.";
        });

        // =========================================================
        // 2. RUTE IMPORT KHUSUS MIGRASI DATA LAMA
        // =========================================================
        Route::get('outbound/template-khusus', [\App\Http\Controllers\OutboundKhususController::class, 'downloadTemplate'])->name('outbound.template.khusus');
        Route::post('outbound/import-khusus', [\App\Http\Controllers\OutboundKhususController::class, 'import'])->name('outbound.import.khusus');

        // =========================================================
        // 3. RUTE RESOURCE UTAMA (Wajib di bawah rute kustom)
        // =========================================================
        Route::resource('outbounds', \App\Http\Controllers\OutboundController::class);

        // =========================================================
        // 4. RUTE DISTRIBUSI LAINNYA
        // =========================================================
        Route::get('distribusi', [\App\Http\Controllers\DistribusiController::class, 'index'])->name('distribusi.index');

    });

    /* ==============================================
       ANALITIK
       ============================================== */
    Route::middleware(['can:Report Menu'])->group(function () {
        Route::get('reports.mutation', [ReportController::class, 'mutation'])->name('reports.mutation');
        Route::get('reports.mutation/export', [ReportController::class, 'exportMutation'])->name('reports.mutation.export');

        // Diubah dari 'inbound' menjadi 'inbound-history' agar tidak bentrok
        Route::get('reports.inbound', [ReportController::class, 'inbound'])->name('reports.inbound');
        Route::get('reports.inbound/export', [ReportController::class, 'exportInbound'])->name('reports.inbound.export');
        
        // Diubah dari 'outbound' menjadi 'outbound-history' agar lebih konsisten dan aman
        Route::get('reports.outbound', [ReportController::class, 'outbound'])->name('reports.outbound');
        Route::get('reports.outbound/export', [ReportController::class, 'exportOutbound'])->name('reports.outbound.export');
        
        // Menu Tracking Seri
        Route::get('/tracking', [\App\Http\Controllers\TrackingController::class, 'index'])->name('tracking.index');
        Route::get('/tracking/search', [\App\Http\Controllers\TrackingController::class, 'search'])->name('tracking.search');

        Route::get('/reports/simak', [\App\Http\Controllers\ReportController::class, 'simak'])->name('reports.simak');
        Route::get('/reports/simak/export', [\App\Http\Controllers\ReportController::class, 'exportSimak'])->name('reports.simak.export');
        Route::get('/reports/simak2/export', [\App\Http\Controllers\ReportController::class, 'exportSimak2'])->name('reports.simak2.export');

        Route::get('/reports/inout', [\App\Http\Controllers\ReportInOutController::class, 'index'])->name('report.inout.index');
        Route::get('/reports/inout/export/{type}', [\App\Http\Controllers\ReportInOutController::class, 'export'])->name('report.inout.export'); // ROUTE BARU

        // Settings Laporan SIMAK
        Route::get('/settings/reports/simak', [\App\Http\Controllers\ReportSettingController::class, 'simakMapping'])->name('settings.reports.simak');
        Route::post('/settings/reports/simak', [\App\Http\Controllers\ReportSettingController::class, 'storeSimakMapping'])->name('settings.reports.simak.store');

        // Settings Laporan IN/OUT
        Route::get('/reports/settings/inout', [\App\Http\Controllers\ReportInOutController::class, 'settings'])->name('report.inout.settings');
        Route::post('/reports/settings/inout/signature', [\App\Http\Controllers\ReportInOutController::class, 'updateSignature'])->name('report.inout.settings.signature'); 
        Route::post('/reports/settings/inout/mapping', [\App\Http\Controllers\ReportInOutController::class, 'updateSettings'])->name('report.inout.settings.update');
        
        // Rute Baru untuk Auto-Save Urutan SBST
        Route::post('/reports/settings/inout/reorder-categories', [\App\Http\Controllers\ReportInOutController::class, 'reorderCategories'])->name('report.inout.settings.reorder'); 


        // Rute untuk Penyesuaian Laporan
        Route::prefix('report-adjustments')->name('report.adjustments.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ReportAdjustmentController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\ReportAdjustmentController::class, 'store'])->name('store');
            Route::put('/{id}', [\App\Http\Controllers\ReportAdjustmentController::class, 'update'])->name('update'); // RUTE UNTUK EDIT
            Route::delete('/{id}', [\App\Http\Controllers\ReportAdjustmentController::class, 'destroy'])->name('destroy');
            Route::delete('/reset/{year}', [\App\Http\Controllers\ReportAdjustmentController::class, 'resetYear'])->name('reset');
        });

        // Menu Ketahanan Stok Gudang
        Route::get('/reports/ketahanan', [\App\Http\Controllers\KetahananController::class, 'index'])->name('reports.ketahanan');
        
    });

    /* ==============================================
       SISTEM
       ============================================== */
    // Manajemen User Group
    Route::middleware(['can:User Menu'])->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        
        // Rute khusus untuk menyimpan data matriks permission
        Route::post('roles/sync', [RoleController::class, 'sync'])->name('roles.sync');
        Route::resource('roles', RoleController::class)->except(['show', 'edit', 'update']);
    });

    // Pengaturan Global & Warehouse Group
    Route::middleware(['can:Setting Menu'])->group(function () {
        // Menu Pengaturan Global
        Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
        
        // Pengaturan Rate Usage & Daya Tahan Stok
        Route::get('/settings/rate', [\App\Http\Controllers\RateController::class, 'index'])->name('settings.rate.index');
        Route::put('/settings/rate/bulk', [\App\Http\Controllers\RateController::class, 'updateBulk'])->name('settings.rate.update_bulk');
        Route::post('/settings/rate/apply', [\App\Http\Controllers\RateController::class, 'applySelection'])->name('settings.rate.apply_selection');
        Route::delete('/settings/rate/{id}', [\App\Http\Controllers\RateController::class, 'remove'])->name('settings.rate.remove');

        Route::post('categories/reorder', [ MaterialCategoryController::class, 'reorder' ])->name('categories.reorder');
        Route::resource('categories', MaterialCategoryController::class);
        Route::post('warehouses/reorder', [WarehouseController::class, 'reorder'])->name('warehouses.reorder');
        Route::resource('warehouses', WarehouseController::class)->except(['show']);
        Route::post('materials/reorder', [MaterialController::class, 'reorder'])->name('materials.reorder');
        Route::resource('materials', MaterialController::class)->except(['show']);
        Route::post('destinations/reorder', [\App\Http\Controllers\DestinationController::class, 'reorder'])->name('destinations.reorder');
        Route::resource('destinations', \App\Http\Controllers\DestinationController::class)->except(['show']);
        Route::post('/destinations/import', [App\Http\Controllers\DestinationController::class, 'import'])->name('destinations.import');
        Route::get('system-logs', [\App\Http\Controllers\SystemLogController::class, 'index'])->name('sislogs.index');

        // Halaman Setting Display Monitor
        Route::get('/settings/display', [DisplayController::class, 'index'])->name('settings.display.index');
        Route::put('/settings/display/global', [DisplayController::class, 'updateGlobalSettings'])->name('settings.display.update_global');
        Route::post('/settings/display/materials', [DisplayController::class, 'storeMaterials'])->name('settings.display.store_materials');
        Route::put('/settings/display/materials/bulk', [DisplayController::class, 'updateMaterialsBulk'])->name('settings.display.update_materials_bulk');
        Route::delete('/settings/display/materials/{id}', [DisplayController::class, 'destroyMaterial'])->name('settings.display.destroy_material');

    });
});