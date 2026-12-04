<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', fn (Blueprint $t) => $t->string('short_name', 80)->nullable());
        Schema::table('organizations', function (Blueprint $t) {
            $t->string('short_name', 80)->nullable();
            $t->string('acronym', 40)->nullable();
            $t->string('organization_type', 80)->nullable();
            $t->string('jurisdiction', 80)->nullable();
            $t->string('verification_status', 24)->default('unverified');
        });
        Schema::table('job_categories', function (Blueprint $t) {
            $t->text('description')->nullable();
            $t->string('icon', 60)->nullable();
        });
        Schema::table('qualifications', function (Blueprint $t) {
            $t->string('short_name', 80)->nullable();
            $t->string('stream', 80)->nullable();
            $t->text('description')->nullable();
        });
        Schema::table('qualification_specializations', function (Blueprint $t) {
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
        });
        Schema::table('qualification_aliases', function (Blueprint $t) {
            $t->string('language', 8)->nullable();
            $t->string('verification_status', 24)->default('unverified');
            $t->foreignId('source_id')->nullable()->constrained('sources')->nullOnDelete();
            $t->boolean('is_active')->default(true);
        });
        Schema::table('reservation_categories', function (Blueprint $t) {
            $t->foreignId('parent_id')->nullable()->constrained('reservation_categories')->nullOnDelete();
            $t->string('code', 32)->nullable();
            $t->string('jurisdiction', 80)->nullable();
            $t->string('classification', 24)->nullable();
            $t->text('description')->nullable();
        });
        Schema::table('districts', fn (Blueprint $t) => $t->string('code', 32)->nullable());
    }

    public function down(): void
    {
        Schema::table('districts', fn (Blueprint $t) => $t->dropColumn('code'));
        Schema::table('reservation_categories', function (Blueprint $t) {
            $t->dropConstrainedForeignId('parent_id');
            $t->dropColumn(['code', 'jurisdiction', 'classification', 'description']);
        });
        Schema::table('qualification_aliases', function (Blueprint $t) {
            $t->dropConstrainedForeignId('source_id');
            $t->dropColumn(['language', 'verification_status', 'is_active']);
        });
        Schema::table('qualification_specializations', fn (Blueprint $t) => $t->dropColumn(['is_active', 'sort_order']));
        Schema::table('qualifications', fn (Blueprint $t) => $t->dropColumn(['short_name', 'stream', 'description']));
        Schema::table('job_categories', fn (Blueprint $t) => $t->dropColumn(['description', 'icon']));
        Schema::table('organizations', fn (Blueprint $t) => $t->dropColumn(['short_name', 'acronym', 'organization_type', 'jurisdiction', 'verification_status']));
        Schema::table('departments', fn (Blueprint $t) => $t->dropColumn('short_name'));
    }
};
