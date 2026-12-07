<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('openrouter_keys', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 80);
            $table->text('encrypted_key');
            $table->char('last_four', 4);
            $table->unsignedTinyInteger('priority')->default(1);
            $table->boolean('enabled')->default(true);
            $table->string('status', 16)->default('untested');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('openrouter_keys');
    }
};
