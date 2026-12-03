<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->constrained()->restrictOnDelete();
            $t->date('exam_date')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->string('shift')->nullable();
            $t->string('status', 24)->default('tentative');
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('exam_subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->decimal('marks', 8, 2)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('exam_patterns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->constrained()->restrictOnDelete();
            $t->decimal('total_marks', 8, 2)->nullable();
            $t->unsignedInteger('duration_minutes')->nullable();
            $t->decimal('negative_marking', 5, 2)->nullable();
            $t->text('official_text')->nullable();
            $t->timestamps();
        });
        Schema::create('syllabi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('organization_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('examination_type_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('title');
            $t->unsignedSmallInteger('year')->nullable();
            $t->timestamps();
        });
        Schema::create('syllabus_topics', function (Blueprint $t) {
            $t->id();
            $t->foreignId('syllabus_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('syllabus_topics')->cascadeOnDelete();
            $t->string('title');
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('question_papers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('organization_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('examination_type_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('title');
            $t->unsignedSmallInteger('exam_year');
            $t->string('paper_set', 24)->nullable();
            $t->string('language', 8)->nullable();
            $t->timestamps();
            $t->index(['organization_id', 'exam_year']);
        });
        Schema::create('answer_keys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('version_type', 24);
            $t->string('paper_set', 24)->nullable();
            $t->date('published_on')->nullable();
            $t->timestamps();
        });
        Schema::create('call_letters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('official_url', 2048);
            $t->date('available_from')->nullable();
            $t->date('available_until')->nullable();
            $t->timestamps();
        });
        Schema::create('recruitment_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('revision_number')->default(1);
            $t->date('published_on')->nullable();
            $t->string('status', 24)->default('provisional');
            $t->timestamps();
            $t->unique(['recruitment_exam_stage_id', 'revision_number'], 'exam_result_revision_unique');
        });
        Schema::create('merit_lists', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('revision_number')->default(1);
            $t->string('status', 24)->default('provisional');
            $t->date('published_on')->nullable();
            $t->timestamps();
        });
        Schema::create('recruitment_cutoffs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_exam_stage_id')->constrained()->restrictOnDelete();
            $t->foreignId('reservation_category_id')->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_post_id')->nullable()->constrained()->restrictOnDelete();
            $t->decimal('marks', 8, 2);
            $t->unsignedSmallInteger('revision_number')->default(1);
            $t->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $t->timestamps();
        });

        Schema::create('crawl_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained()->restrictOnDelete();
            $t->string('mode', 24);
            $t->string('status', 24)->default('pending');
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->unsignedInteger('items_discovered')->default(0);
            $t->timestamps();
            $t->index(['source_id', 'started_at']);
        });
        Schema::create('crawl_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('crawl_run_id')->constrained()->restrictOnDelete();
            $t->foreignId('source_endpoint_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('status', 24)->default('pending');
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('next_retry_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'next_retry_at']);
        });
        Schema::create('discovered_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained()->restrictOnDelete();
            $t->foreignId('crawl_run_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('external_identifier')->nullable();
            $t->string('url', 2048);
            $t->char('url_hash', 64);
            $t->char('content_fingerprint', 64)->nullable();
            $t->string('status', 24)->default('discovered');
            $t->timestamp('discovered_at');
            $t->timestamps();
            $t->unique(['source_id', 'url_hash']);
            $t->index(['source_id', 'external_identifier']);
            $t->index(['source_id', 'content_fingerprint']);
        });
        Schema::create('source_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('discovered_item_id')->constrained()->restrictOnDelete();
            $t->char('content_fingerprint', 64);
            $t->string('storage_path', 2048)->nullable();
            $t->timestamp('captured_at');
            $t->timestamps();
            $t->unique(['discovered_item_id', 'content_fingerprint'], 'snapshot_item_fingerprint_unique');
        });
        Schema::create('crawl_errors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('crawl_task_id')->constrained()->restrictOnDelete();
            $t->string('error_code', 64);
            $t->text('safe_message');
            $t->timestamp('occurred_at');
            $t->timestamps();
        });
        Schema::create('historical_backfill_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('start_year')->nullable();
            $t->unsignedSmallInteger('end_year')->nullable();
            $t->string('status', 24)->default('pending');
            $t->timestamps();
        });
        Schema::create('historical_backfill_checkpoints', function (Blueprint $t) {
            $t->id();
            $t->foreignId('historical_backfill_run_id')->constrained('historical_backfill_runs', 'id', 'backfill_checkpoint_run_fk')->restrictOnDelete();
            $t->string('cursor', 2048)->nullable();
            $t->unsignedInteger('processed_count')->default(0);
            $t->timestamps();
        });

        Schema::create('extraction_jobs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('discovered_item_id')->constrained()->restrictOnDelete();
            $t->string('status', 24)->default('pending');
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('next_retry_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'next_retry_at']);
        });
        Schema::create('extraction_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('extraction_job_id')->constrained()->restrictOnDelete();
            $t->string('method', 32);
            $t->string('status', 24);
            $t->string('model_alias')->nullable();
            $t->unsignedInteger('duration_ms')->nullable();
            $t->text('safe_error')->nullable();
            $t->timestamps();
        });
        Schema::create('extracted_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('extraction_attempt_id')->constrained()->restrictOnDelete();
            $t->json('payload');
            $t->string('schema_version', 32);
            $t->string('status', 24)->default('unverified');
            $t->timestamps();
        });
        Schema::create('verification_decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('extracted_record_id')->constrained()->restrictOnDelete();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('decision', 24);
            $t->text('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('verification_conflicts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('extracted_record_id')->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('field_name');
            $t->json('proposed_value')->nullable();
            $t->json('official_value')->nullable();
            $t->string('status', 24)->default('open');
            $t->timestamps();
        });
        Schema::create('ingestion_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('extracted_record_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('recruitment_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('decision', 24);
            $t->string('idempotency_key')->unique();
            $t->timestamps();
        });
        Schema::create('publishing_jobs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->string('status', 24)->default('pending');
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('next_retry_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'next_retry_at']);
        });
        Schema::create('outbox_events', function (Blueprint $t) {
            $t->id();
            $t->string('event_type', 80);
            $t->string('aggregate_type', 80);
            $t->unsignedBigInteger('aggregate_id');
            $t->json('payload');
            $t->string('idempotency_key')->unique();
            $t->timestamp('available_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamps();
            $t->index(['published_at', 'available_at']);
        });
    }

    public function down(): void
    {
        foreach (['outbox_events', 'publishing_jobs', 'ingestion_events', 'verification_conflicts', 'verification_decisions', 'extracted_records', 'extraction_attempts', 'extraction_jobs', 'historical_backfill_checkpoints', 'historical_backfill_runs', 'crawl_errors', 'source_snapshots', 'discovered_items', 'crawl_tasks', 'crawl_runs', 'recruitment_cutoffs', 'merit_lists', 'recruitment_results', 'call_letters', 'answer_keys', 'question_papers', 'syllabus_topics', 'syllabi', 'exam_patterns', 'exam_subjects', 'exam_schedules'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
