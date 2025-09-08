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
        Schema::create('media_attachments', function (Blueprint $table) {
            $table->id();
            
            // Polymorphe Beziehung zum attachable Model
            $table->string('attachable_type');
            $table->unsignedBigInteger('attachable_id');
            
            // Beziehung zur Media File
            $table->unsignedBigInteger('media_file_id');
            
            // Rolle und Position
            $table->string('role')->nullable(); // z.B. 'profile_photo', 'main_image'
            $table->unsignedInteger('position')->default(0);
            
            // Realm und Zugriffskontrolle
            $table->enum('realm', ['public', 'internal', 'private'])->default('private');
            $table->string('access_scope_type')->nullable();
            $table->unsignedBigInteger('access_scope_id')->nullable();
            
            // Zusätzliche Metadaten
            $table->json('meta')->nullable();
            
            $table->timestamps();
            
            // Foreign Keys
            $table->foreign('media_file_id')->references('id')->on('media_files')->onDelete('cascade');
            
            // Indexe
            $table->index(['attachable_type', 'attachable_id']);
            $table->index(['media_file_id']);
            $table->index(['access_scope_type', 'access_scope_id']);
            $table->index(['realm']);
            $table->index(['role']);
            $table->index(['position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_attachments');
    }
};
