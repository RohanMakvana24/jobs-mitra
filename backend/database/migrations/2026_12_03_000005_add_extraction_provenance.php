<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('extraction_jobs', function (Blueprint $table) {
            $table->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $table->char('input_fingerprint', 64)->nullable();
            $table->timestamp('completed_at')->nullable();
        });
        Schema::table('extraction_attempts', function (Blueprint $table) {
            $table->string('gateway', 32)->nullable();
            $table->string('prompt_version', 32)->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->string('error_category', 48)->nullable();
        });
        Schema::table('extracted_records', function (Blueprint $table) {
            $table->json('confidence_metadata')->nullable();
            $table->timestamp('completed_at')->nullable();
        });
        Schema::create('extraction_validation_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('extracted_record_id')->constrained()->restrictOnDelete();
            $table->string('field_path')->nullable();
            $table->string('error_code', 64);
            $table->text('safe_message')->nullable();
            $table->timestamps();
        });
        Schema::create('verification_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('extracted_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('recruitment_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 24)->default('pending');
            $table->string('proposed_decision', 24)->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
        Schema::create('verification_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verification_case_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('field_path')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->text('source_excerpt')->nullable();
            $table->boolean('is_official')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_evidence');
        Schema::dropIfExists('verification_cases');
        Schema::dropIfExists('extraction_validation_errors');
        Schema::table('extracted_records', fn (Blueprint $table) => $table->dropColumn(['confidence_metadata', 'completed_at']));
        Schema::table('extraction_attempts', fn (Blueprint $table) => $table->dropColumn(['gateway', 'prompt_version', 'input_tokens', 'output_tokens', 'error_category']));
        Schema::table('extraction_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('document_id');
            $table->dropColumn(['input_fingerprint', 'completed_at']);
        });
    }
};
