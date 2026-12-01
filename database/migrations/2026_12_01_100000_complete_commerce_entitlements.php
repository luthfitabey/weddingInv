<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('voucher_code_snapshot')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('template_id')->nullable()->change();
            $table->foreignId('package_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::create('user_template_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->constrained()->cascadeOnDelete();
            $table->string('source', 40);
            $table->unsignedBigInteger('source_id');
            $table->timestamp('activated_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'template_id', 'source', 'source_id'], 'template_entitlement_source_unique');
            $table->index(['user_id', 'template_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_template_entitlements');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('package_id');
            $table->foreignId('template_id')->nullable(false)->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('voucher_code_snapshot');
        });
    }
};
