<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_redemptions', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->foreign('voucher_id', 'voucher_redemptions_voucher_fk')
                ->references('id')
                ->on('vouchers')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('voucher_redemptions', function (Blueprint $table) {
            $table->dropForeign('voucher_redemptions_voucher_fk');
            $table->foreign('voucher_id')->references('id')->on('vouchers')->cascadeOnDelete();
        });
    }
};
