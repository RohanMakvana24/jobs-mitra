<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recruitments', fn (Blueprint $table) => $table->index('created_at', 'recruitments_report_date'));
        Schema::table('users', fn (Blueprint $table) => $table->index('created_at', 'users_report_date'));
        Schema::table('crawl_runs', fn (Blueprint $table) => $table->index(['status', 'completed_at'], 'crawl_runs_report_status_date'));
        Schema::table('crawl_tasks', fn (Blueprint $table) => $table->index(['status', 'completed_at'], 'crawl_tasks_report_status_date'));
    }

    public function down(): void
    {
        Schema::table('crawl_tasks', fn (Blueprint $table) => $table->dropIndex('crawl_tasks_report_status_date'));
        Schema::table('crawl_runs', fn (Blueprint $table) => $table->dropIndex('crawl_runs_report_status_date'));
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex('users_report_date'));
        Schema::table('recruitments', fn (Blueprint $table) => $table->dropIndex('recruitments_report_date'));
    }
};
