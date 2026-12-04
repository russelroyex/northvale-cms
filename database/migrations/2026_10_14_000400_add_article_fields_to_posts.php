<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('title_highlight')->nullable()->after('title');
            $table->string('cover_caption')->nullable()->after('cover_alt');
            $table->string('cover_credit')->nullable()->after('cover_caption');
            $table->json('tags')->nullable()->after('category_id');
        });
        Schema::table('pages', function (Blueprint $table) {
            $table->json('options')->nullable()->after('show_in_sitemap');
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn(['title_highlight', 'cover_caption', 'cover_credit', 'tags']));
        Schema::table('pages', fn (Blueprint $t) => $t->dropColumn('options'));
    }
};
