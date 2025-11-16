<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This migration creates the products table to store product data from CSV uploads.
     * The table supports UPSERT operations using the unique_key column.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            // Foreign key to track which upload created/updated this product
            $table->foreignId('file_upload_id')
                  ->nullable()
                  ->constrained('file_uploads')
                  ->nullOnDelete()
                  ->comment('Last file upload that modified this product');

            // CSV Fields - UNIQUE_KEY is the natural key for UPSERT operations
            $table->string('unique_key')->unique()->index()->comment('Natural key from CSV for UPSERT');
            $table->string('product_title');
            $table->text('product_description')->nullable();
            $table->string('style_number')->nullable()->comment('STYLE# from CSV');
            $table->string('sanmar_mainframe_color')->nullable();
            $table->string('size')->nullable();
            $table->string('color_name')->nullable();
            $table->decimal('piece_price', 10, 2)->nullable()->comment('Price with 2 decimal precision');

            $table->timestamps();

            // Indexes for common query patterns
            $table->index('product_title');
            $table->index('style_number');
            $table->index('size');
            $table->index('color_name');
            $table->index(['style_number', 'size', 'color_name'], 'product_variant_index');
            $table->index('created_at');
            $table->index('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
