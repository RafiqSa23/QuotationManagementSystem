<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->integer('sort_order')->default(0);
            $table->string('item_name', 200);
            $table->text('description')->nullable();
            $table->string('unit', 30);
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 19, 4);
            $table->string('discount_type', 20)->default('fixed');
            $table->decimal('discount_value', 19, 4)->default(0);
            $table->decimal('discount_amount', 19, 4)->default(0);
            $table->boolean('is_taxable')->default(true);
            $table->decimal('line_total', 19, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
    }
};
