<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('mesero')->index()->after('email');
            });

            DB::table('users')->where('email', 'admin@pos.local')->update(['role' => 'admin']);
            DB::table('users')->where('email', 'cajera@pos.local')->update(['role' => 'cajero']);
        }

        Schema::create('cash_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opened_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', ['open', 'closed'])->default('open')->index();
            $table->decimal('opening_amount', 12, 2);
            $table->decimal('sales_cash', 12, 2)->default(0);
            $table->decimal('sales_nequi', 12, 2)->default(0);
            $table->decimal('sales_daviplata', 12, 2)->default(0);
            $table->decimal('sales_card', 12, 2)->default(0);
            $table->decimal('total_inflows', 12, 2)->default(0);
            $table->decimal('total_outflows', 12, 2)->default(0);
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('declared_cash', 12, 2)->nullable();
            $table->decimal('difference', 12, 2)->nullable();
            $table->string('opening_notes')->nullable();
            $table->text('closing_notes')->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_shift_id')->constrained('cash_shifts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('type', ['inflow', 'outflow']);
            $table->decimal('amount', 12, 2);
            $table->string('reason');
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('cash_shift_id')
                ->nullable()
                ->after('user_id')
                ->constrained('cash_shifts')
                ->nullOnDelete();
            $table->index('cash_shift_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_shift_id');
        });

        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_shifts');

        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['role']);
                $table->dropColumn('role');
            });
        }
    }
};
