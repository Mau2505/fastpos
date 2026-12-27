<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasIndex('orders', 'idx_orders_status_table_name')) {
                $table->index(['status', 'table_name'], 'idx_orders_status_table_name');
            }
            if (! Schema::hasIndex('orders', 'idx_orders_status_created_at')) {
                $table->index(['status', 'created_at'], 'idx_orders_status_created_at');
            }
            if (! Schema::hasIndex('orders', 'idx_orders_status_paid_method')) {
                $table->index(['status', 'paid_at', 'payment_method'], 'idx_orders_status_paid_method');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasIndex('order_items', 'idx_order_items_order_kitchen')) {
                $table->index(['order_id', 'kitchen_status'], 'idx_order_items_order_kitchen');
            }
            if (! Schema::hasIndex('order_items', 'idx_order_items_order_status')) {
                $table->index(['order_id', 'status'], 'idx_order_items_order_status');
            }
        });

        Schema::table('cash_movements', function (Blueprint $table) {
            if (! Schema::hasIndex('cash_movements', 'idx_cash_movements_shift_type')) {
                $table->index(['cash_shift_id', 'type'], 'idx_cash_movements_shift_type');
            }
            if (! Schema::hasIndex('cash_movements', 'idx_cash_movements_type_created')) {
                $table->index(['type', 'created_at'], 'idx_cash_movements_type_created');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasIndex('orders', 'idx_orders_status_table_name')) {
                $table->dropIndex('idx_orders_status_table_name');
            }
            if (Schema::hasIndex('orders', 'idx_orders_status_created_at')) {
                $table->dropIndex('idx_orders_status_created_at');
            }
            if (Schema::hasIndex('orders', 'idx_orders_status_paid_method')) {
                $table->dropIndex('idx_orders_status_paid_method');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasIndex('order_items', 'idx_order_items_order_kitchen')) {
                $table->dropIndex('idx_order_items_order_kitchen');
            }
            if (Schema::hasIndex('order_items', 'idx_order_items_order_status')) {
                $table->dropIndex('idx_order_items_order_status');
            }
        });

        Schema::table('cash_movements', function (Blueprint $table) {
            if (Schema::hasIndex('cash_movements', 'idx_cash_movements_shift_type')) {
                $table->dropIndex('idx_cash_movements_shift_type');
            }
            if (Schema::hasIndex('cash_movements', 'idx_cash_movements_type_created')) {
                $table->dropIndex('idx_cash_movements_type_created');
            }
        });
    }
};
