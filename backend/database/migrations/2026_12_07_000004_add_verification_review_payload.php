<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verification_decisions', function (Blueprint $table) {
            $table->json('review_payload')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('verification_decisions', function (Blueprint $table) {
            $table->dropColumn('review_payload');
        });
    }
};
