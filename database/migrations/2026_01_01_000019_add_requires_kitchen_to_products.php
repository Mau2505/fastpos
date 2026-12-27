<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('requires_kitchen')->default(true)->index()->after('is_active');
        });

        // Permitir 'none' además de 'queued', 'preparing', 'ready' en MySQL y SQLite
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('kitchen_status', 20)->default('queued')->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['requires_kitchen']);
            $table->dropColumn('requires_kitchen');
        });
    }
};
