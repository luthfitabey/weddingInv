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
        Schema::table('templates', function (Blueprint $table) {
            $table->unsignedInteger('usage_quota')->default(1);
        });

        Schema::table('user_template_entitlements', function (Blueprint $table) {
            $table->unsignedInteger('usage_limit')->default(1);
            $table->unsignedInteger('used_count')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_template_entitlements', function (Blueprint $table) {
            $table->dropColumn(['usage_limit', 'used_count']);
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn('usage_quota');
        });
    }
};
