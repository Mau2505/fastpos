<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('table_released_at')->nullable()->after('paid_at')->index();
        });

        // Marcar órdenes ya pagadas históricamente como liberadas para no ocupar mesas retroactivamente
        DB::table('orders')
            ->where('status', 'paid')
            ->whereNull('table_released_at')
            ->update([
                'table_released_at' => DB::raw('COALESCE(paid_at, updated_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['table_released_at']);
            $table->dropColumn('table_released_at');
        });
    }
};
