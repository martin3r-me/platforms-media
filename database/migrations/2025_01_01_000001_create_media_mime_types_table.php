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
        Schema::create('media_mime_types', function (Blueprint $table) {
            $table->id();
            $table->string('mime_type')->unique();
            $table->string('description')->nullable();
            $table->string('extension')->nullable();
            $table->boolean('is_image')->default(false);
            $table->boolean('is_video')->default(false);
            $table->boolean('is_document')->default(false);
            $table->boolean('is_audio')->default(false);
            $table->timestamps();
            
            $table->index(['is_image', 'is_video', 'is_document', 'is_audio']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_mime_types');
    }
};
