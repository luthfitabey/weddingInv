<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->boolean('rsvp_enabled')->default(true);
            $table->boolean('rsvp_maybe_enabled')->default(false);
            $table->boolean('wishes_enabled')->default(true);
        });

        Schema::create('invitation_guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('whatsapp', 30);
            $table->string('email')->nullable();
            $table->string('category')->nullable();
            $table->string('group_name')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->string('token', 64)->unique();
            $table->string('delivery_status', 20)->default('pending');
            $table->timestamp('delivered_at')->nullable();
            $table->string('rsvp_status', 20)->default('pending');
            $table->unsignedSmallInteger('attendee_count')->default(0);
            $table->string('rsvp_name')->nullable();
            $table->text('rsvp_message')->nullable();
            $table->timestamp('rsvp_submitted_at')->nullable();
            $table->unsignedInteger('visit_count')->default(0);
            $table->timestamp('last_visited_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();

            $table->index(['invitation_id', 'rsvp_status']);
            $table->index(['invitation_id', 'category']);
        });

        Schema::create('invitation_wishes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained('invitation_guests')->nullOnDelete();
            $table->string('sender_name');
            $table->text('message');
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['invitation_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_wishes');
        Schema::dropIfExists('invitation_guests');

        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn(['rsvp_enabled', 'rsvp_maybe_enabled', 'wishes_enabled']);
        });
    }
};
