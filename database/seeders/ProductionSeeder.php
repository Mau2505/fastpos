<?php

namespace Database\Seeders;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductionSeeder extends Seeder
{
    /**
     * Deja la base de datos limpia y lista para instalar FastPOS en producción:
     * - Configuración base del local (10 mesas: Mesa 1 a Mesa 10, ticket 80mm).
     * - Únicamente el usuario administrador inicial (sin datos de prueba, ventas ni movimientos).
     */
    public function run(): void
    {
        BusinessSetting::firstOrCreate(
            ['id' => 1],
            [
                'business_name' => env('FASTPOS_BUSINESS_NAME', 'La Estiba Fast Food'),
                'logo_path' => null,
                'address' => null,
                'phone' => null,
                'tax_id' => null,
                'ticket_footer' => '¡Gracias por su compra!',
                'ticket_width' => '80mm',
                'currency_symbol' => '$',
                'currency_code' => 'COP',
                'total_tables' => 10,
            ]
        );

        $adminEmail = (string) env('FASTPOS_ADMIN_EMAIL', 'admin@fastpos.local');
        $adminName = (string) env('FASTPOS_ADMIN_NAME', 'Administrador');
        $adminPassword = (string) env('FASTPOS_ADMIN_PASSWORD', 'FastPOS#2026!');
        $adminPin = (string) env('FASTPOS_ADMIN_PIN', '1111');

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'role' => 'admin',
                'password' => Hash::make($adminPassword),
                'pin_hash' => Hash::make($adminPin),
                'is_active' => true,
            ]
        );

        $kitchenEmail = (string) env('FASTPOS_KITCHEN_EMAIL', 'cocina@fastpos.local');
        $kitchenName = (string) env('FASTPOS_KITCHEN_NAME', 'Cocina');
        $kitchenPassword = (string) env('FASTPOS_KITCHEN_PASSWORD', 'Cocina#2026!');
        $kitchenPin = (string) env('FASTPOS_KITCHEN_PIN', '4444');

        User::firstOrCreate(
            ['email' => $kitchenEmail],
            [
                'name' => $kitchenName,
                'role' => 'cocina',
                'password' => Hash::make($kitchenPassword),
                'pin_hash' => Hash::make($kitchenPin),
                'is_active' => true,
            ]
        );
    }
}
