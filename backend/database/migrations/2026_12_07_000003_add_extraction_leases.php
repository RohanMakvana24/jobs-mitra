<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('extraction_jobs', function (Blueprint $table) {
            $table->foreignId('source_snapshot_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('source_config_version')->nullable();
            $table->char('lease_hash', 64)->nullable();
            $table->timestamp('lease_expires_at')->nullable();
            $table->string('error_code', 64)->nullable();
            $table->index(['status', 'lease_expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('extraction_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_snapshot_id');
            $table->dropIndex(['status', 'lease_expires_at']);
            $table->dropColumn(['source_config_version', 'lease_hash', 'lease_expires_at', 'error_code']);
        });
    }
};
