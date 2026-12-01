<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->text('description')->nullable()->after('slug');
        });

        Schema::table('user_package_subscriptions', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->change();
            $table->string('status', 20)->default('active')->after('order_id');
            $table->foreignId('renewed_from_id')
                ->nullable()
                ->constrained('user_package_subscriptions')
                ->nullOnDelete();
            $table->index(['user_id', 'status', 'expires_at'], 'ups_user_status_exp_idx');
        });

        DB::table('user_package_subscriptions')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }

    public function down(): void
    {
        if (DB::table('user_package_subscriptions')->whereNull('started_at')->exists()) {
            throw new RuntimeException('Cannot roll back subscription lifecycle while pending subscription history exists.');
        }

        Schema::table('user_package_subscriptions', function (Blueprint $table) {
            $table->dropIndex('ups_user_status_exp_idx');
            $table->dropConstrainedForeignId('renewed_from_id');
            $table->dropColumn('status');
            $table->timestamp('started_at')->nullable(false)->change();
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
