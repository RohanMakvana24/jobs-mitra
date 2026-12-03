<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('account_status', 24)->default('active');
            $t->string('preferred_language', 8)->default('en');
            $t->string('timezone', 64)->default('Asia/Kolkata');
            $t->timestamp('last_login_at')->nullable();
            $t->timestamp('suspended_at')->nullable();
            $t->text('suspension_reason')->nullable();
        });
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('slug')->unique();
            $t->timestamps();
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('slug')->unique();
            $t->timestamps();
        });
        Schema::create('role_user', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'user_id']);
        });
        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });

        Schema::create('states', function (Blueprint $t) {
            $t->id();
            $t->string('name_en');
            $t->string('name_gu')->nullable();
            $t->string('slug')->unique();
            $t->string('code', 12)->unique();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('districts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('state_id')->constrained()->restrictOnDelete();
            $t->string('name_en');
            $t->string('name_gu')->nullable();
            $t->string('slug')->unique();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('departments')->nullOnDelete();
            $t->string('name_en');
            $t->string('name_gu')->nullable();
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('official_website_url', 2048)->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('organizations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('name_en');
            $t->string('name_gu')->nullable();
            $t->string('slug')->unique();
            $t->string('official_website_url', 2048)->nullable();
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('job_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('job_categories')->nullOnDelete();
            $t->string('name_en');
            $t->string('name_gu')->nullable();
            $t->string('slug')->unique();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('qualifications', function (Blueprint $t) {
            $t->id();
            $t->string('name_en');
            $t->string('name_gu')->nullable();
            $t->string('slug')->unique();
            $t->string('level', 40)->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('qualification_specializations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('qualification_id')->constrained()->restrictOnDelete();
            $t->string('name_en');
            $t->string('name_gu')->nullable();
            $t->string('slug')->unique();
            $t->timestamps();
        });
        Schema::create('qualification_aliases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('qualification_id')->constrained()->cascadeOnDelete();
            $t->string('alias');
            $t->string('normalized_alias')->unique();
            $t->timestamps();
        });
        foreach (['reservation_categories', 'employment_types', 'examination_types'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('name_en');
                $t->string('name_gu')->nullable();
                $t->string('slug')->unique();
                $t->boolean('is_active')->default(true);
                $t->unsignedInteger('sort_order')->default(0);
                $t->timestamps();
            });
        }

        Schema::create('student_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->date('date_of_birth')->nullable();
            $t->foreignId('reservation_category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('state_id')->nullable()->constrained()->nullOnDelete();
            $t->string('preferred_language', 8)->default('en');
            $t->unsignedSmallInteger('experience_months')->nullable();
            $t->unsignedTinyInteger('completion_percent')->default(0);
            $t->timestamps();
        });
        Schema::create('student_educations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $t->foreignId('qualification_id')->constrained()->restrictOnDelete();
            $t->foreignId('qualification_specialization_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('passing_year')->nullable();
            $t->string('completion_status', 24);
            $t->decimal('score', 6, 2)->nullable();
            $t->string('score_type', 16)->nullable();
            $t->timestamps();
        });
        Schema::create('student_job_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $t->foreignId('job_category_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('employment_type_id')->nullable()->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['student_profile_id', 'job_category_id', 'employment_type_id'], 'student_job_pref_unique');
        });
        foreach (['departments', 'categories', 'districts'] as $noun) {
            $name = 'student_preferred_'.$noun;
            $foreign = rtrim($noun, 's').'_id';
            if ($noun === 'categories') {
                $foreign = 'job_category_id';
            }
            Schema::create($name, function (Blueprint $t) use ($foreign, $noun) {
                $t->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
                $t->foreignId($foreign)->constrained($noun === 'categories' ? 'job_categories' : $noun)->cascadeOnDelete();
                $t->primary(['student_profile_id', $foreign], 'student_pref_'.substr($noun, 0, 8).'_pk');
            });
        }

        Schema::create('sources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('base_url', 2048);
            $t->string('source_type', 16);
            $t->string('language', 8)->nullable();
            $t->string('verification_status', 24)->default('unreviewed');
            $t->string('permission_status', 24)->default('unreviewed');
            $t->string('robots_review_status', 24)->default('unreviewed');
            $t->string('terms_review_status', 24)->default('unreviewed');
            $t->unsignedSmallInteger('priority')->default(100);
            $t->boolean('is_enabled')->default(false);
            $t->timestamps();
        });
        Schema::create('source_endpoints', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained()->cascadeOnDelete();
            $t->string('endpoint_type', 40);
            $t->string('url', 2048);
            $t->string('url_hash', 64);
            $t->boolean('is_enabled')->default(false);
            $t->timestamps();
            $t->unique(['source_id', 'url_hash']);
        });
        Schema::create('source_crawl_configs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('parser_adapter')->nullable();
            $t->unsignedInteger('interval_minutes')->default(1440);
            $t->unsignedSmallInteger('request_timeout_seconds')->default(30);
            $t->unsignedTinyInteger('max_concurrency')->default(1);
            $t->json('metadata')->nullable();
            $t->timestamps();
        });
        Schema::create('source_sync_states', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->unique()->constrained()->cascadeOnDelete();
            $t->timestamp('last_success_at')->nullable();
            $t->timestamp('last_failure_at')->nullable();
            $t->timestamp('next_sync_at')->nullable();
            $t->unsignedInteger('consecutive_failures')->default(0);
            $t->timestamps();
        });

        Schema::create('recruitments', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('slug')->unique();
            $t->string('advertisement_number')->nullable();
            $t->string('normalized_advertisement_number')->nullable();
            $t->string('title');
            $t->string('title_gu')->nullable();
            $t->foreignId('organization_id')->constrained()->restrictOnDelete();
            $t->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('job_category_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('employment_type_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('recruitment_year');
            $t->longText('description')->nullable();
            $t->date('official_publication_date')->nullable();
            $t->date('application_start_date')->nullable();
            $t->date('application_deadline')->nullable();
            $t->unsignedInteger('total_advertised_vacancies')->nullable();
            $t->string('lifecycle_status', 32)->default('upcoming');
            $t->string('publication_status', 24)->default('draft');
            $t->string('verification_status', 24)->default('unverified');
            $t->string('official_notification_url', 2048)->nullable();
            $t->string('official_application_url', 2048)->nullable();
            $t->string('official_website_url', 2048)->nullable();
            $t->timestamp('first_discovered_at')->nullable();
            $t->timestamp('last_discovered_at')->nullable();
            $t->timestamp('last_verified_at')->nullable();
            $t->timestamp('first_published_at')->nullable();
            $t->timestamp('last_material_update_at')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->text('cancellation_reason')->nullable();
            $t->timestamps();
            $t->index(['recruitment_year', 'organization_id']);
            $t->index(['recruitment_year', 'publication_status']);
            $t->index(['lifecycle_status', 'application_deadline']);
            $t->index(['publication_status', 'first_published_at']);
            $t->index(['organization_id', 'normalized_advertisement_number', 'recruitment_year'], 'recruitment_advert_lookup');
        });
        Schema::create('recruitment_identifiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('organization_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('recruitment_year');
            $t->string('identifier_type', 40);
            $t->string('raw_value');
            $t->string('normalized_value');
            $t->boolean('is_verified')->default(false);
            $t->timestamps();
            $t->unique(['organization_id', 'recruitment_year', 'identifier_type', 'normalized_value'], 'recruitment_identifier_scope_unique');
            $t->index(['identifier_type', 'normalized_value']);
        });
        Schema::create('recruitment_source_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('source_id')->constrained()->restrictOnDelete();
            $t->string('external_identifier')->nullable();
            $t->string('source_url', 2048);
            $t->string('source_url_hash', 64);
            $t->timestamp('first_seen_at')->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
            $t->unique(['source_id', 'source_url_hash']);
            $t->unique(['source_id', 'external_identifier']);
        });
        Schema::create('recruitment_slug_redirects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->string('old_slug')->unique();
            $t->timestamps();
        });
        Schema::create('recruitment_duplicate_candidates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('candidate_recruitment_id')->constrained('recruitments', 'id', 'duplicate_candidate_fk')->restrictOnDelete();
            $t->string('status', 24)->default('pending');
            $t->text('reason')->nullable();
            $t->timestamps();
            $t->unique(['recruitment_id', 'candidate_recruitment_id'], 'recruitment_duplicate_pair_unique');
        });

        Schema::create('recruitment_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_id')->constrained()->restrictOnDelete();
            $t->foreignId('job_category_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('employment_type_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('title');
            $t->string('post_code')->nullable();
            $t->unsignedInteger('advertised_vacancies')->nullable();
            $t->decimal('salary_min', 12, 2)->nullable();
            $t->decimal('salary_max', 12, 2)->nullable();
            $t->string('pay_level')->nullable();
            $t->unsignedSmallInteger('experience_months')->nullable();
            $t->unsignedTinyInteger('minimum_age')->nullable();
            $t->unsignedTinyInteger('maximum_age')->nullable();
            $t->date('age_cutoff_date')->nullable();
            $t->text('additional_requirements')->nullable();
            $t->timestamps();
            $t->index(['recruitment_id', 'post_code']);
        });
        Schema::create('recruitment_post_vacancies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_post_id')->constrained()->restrictOnDelete();
            $t->foreignId('reservation_category_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('vacancies')->nullable();
            $t->timestamps();
            $t->unique(['recruitment_post_id', 'reservation_category_id'], 'post_category_vacancy_unique');
        });
        Schema::create('recruitment_post_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recruitment_post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('state_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('district_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('location_text')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['recruitment_post_locations', 'recruitment_post_vacancies', 'recruitment_posts', 'recruitment_duplicate_candidates', 'recruitment_slug_redirects', 'recruitment_source_links', 'recruitment_identifiers', 'recruitments', 'source_sync_states', 'source_crawl_configs', 'source_endpoints', 'sources', 'student_preferred_districts', 'student_preferred_categories', 'student_preferred_departments', 'student_job_preferences', 'student_educations', 'student_profiles', 'examination_types', 'employment_types', 'reservation_categories', 'qualification_aliases', 'qualification_specializations', 'qualifications', 'job_categories', 'organizations', 'departments', 'districts', 'states', 'permission_role', 'role_user', 'permissions', 'roles'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['account_status', 'preferred_language', 'timezone', 'last_login_at', 'suspended_at', 'suspension_reason']);
        });
    }
};
