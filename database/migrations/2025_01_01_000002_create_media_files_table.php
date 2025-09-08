<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->string('disk')->default('wasabi');
            $table->string('path');
            $table->string('original_name');
            $table->string('hash')->unique(); // Für Duplikat-Erkennung
            $table->unsignedBigInteger('mime_type_id');
            $table->unsignedBigInteger('file_size');
            $table->json('meta')->nullable();
            
            // Bild-spezifische Felder
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            
            // Pool vs. Kontext
            $table->boolean('is_pool_file')->default(false);
            $table->string('category')->nullable(); // Für Pool-Dateien
            
            $table->timestamps();
            
            $table->foreign('mime_type_id')->references('id')->on('media_mime_types')->onDelete('cascade');
            $table->index(['disk', 'path']);
            $table->index(['is_pool_file', 'category']);
            $table->index(['hash']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
