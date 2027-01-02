<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('business_settings', 'address')) {
                $table->string('address', 255)->nullable()->after('logo_path');
            }
            if (! Schema::hasColumn('business_settings', 'phone')) {
                $table->string('phone', 50)->nullable()->after('address');
            }
            if (! Schema::hasColumn('business_settings', 'tax_id')) {
                $table->string('tax_id', 60)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('business_settings', 'ticket_footer')) {
                $table->string('ticket_footer', 255)->nullable()->after('tax_id');
            }
            if (! Schema::hasColumn('business_settings', 'ticket_width')) {
                $table->string('ticket_width', 10)->default('80mm')->after('ticket_footer');
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_settings', function (Blueprint $table) {
            $columns = array_filter(
                ['address', 'phone', 'tax_id', 'ticket_footer', 'ticket_width'],
                fn (string $col) => Schema::hasColumn('business_settings', $col)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
