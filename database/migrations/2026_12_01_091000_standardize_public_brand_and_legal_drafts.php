<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->whereIn('key', ['brand.name', 'mail.from_name', 'seo.default_title'])
            ->whereIn('value', ["Elora's Invitation", 'Elora Invitation', 'Elora'])
            ->update(['value' => "Elea's Invitation", 'updated_at' => now()]);

        DB::table('pages')
            ->whereIn('slug', ['terms', 'privacy'])
            ->whereIn('content', [
                'Lengkapi dan tinjau dokumen ini sebelum dipublikasikan.',
                'Lengkapi dan tinjau dokumen ini sebelum dipublikasikan',
            ])
            ->update([
                'content' => Page::LEGAL_DRAFT_PLACEHOLDER,
                'is_published' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('pages')
            ->whereIn('slug', ['terms', 'privacy'])
            ->where('content', Page::LEGAL_DRAFT_PLACEHOLDER)
            ->update([
                'content' => 'Lengkapi dan tinjau dokumen ini sebelum dipublikasikan.',
                'is_published' => false,
                'updated_at' => now(),
            ]);
    }
};
