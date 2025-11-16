<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This migration creates the file_uploads table to track CSV file upload history.
     * Each record represents a single file upload with its processing status.
     */
    public function up(): void
    {
        Schema::create('file_uploads', function (Blueprint $table) {
            $table->id();

            // File information
            $table->string('filename');
            $table->string('file_path');
            $table->unsignedBigInteger('file_size')->nullable()->comment('File size in bytes');

            // Processing status tracking
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])
                  ->default('pending')
                  ->index();

            // Error tracking
            $table->text('error_message')->nullable();

            // Processing metadata
            $table->unsignedInteger('total_rows')->nullable()->comment('Total rows in CSV');
            $table->unsignedInteger('processed_rows')->nullable()->comment('Successfully processed rows');
            $table->unsignedInteger('failed_rows')->nullable()->comment('Failed rows');

            // Processing timestamps
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            // Indexes for common queries
            $table->index('created_at');
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('file_uploads');
    }
};
