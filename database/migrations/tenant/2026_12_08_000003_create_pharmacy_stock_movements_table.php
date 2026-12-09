<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')->constrained('pharmacy_products')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('pharmacy_batches')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->string('type', 16);
            // Signed: positive adds stock, negative removes it
            $table->integer('quantity');
            $table->unsignedInteger('balance_after');
            $table->string('reason')->nullable();

            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_stock_movements');
    }
};
