<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Arabic (and future languages) for module records: {"ar": {"title": "…", "summary": "…"}} */
return new class extends Migration
{
    protected array $tables = ['pages', 'posts', 'post_categories', 'services', 'case_studies', 'team_members', 'testimonials',
        'offices', 'stats', 'process_steps', 'faqs', 'menu_items'];

    public function up(): void
    {
        foreach ($this->tables as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->json('translations')->nullable());
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('translations'));
        }
    }
};
