<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_batches', function (Blueprint $table) {
            $table->id();

            // Restrict: a product with inventory history can't be deleted, deactivate it instead
            $table->foreignId('product_id')->constrained('pharmacy_products')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('batch_number', 64);
            $table->date('expires_at');
            // Only changed through App\Actions\Tenant\Pharmacy\RegisterStockMovement
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);

            $table->timestamps();

            $table->unique(['product_id', 'batch_number']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_batches');
    }
};
