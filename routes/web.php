<?php

use App\Livewire\BusinessSettingsManager;
use App\Livewire\CashRegisterManager;
use App\Livewire\InventoryDashboard;
use App\Livewire\MenuCatalog;
use App\Livewire\MenuManager;
use App\Livewire\PosTerminal;
use App\Livewire\TableMap;
use Illuminate\Support\Facades\Route;

Route::get('/', TableMap::class)->name('pos.tables');
Route::get('/carta', MenuCatalog::class)->name('menu.catalog');
Route::get('/pos/{order}', PosTerminal::class)->name('pos.terminal');
Route::get('/caja', CashRegisterManager::class)->name('cash.register');
Route::get('/inventario', InventoryDashboard::class)->name('inventory.dashboard');
Route::get('/menu', MenuManager::class)->name('menu.manager');
Route::get('/configuracion', BusinessSettingsManager::class)->name('settings.manager');
