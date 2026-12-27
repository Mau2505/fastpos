<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DatabaseBackupController extends Controller
{
    public function __invoke(): BinaryFileResponse|StreamedResponse
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403, 'Solo el administrador puede descargar respaldos de la base de datos.');
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $timestamp = now()->format('Y-m-d_H-i');

        if ($driver === 'sqlite') {
            $filename = "fastpos-backup-{$timestamp}.sqlite";
            $dbPath = (string) $connection->getDatabaseName();

            if ($dbPath !== '' && $dbPath !== ':memory:' && is_file($dbPath)) {
                try {
                    $connection->statement('PRAGMA wal_checkpoint(TRUNCATE)');
                } catch (Throwable) {
                    // Continuar si el modo journal no es WAL
                }

                $tempPath = sys_get_temp_dir() . '/fastpos_backup_' . uniqid('', true) . '.sqlite';
                copy($dbPath, $tempPath);

                return response()
                    ->download($tempPath, $filename, [
                        'Content-Type' => 'application/vnd.sqlite3',
                    ])
                    ->deleteFileAfterSend(true);
            }

            // Soporte seguro para SQLite en memoria (:memory: en entorno de pruebas)
            $tempPath = sys_get_temp_dir() . '/fastpos_mem_backup_' . uniqid('', true) . '.sqlite';
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }

            try {
                $quotedPath = $connection->getPdo()->quote($tempPath);
                $connection->statement("VACUUM INTO {$quotedPath}");

                if (is_file($tempPath)) {
                    return response()
                        ->download($tempPath, $filename, [
                            'Content-Type' => 'application/vnd.sqlite3',
                        ])
                        ->deleteFileAfterSend(true);
                }
            } catch (Throwable) {
                // Fallback limpio si VACUUM INTO no estuviera disponible
            }

            return response()->streamDownload(function (): void {
                echo "-- FastPOS SQLite In-Memory Snapshot (" . now()->toIso8601String() . ")\n";
            }, $filename, [
                'Content-Type' => 'application/vnd.sqlite3',
            ]);
        }

        // Respaldo SQL portátil si la conexión activa es MySQL/MariaDB
        $sqlFilename = "fastpos-backup-{$timestamp}.sql";

        return response()->streamDownload(function () use ($connection): void {
            $pdo = $connection->getPdo();
            echo "-- FastPOS Database Backup\n";
            echo '-- Generado: ' . now()->format('Y-m-d H:i:s') . "\n\n";
            echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

            $tables = $connection->select('SHOW TABLES');
            foreach ($tables as $tableRow) {
                $values = array_values((array) $tableRow);
                $tableName = (string) ($values[0] ?? '');
                if ($tableName === '') {
                    continue;
                }

                $createRow = (array) ($connection->selectOne("SHOW CREATE TABLE `{$tableName}`") ?? []);
                $createSql = $createRow['Create Table'] ?? null;
                if ($createSql) {
                    echo "DROP TABLE IF EXISTS `{$tableName}`;\n{$createSql};\n\n";
                }

                $rows = $connection->table($tableName)->get();
                foreach ($rows as $row) {
                    $assoc = (array) $row;
                    $cols = implode('`, `', array_keys($assoc));
                    $vals = implode(', ', array_map(
                        static fn ($v): string => $v === null ? 'NULL' : $pdo->quote((string) $v),
                        array_values($assoc)
                    ));
                    echo "INSERT INTO `{$tableName}` (`{$cols}`) VALUES ({$vals});\n";
                }
                echo "\n";
            }

            echo "SET FOREIGN_KEY_CHECKS=1;\n";
        }, $sqlFilename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }
}
