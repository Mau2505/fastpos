<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('locked_by_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('locked_at')->nullable()->after('locked_by_user_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->enum('status', ['pending', 'sent', 'cancelled_restocked', 'cancelled_wasted'])
                ->default('pending')
                ->index()
                ->after('sent_to_kitchen');
            $table->boolean('inventory_deducted')->default(false)->after('status');
            $table->decimal('unit_cost_snapshot', 12, 2)->default(0)->after('inventory_deducted');
            $table->string('cancellation_reason')->nullable()->after('unit_cost_snapshot');
        });

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreignId('order_item_id')
                ->nullable()
                ->after('order_id')
                ->constrained('order_items')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_item_id');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn([
                'status',
                'inventory_deducted',
                'unit_cost_snapshot',
                'cancellation_reason',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('locked_by_user_id');
            $table->dropColumn('locked_at');
        });
    }
};
