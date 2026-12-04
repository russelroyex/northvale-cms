<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            // Rich text owned by the page itself (legal pages): shown by every theme in its article/policy design.
            $table->longText('body')->nullable()->after('template');
            $table->string('excerpt', 500)->nullable()->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $t) => $t->dropColumn(['body', 'excerpt']));
    }
};
