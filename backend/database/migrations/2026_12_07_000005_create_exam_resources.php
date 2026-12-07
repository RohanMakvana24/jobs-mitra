<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_resources', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('kind', 24)->index();
            $table->foreignId('recruitment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('recruitment_exam_stage_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('examination_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('exam_year')->index();
            $table->unsignedInteger('published_version')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_resource_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_resource_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('title');
            $table->date('exam_date')->nullable();
            $table->string('evidence_url', 2048);
            $table->string('attachment_url', 2048)->nullable();
            $table->string('reason', 1000);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['exam_resource_id', 'version'], 'exam_resource_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_resource_revisions');
        Schema::dropIfExists('exam_resources');
    }
};
