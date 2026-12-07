<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_revisions', function (Blueprint $table) {
            $table->json('editorial_data')->nullable();
        });
        Schema::table('blogs', function (Blueprint $table) {
            $table->unsignedBigInteger('published_revision_id')->nullable();
            $table->unsignedBigInteger('scheduled_revision_id')->nullable();
            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropIndex(['scheduled_at']);
            $table->dropColumn(['published_revision_id', 'scheduled_revision_id']);
        });
        Schema::table('blog_revisions', fn (Blueprint $table) => $table->dropColumn('editorial_data'));
    }
};
