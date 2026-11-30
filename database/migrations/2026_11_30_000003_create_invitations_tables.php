<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('event_type')->default('Wedding');
            $table->string('status')->default('draft');
            $table->string('guest_name')->default('Nama Tamu');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('invitation_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('tab');
            $table->json('data');
            $table->timestamps();
            $table->unique(['invitation_id', 'tab']);
        });

        Schema::create('invitation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('Akad');
            $table->string('name');
            $table->timestamp('starts_at')->nullable();
            $table->string('venue_name')->nullable();
            $table->text('address')->nullable();
            $table->string('maps_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('invitation_stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('date_label')->nullable();
            $table->text('body');
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('invitation_galleries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('invitation_musics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('path');
            $table->boolean('autoplay')->default(false);
            $table->timestamps();
        });

        Schema::create('gift_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('bank');
            $table->string('provider_name');
            $table->string('account_number');
            $table->string('account_name');
            $table->string('qris_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_accounts');
        Schema::dropIfExists('invitation_musics');
        Schema::dropIfExists('invitation_galleries');
        Schema::dropIfExists('invitation_stories');
        Schema::dropIfExists('invitation_events');
        Schema::dropIfExists('invitation_contents');
        Schema::dropIfExists('invitations');
    }
};
