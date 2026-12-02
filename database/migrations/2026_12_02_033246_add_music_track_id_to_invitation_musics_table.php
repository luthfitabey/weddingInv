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
        Schema::table('invitation_musics', function (Blueprint $table) {
            $table->foreignId('music_track_id')->nullable()->constrained('music_tracks')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invitation_musics', function (Blueprint $table) {
            $table->dropConstrainedForeignId('music_track_id');
        });
    }
};
