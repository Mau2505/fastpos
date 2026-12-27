<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->enum('kitchen_status', ['queued', 'preparing', 'ready'])
                ->default('queued')
                ->index()
                ->after('status');
            $table->timestamp('sent_to_kitchen_at')->nullable()->after('kitchen_status');
            $table->timestamp('kitchen_ready_at')->nullable()->after('sent_to_kitchen_at');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex(['kitchen_status']);
            $table->dropColumn([
                'kitchen_status',
                'sent_to_kitchen_at',
                'kitchen_ready_at',
            ]);
        });
    }
};
