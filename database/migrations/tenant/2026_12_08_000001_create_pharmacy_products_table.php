<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_products', function (Blueprint $table) {
            $table->id();

            $table->string('sku', 64)->unique();
            $table->string('name');
            $table->string('active_ingredient')->nullable();
            $table->string('dosage_form', 100)->nullable();
            $table->string('concentration', 100)->nullable();
            $table->string('unit', 32)->default('unidad');
            $table->boolean('requires_prescription')->default(false);
            $table->unsignedInteger('min_stock')->default(0);
            $table->decimal('sale_price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_products');
    }
};
