<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('document_type', 40);
            $t->string('language', 8)->nullable();
            $t->date('official_publication_date')->nullable();
            $t->string('verification_status', 24)->default('unverified');
            $t->timestamps();
        });
        Schema::create('document_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('version_number');
            $t->string('source_url', 2048)->nullable();
            $t->string('mime_type')->nullable();
            $t->string('file_extension', 20)->nullable();
            $t->unsignedBigInteger('file_size')->nullable();
            $t->char('sha256', 64)->nullable()->unique();
            $t->string('storage_disk')->nullable();
            $t->string('storage_path', 2048)->nullable();
            $t->string('download_status', 24)->default('external');
            $t->string('extraction_status', 24)->default('pending');
            $t->unsignedInteger('page_count')->nullable();
            $t->timestamps();
            $t->unique(['document_id', 'version_number']);
        });
        Schema::create('recruitment_documents', function (Blueprint $t) {
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->constrained()->restrictOnDelete();
            $t->string('role', 40)->nullable();
            $t->primary(['recruitment_id', 'document_id']);
        });
        Schema::create('document_source_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->restrictOnDelete();
            $t->foreignId('source_id')->constrained()->restrictOnDelete();
            $t->string('url', 2048);
            $t->char('url_hash', 64);
            $t->timestamps();
            $t->unique(['source_id', 'url_hash']);
        });

        Schema::create('recruitment_exam_stages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('examination_type_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('name');
            $t->unsignedSmallInteger('sequence')->default(1);
            $t->string('status', 24)->default('planned');
            $t->timestamps();
            $t->index(['recruitment_id', 'sequence']);
        });
        Schema::create('eligibility_rule_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_post_id')->constrained()->restrictOnDelete();
            $t->foreignId('parent_group_id')->nullable()->constrained('eligibility_rule_groups')->cascadeOnDelete();
            $t->string('operator', 3);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('eligibility_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('eligibility_rule_group_id')->constrained()->cascadeOnDelete();
            $t->string('rule_type', 40);
            $t->string('operator', 16)->nullable();
            $t->string('value')->nullable();
            $t->text('official_text')->nullable();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('recruitment_post_qualifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_post_id')->constrained()->restrictOnDelete();
            $t->foreignId('qualification_id')->constrained()->restrictOnDelete();
            $t->foreignId('qualification_specialization_id')->nullable()->constrained('qualification_specializations', 'id', 'post_qualification_specialization_fk')->restrictOnDelete();
            $t->foreignId('eligibility_rule_group_id')->nullable()->constrained('eligibility_rule_groups', 'id', 'post_eligibility_group_fk')->cascadeOnDelete();
            $t->decimal('minimum_marks', 5, 2)->nullable();
            $t->text('official_text')->nullable();
            $t->timestamps();
            $t->index(['qualification_id', 'recruitment_post_id'], 'post_qualification_lookup');
        });
        Schema::create('recruitment_age_relaxations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_post_id')->constrained()->restrictOnDelete();
            $t->foreignId('reservation_category_id')->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('years')->nullable();
            $t->text('official_text')->nullable();
            $t->timestamps();
            $t->unique(['recruitment_post_id', 'reservation_category_id'], 'post_age_relax_unique');
        });
        Schema::create('recruitment_experience_requirements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_post_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('minimum_months')->nullable();
            $t->string('field')->nullable();
            $t->text('official_text')->nullable();
            $t->timestamps();
        });
        Schema::create('recruitment_application_fees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('reservation_category_id')->nullable()->constrained()->restrictOnDelete();
            $t->decimal('amount', 10, 2)->nullable();
            $t->string('currency', 3)->default('INR');
            $t->text('official_text')->nullable();
            $t->timestamps();
        });

        Schema::create('recruitment_important_dates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_exam_stage_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('event_type', 48);
            $t->string('title')->nullable();
            $t->date('start_date')->nullable();
            $t->timestamp('start_at')->nullable();
            $t->date('end_date')->nullable();
            $t->timestamp('end_at')->nullable();
            $t->string('precision', 16)->default('unknown');
            $t->string('timezone', 64)->nullable();
            $t->string('status', 24)->default('tentative');
            $t->string('verification_status', 24)->default('unverified');
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->timestamps();
            $t->index(['recruitment_id', 'event_type']);
        });
        Schema::create('recruitment_date_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_important_date_id')->constrained()->restrictOnDelete();
            $t->date('old_start_date')->nullable();
            $t->date('new_start_date')->nullable();
            $t->timestamp('old_start_at')->nullable();
            $t->timestamp('new_start_at')->nullable();
            $t->date('old_end_date')->nullable();
            $t->date('new_end_date')->nullable();
            $t->timestamp('old_end_at')->nullable();
            $t->timestamp('new_end_at')->nullable();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('recruitment_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_post_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_exam_stage_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('update_type', 48);
            $t->string('title');
            $t->text('summary')->nullable();
            $t->json('changes')->nullable();
            $t->date('official_publication_date')->nullable();
            $t->date('effective_date')->nullable();
            $t->timestamp('discovered_at')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->char('content_fingerprint', 64)->nullable();
            $t->string('verification_status', 24)->default('unverified');
            $t->string('publication_status', 24)->default('draft');
            $t->timestamps();
            $t->index(['update_type', 'published_at']);
            $t->index(['recruitment_id', 'published_at']);
        });
        Schema::create('recruitment_timeline_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_update_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_exam_stage_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('event_type', 48);
            $t->string('title');
            $t->date('event_date')->nullable();
            $t->timestamp('event_at')->nullable();
            $t->string('precision', 16)->default('unknown');
            $t->timestamps();
            $t->index(['recruitment_id', 'event_date']);
        });
        Schema::create('recruitment_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->string('status_type', 24);
            $t->string('old_status', 32)->nullable();
            $t->string('new_status', 32);
            $t->foreignId('recruitment_update_id')->nullable()->constrained()->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('recruitment_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_update_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('field_name');
            $t->json('old_value')->nullable();
            $t->json('new_value')->nullable();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['recruitment_revisions', 'recruitment_status_history', 'recruitment_timeline_events', 'recruitment_updates', 'recruitment_date_revisions', 'recruitment_important_dates', 'recruitment_application_fees', 'recruitment_experience_requirements', 'recruitment_age_relaxations', 'recruitment_post_qualifications', 'eligibility_rules', 'eligibility_rule_groups', 'recruitment_exam_stages', 'document_source_links', 'recruitment_documents', 'document_versions', 'documents'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
