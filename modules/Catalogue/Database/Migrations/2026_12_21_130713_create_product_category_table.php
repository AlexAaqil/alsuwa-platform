<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_category', function (Blueprint $table) {
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();

            $table->foreignId('product_category_id')
                ->constrained('product_categories')
                ->cascadeOnDelete();

            $table->primary(['product_id', 'product_category_id']);
            $table->index('product_category_id', 'pcat_pivot_category_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_category');
    }
};