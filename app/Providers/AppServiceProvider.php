<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Detectar y prevenir consultas N+1 (lazy loading) fuera de producción
        Model::preventLazyLoading(! app()->isProduction());

        // Tuning de alto rendimiento y concurrencia cuando la conexión activa es SQLite
        if (config('database.default') === 'sqlite') {
            try {
                $connection = DB::connection('sqlite');
                $dbPath = (string) $connection->getDatabaseName();

                $connection->statement('PRAGMA foreign_keys = ON');
                $connection->statement('PRAGMA busy_timeout = 5000');
                $connection->statement('PRAGMA temp_store = MEMORY');
                $connection->statement('PRAGMA cache_size = -20000');

                if ($dbPath !== '' && $dbPath !== ':memory:') {
                    $connection->statement('PRAGMA journal_mode = WAL');
                    $connection->statement('PRAGMA synchronous = NORMAL');
                }
            } catch (Throwable) {
                // Evitar fallos durante comandos artisan sin BD inicializada
            }
        }
    }
}
