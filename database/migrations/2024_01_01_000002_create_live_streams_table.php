<?php
// database/migrations/2024_01_01_000002_create_live_streams_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('live_streams', function (Blueprint $table) {
            $table->id();
            $table->string('video_id')->unique();
            $table->string('url');
            $table->string('title')->nullable();
            $table->enum('status', ['active', 'stopped', 'error'])->default('active');
            $table->string('after_cursor')->nullable();
            $table->unsignedInteger('comments_fetched')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('stopped_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_streams');
    }
};
