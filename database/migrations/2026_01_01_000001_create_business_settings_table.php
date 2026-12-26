<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();
            $table->string('business_name')->default('Mi Local POS');
            $table->string('logo_path')->nullable();
            $table->string('currency_symbol', 10)->default('$');
            $table->string('currency_code', 10)->default('COP');
            $table->unsignedInteger('total_tables')->default(12);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_settings');
    }
};
