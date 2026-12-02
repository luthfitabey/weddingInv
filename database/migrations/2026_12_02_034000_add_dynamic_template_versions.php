<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->string('source_type', 20)->default('registry');
            $table->string('publication_status', 20)->default('published');
        });

        DB::table('templates')->update([
            'publication_status' => DB::raw("CASE WHEN is_active = 1 THEN 'published' ELSE 'inactive' END"),
        ]);

        Schema::create('template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('source_path');
            $table->json('components');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['template_id', 'version']);
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->foreignId('template_version_id')
                ->nullable()
                ->constrained('template_versions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('template_version_id');
        });

        Schema::dropIfExists('template_versions');

        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn(['source_type', 'publication_status']);
        });
    }
};
