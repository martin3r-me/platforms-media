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
        Schema::create('media_image_variants', function (Blueprint $table) {
            $table->id();
            
            // Beziehung zur Media File
            $table->unsignedBigInteger('media_file_id');
            
            // Variant-Details
            $table->string('variant_name'); // z.B. 'thumbnail_4_3', 'large_16_9'
            $table->string('file_path');
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            
            // Format und Qualität
            $table->string('format')->default('webp'); // webp, jpg, png
            $table->unsignedTinyInteger('quality')->default(90);
            
            // Zusätzliche Metadaten
            $table->json('meta')->nullable();
            
            $table->timestamps();
            
            // Foreign Keys
            $table->foreign('media_file_id')->references('id')->on('media_files')->onDelete('cascade');
            
            // Indexe
            $table->index(['media_file_id']);
            $table->index(['variant_name']);
            $table->index(['format']);
            $table->unique(['media_file_id', 'variant_name']); // Eine Variante pro Datei
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_image_variants');
    }
};
