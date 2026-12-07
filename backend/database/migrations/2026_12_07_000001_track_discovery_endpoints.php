<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discovered_item_endpoints', function (Blueprint $table) {
            $table->foreignId('discovered_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_endpoint_id')->constrained()->cascadeOnDelete();
            $table->primary(['discovered_item_id', 'source_endpoint_id']);
        });

        DB::table('discovered_item_endpoints')->insertOrIgnoreUsing(
            ['discovered_item_id', 'source_endpoint_id'],
            DB::table('discovered_items as items')
                ->join('crawl_tasks as tasks', 'tasks.crawl_run_id', '=', 'items.crawl_run_id')
                ->join('source_endpoints as endpoints', 'endpoints.id', '=', 'tasks.source_endpoint_id')
                ->whereColumn('items.source_id', 'endpoints.source_id')
                ->where('tasks.status', 'success')
                ->select('items.id', 'endpoints.id')->distinct(),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('discovered_item_endpoints');
    }
};
