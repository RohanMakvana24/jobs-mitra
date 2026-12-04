<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sources', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->json('languages')->nullable();
            $table->char('normalized_base_hash', 64)->nullable();
            $table->string('trust_level', 32)->nullable();
            $table->text('verification_evidence')->nullable();
            $table->unsignedInteger('config_version')->default(0);
            $table->string('configuration_status', 20)->default('draft');
            $table->string('operational_status', 20)->default('not_started');
            $table->index(['source_type', 'is_enabled'], 'sources_registry_type_enabled');
            $table->index(['normalized_base_hash', 'source_type', 'organization_id'], 'sources_registry_duplicate_lookup');
        });

        Schema::table('source_crawl_configs', function (Blueprint $table) {
            $table->string('request_method', 4)->default('GET');
            $table->string('schedule_mode', 12)->default('interval');
            $table->unsignedTinyInteger('max_retries')->default(2);
            $table->unsignedSmallInteger('max_pages_per_run')->default(10);
            $table->unsignedSmallInteger('max_documents_per_run')->default(20);
            $table->unsignedInteger('request_delay_ms')->default(1000);
            $table->json('allowed_domains')->nullable();
            $table->json('allowed_document_types')->nullable();
            $table->unsignedInteger('max_response_bytes')->default(1048576);
            $table->unsignedInteger('max_document_bytes')->default(10485760);
            $table->unsignedSmallInteger('jitter_seconds')->default(0);
            $table->timestamp('paused_until')->nullable();
            $table->json('maintenance_window')->nullable();
            $table->json('parser')->nullable();
        });

        Schema::table('source_endpoints', function (Blueprint $table) {
            $table->string('name', 160)->nullable();
            $table->string('parser_adapter', 40)->nullable();
            $table->string('content_format', 12)->nullable();
            $table->unsignedSmallInteger('priority')->default(100);
            $table->unsignedInteger('interval_minutes')->nullable();
            $table->json('parser')->nullable();
            $table->json('historical_archive')->nullable();
            $table->json('allowed_document_types')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('retired')->default(false);
        });

        Schema::table('source_sync_states', function (Blueprint $table) {
            $table->timestamp('last_connectivity_at')->nullable();
            $table->string('last_connectivity_status', 24)->nullable();
        });

        Schema::create('source_permission_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('config_version');
            $table->string('status', 32);
            $table->boolean('ownership_verified')->default(false);
            $table->text('ownership_evidence')->nullable();
            $table->string('robots_status', 24);
            $table->string('terms_status', 24);
            $table->text('robots_evidence')->nullable();
            $table->text('terms_evidence')->nullable();
            $table->text('document_restrictions')->nullable();
            $table->unsignedInteger('minimum_interval_minutes')->nullable();
            $table->json('allowed_endpoint_ids')->nullable();
            $table->boolean('diagnostic_access')->default(false);
            $table->text('notes')->nullable();
            $table->date('next_review_date')->nullable();
            $table->timestamps();
            $table->index(['source_id', 'id'], 'source_reviews_latest');
        });

        Schema::create('source_configuration_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version');
            $table->string('reason', 500);
            $table->string('validation_status', 20);
            $table->json('changed_fields');
            $table->json('before_config')->nullable();
            $table->json('after_config');
            $table->timestamps();
            $table->unique(['source_id', 'version'], 'source_revisions_version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('source_configuration_revisions');
        Schema::dropIfExists('source_permission_reviews');

        Schema::table('source_sync_states', fn (Blueprint $table) => $table->dropColumn(['last_connectivity_at', 'last_connectivity_status']));
        Schema::table('source_endpoints', fn (Blueprint $table) => $table->dropColumn([
            'name', 'parser_adapter', 'content_format', 'priority', 'interval_minutes', 'parser', 'historical_archive',
            'allowed_document_types', 'metadata', 'retired',
        ]));
        Schema::table('source_crawl_configs', fn (Blueprint $table) => $table->dropColumn([
            'request_method', 'schedule_mode', 'max_retries', 'max_pages_per_run', 'max_documents_per_run',
            'request_delay_ms', 'allowed_domains', 'allowed_document_types', 'max_response_bytes',
            'max_document_bytes', 'jitter_seconds', 'paused_until', 'maintenance_window', 'parser',
        ]));
        Schema::table('sources', function (Blueprint $table) {
            $table->dropIndex('sources_registry_type_enabled');
            $table->dropIndex('sources_registry_duplicate_lookup');
            $table->dropColumn([
                'description', 'languages', 'normalized_base_hash', 'trust_level', 'verification_evidence',
                'config_version', 'configuration_status', 'operational_status',
            ]);
        });
    }
};
