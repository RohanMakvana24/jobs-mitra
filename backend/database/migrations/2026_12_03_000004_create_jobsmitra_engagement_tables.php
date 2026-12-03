<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_recruitments', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->timestamps();
            $t->primary(['user_id', 'recruitment_id']);
        });
        Schema::create('recruitment_watchlists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->json('event_preferences')->nullable();
            $t->boolean('notifications_enabled')->default(true);
            $t->timestamps();
            $t->unique(['user_id', 'recruitment_id']);
        });
        Schema::create('student_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_post_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('status', 32)->default('interested');
            $t->date('applied_on')->nullable();
            $t->text('private_notes')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });
        Schema::create('student_application_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_application_id')->constrained('student_applications', 'id', 'application_status_history_fk')->cascadeOnDelete();
            $t->string('old_status', 32)->nullable();
            $t->string('new_status', 32);
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recruitment_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_update_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('type', 48);
            $t->string('title');
            $t->text('body')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->string('event_key')->unique();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });
        Schema::create('notification_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('notification_type', 48);
            $t->boolean('in_app_enabled')->default(true);
            $t->boolean('email_enabled')->default(false);
            $t->timestamps();
            $t->unique(['user_id', 'notification_type']);
        });
        Schema::create('notification_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('notification_id')->constrained()->cascadeOnDelete();
            $t->string('channel', 24);
            $t->string('status', 24)->default('pending');
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('failed_at')->nullable();
            $t->text('safe_failure_reason')->nullable();
            $t->string('idempotency_key')->unique();
            $t->timestamps();
            $t->unique(['notification_id', 'channel']);
            $t->index(['status', 'scheduled_at']);
        });
        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id();
            $t->string('notification_type', 48);
            $t->string('channel', 24);
            $t->string('language', 8);
            $t->string('subject')->nullable();
            $t->text('body');
            $t->timestamps();
            $t->unique(['notification_type', 'channel', 'language'], 'notification_template_unique');
        });
        Schema::create('scheduled_reminders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->string('reminder_type', 40);
            $t->timestamp('scheduled_at');
            $t->string('status', 24)->default('pending');
            $t->string('idempotency_key')->unique();
            $t->timestamps();
            $t->index(['status', 'scheduled_at']);
        });

        Schema::create('recruitment_daily_metrics', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->date('metric_date');
            $t->unsignedInteger('unique_views')->default(0);
            $t->unsignedInteger('watchlist_additions')->default(0);
            $t->unsignedInteger('save_additions')->default(0);
            $t->unsignedInteger('apply_clicks')->default(0);
            $t->unsignedInteger('verified_updates')->default(0);
            $t->timestamps();
            $t->unique(['recruitment_id', 'metric_date']);
        });
        Schema::create('recruitment_trending_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->decimal('score', 12, 4);
            $t->timestamp('calculated_at');
            $t->timestamps();
            $t->index(['score', 'calculated_at']);
        });
        Schema::create('analytics_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('event_type', 40);
            $t->char('dedupe_hash', 64)->nullable();
            $t->boolean('bot_suspected')->default(false);
            $t->timestamp('occurred_at');
            $t->timestamps();
            $t->index(['recruitment_id', 'occurred_at']);
        });
        Schema::create('trending_configurations', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->json('weights');
            $t->unsignedSmallInteger('window_days')->default(7);
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        Schema::create('media_assets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('storage_disk');
            $t->string('storage_path', 2048);
            $t->string('mime_type');
            $t->unsignedBigInteger('file_size');
            $t->string('alt_text')->nullable();
            $t->timestamps();
        });
        Schema::create('blog_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });
        Schema::create('blog_tags', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });
        Schema::create('blogs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('blog_category_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('featured_media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('content')->nullable();
            $t->string('publication_status', 24)->default('draft');
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->string('seo_title')->nullable();
            $t->text('seo_description')->nullable();
            $t->timestamps();
            $t->index(['publication_status', 'published_at']);
        });
        Schema::create('blog_tag_relations', function (Blueprint $t) {
            $t->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $t->foreignId('blog_tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['blog_id', 'blog_tag_id']);
        });
        Schema::create('blog_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('blog_id')->constrained()->restrictOnDelete();
            $t->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->longText('content')->nullable();
            $t->timestamps();
        });
        Schema::create('blog_related_recruitments', function (Blueprint $t) {
            $t->foreignId('blog_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->primary(['blog_id', 'recruitment_id']);
        });
        Schema::create('seo_metadata', function (Blueprint $t) {
            $t->id();
            $t->string('entity_type', 80);
            $t->unsignedBigInteger('entity_id');
            $t->string('canonical_url', 2048)->nullable();
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->string('og_image_url', 2048)->nullable();
            $t->boolean('is_indexable')->default(true);
            $t->boolean('include_in_sitemap')->default(true);
            $t->timestamps();
            $t->unique(['entity_type', 'entity_id']);
        });
        Schema::create('url_redirects', function (Blueprint $t) {
            $t->id();
            $t->string('old_path')->unique();
            $t->string('new_path');
            $t->unsignedSmallInteger('http_status')->default(301);
            $t->timestamps();
        });
        Schema::create('platform_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->json('value')->nullable();
            $t->string('value_type', 24);
            $t->timestamps();
        });
        Schema::create('feature_flags', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->boolean('is_enabled')->default(false);
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 80);
            $t->string('entity_type', 80);
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->json('before_values')->nullable();
            $t->json('after_values')->nullable();
            $t->string('correlation_id')->nullable();
            $t->timestamps();
            $t->index(['entity_type', 'entity_id']);
        });
        Schema::create('administrative_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 80);
            $t->string('status', 24);
            $t->text('safe_summary')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['administrative_actions', 'audit_logs', 'feature_flags', 'platform_settings', 'url_redirects', 'seo_metadata', 'blog_related_recruitments', 'blog_revisions', 'blog_tag_relations', 'blogs', 'blog_tags', 'blog_categories', 'media_assets', 'trending_configurations', 'analytics_events', 'recruitment_trending_scores', 'recruitment_daily_metrics', 'scheduled_reminders', 'notification_templates', 'notification_deliveries', 'notification_preferences', 'notifications', 'student_application_status_history', 'student_applications', 'recruitment_watchlists', 'saved_recruitments'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
