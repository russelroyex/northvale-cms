<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->index();
            $table->string('company')->nullable();
            $table->string('phone', 60)->nullable();
            $table->text('message')->nullable();
            $table->string('service')->nullable();
            $table->string('budget')->nullable();
            $table->json('data')->nullable();
            $table->string('status', 20)->default('new')->index();
            $table->string('source_url', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('lead_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('status', 20)->default('subscribed');
            $table->string('source_url', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('subject');
            $table->longText('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('email_log', function (Blueprint $table) {
            $table->id();
            $table->string('template_key', 80)->nullable();
            $table->string('to');
            $table->string('subject');
            $table->string('status', 20);
            $table->text('error')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // First-party analytics (cookie-less; visitor hash rotates daily with a secret salt)
        Schema::create('analytics_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_hash', 64)->unique();
            $table->string('visitor_hash', 64)->index();
            $table->dateTime('started_at')->index();
            $table->dateTime('last_seen_at');
            $table->string('landing_path', 500);
            $table->string('exit_path', 500)->nullable();
            $table->string('referrer_host')->nullable()->index();
            $table->string('referrer_url', 1000)->nullable();
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('device', 20)->nullable();
            $table->string('browser', 60)->nullable();
            $table->string('os', 60)->nullable();
            $table->string('country_code', 2)->nullable()->index();
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->unsignedInteger('pageviews')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
        });

        Schema::create('analytics_pageviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('analytics_sessions')->cascadeOnDelete();
            $table->string('path', 500);
            $table->string('title')->nullable();
            $table->dateTime('viewed_at')->index();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->index(['path', 'viewed_at']);
        });
    }

    public function down(): void
    {
        foreach (['analytics_pageviews', 'analytics_sessions', 'email_log', 'email_templates', 'newsletter_subscribers', 'lead_notes', 'leads'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
