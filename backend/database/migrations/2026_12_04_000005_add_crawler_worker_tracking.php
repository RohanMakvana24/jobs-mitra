<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('source_endpoints', function (Blueprint $table) {
            $table->timestamp('next_crawl_at')->nullable()->index();
        });
        Schema::table('crawl_tasks', function (Blueprint $table) {
            $table->unsignedInteger('configuration_version')->nullable();
            $table->char('lease_hash', 64)->nullable();
            $table->timestamp('lease_expires_at')->nullable();
            $table->index(['source_endpoint_id', 'status', 'lease_expires_at'], 'crawl_tasks_endpoint_lease');
        });
        Schema::table('discovered_items', function (Blueprint $table) {
            $table->string('discovery_title')->nullable();
            $table->string('discovery_kind', 32)->nullable();
        });
        Schema::table('source_snapshots', function (Blueprint $table) {
            $table->json('discovery_metadata')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('source_snapshots', fn (Blueprint $table) => $table->dropColumn('discovery_metadata'));
        Schema::table('discovered_items', fn (Blueprint $table) => $table->dropColumn(['discovery_title', 'discovery_kind']));
        Schema::table('crawl_tasks', function (Blueprint $table) {
            $table->dropIndex('crawl_tasks_endpoint_lease');
            $table->dropColumn(['configuration_version', 'lease_hash', 'lease_expires_at']);
        });
        Schema::table('source_endpoints', function (Blueprint $table) {
            $table->dropIndex(['next_crawl_at']);
            $table->dropColumn('next_crawl_at');
        });
    }
};
