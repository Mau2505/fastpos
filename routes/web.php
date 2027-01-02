<?php

use App\Http\Controllers\DatabaseBackupController;
use App\Livewire\BusinessSettingsManager;
use App\Livewire\CashRegisterManager;
use App\Livewire\InventoryDashboard;
use App\Livewire\KitchenDisplay;
use App\Livewire\MenuCatalog;
use App\Livewire\MenuManager;
use App\Livewire\PinLogin;
use App\Livewire\PosTerminal;
use App\Livewire\ReportsManager;
use App\Livewire\TableMap;
use App\Livewire\UserManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/login', PinLogin::class)->name('login');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

Route::middleware(['pos.active'])->group(function (): void {
    Route::get('/', TableMap::class)->name('pos.tables');
    Route::get('/carta', MenuCatalog::class)->name('menu.catalog');
    Route::get('/cocina', KitchenDisplay::class)
        ->middleware('pos.role:cocina,admin')
        ->name('kitchen.display');
    Route::get('/pos/{order}', PosTerminal::class)->name('pos.terminal');
    Route::get('/caja', CashRegisterManager::class)->name('cash.register');
    Route::get('/inventario', InventoryDashboard::class)->name('inventory.dashboard');
    Route::get('/menu', MenuManager::class)->name('menu.manager');
    Route::get('/usuarios', UserManager::class)->name('users.manager');
    Route::get('/configuracion', BusinessSettingsManager::class)->name('settings.manager');
    Route::get('/reportes', ReportsManager::class)->name('reports.index');
    Route::get('/reportes/backup', DatabaseBackupController::class)->name('reports.backup');
});
