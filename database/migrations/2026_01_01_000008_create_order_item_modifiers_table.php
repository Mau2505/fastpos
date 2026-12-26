<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['remove', 'swap', 'extra']);
            $table->foreignId('original_ingredient_id')->nullable()->constrained('ingredients')->restrictOnDelete();
            $table->foreignId('replacement_ingredient_id')->nullable()->constrained('ingredients')->restrictOnDelete();
            $table->decimal('quantity', 10, 2)->default(0);
            $table->decimal('extra_price', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_modifiers');
    }
};
