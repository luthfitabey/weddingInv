<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->boolean('is_popular')->default(false);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason', 500)->nullable();
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->unsignedInteger('duration_days')->nullable();
            $table->unsignedInteger('template_quota')->nullable();
            $table->unsignedBigInteger('promotional_price')->nullable();
            $table->timestamp('promotion_starts_at')->nullable();
            $table->timestamp('promotion_ends_at')->nullable();
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->unsignedBigInteger('maximum_discount')->nullable();
            $table->unsignedInteger('per_user_limit')->nullable();
            $table->json('eligible_template_ids')->nullable();
            $table->json('eligible_category_ids')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_type', 30)->default('template');
            $table->json('product_snapshot')->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('voucher_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('reserved');
            $table->timestamps();
            $table->index(['voucher_id', 'user_id', 'status']);
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status')->nullable();
            $table->string('new_status');
            $table->string('source', 40);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'created_at']);
        });

        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subject_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 150);
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('context')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 1000)->nullable();
            $table->timestamps();
            $table->index(['subject_user_id', 'created_at']);
            $table->index(['actor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('voucher_redemptions');

        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn('is_popular');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['product_type', 'product_snapshot']);
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn(['maximum_discount', 'per_user_limit', 'eligible_template_ids', 'eligible_category_ids']);
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['duration_days', 'template_quota', 'promotional_price', 'promotion_starts_at', 'promotion_ends_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });
    }
};
