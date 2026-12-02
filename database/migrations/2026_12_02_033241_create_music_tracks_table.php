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
        Schema::create('music_tracks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('artist', 150);
            $table->string('category', 100);
            $table->string('audio_path');
            $table->string('cover_path')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->text('description')->nullable();
            $table->string('license_name', 255);
            $table->string('license_url', 500)->nullable();
            $table->boolean('rights_confirmed')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('music_tracks');
    }
};
