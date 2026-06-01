<?php
// database/migrations/2024_01_01_000003_create_live_comments_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('live_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stream_id')->nullable()->constrained('live_streams')->nullOnDelete();
            $table->string('facebook_comment_id')->unique()->nullable();
            $table->string('facebook_user_id')->nullable();
            $table->string('from_name')->nullable();
            $table->text('message');
            $table->string('video_id')->nullable();
            $table->enum('source', ['webhook', 'polling', 'test'])->default('webhook');
            $table->timestamps();

            $table->index('video_id');
            $table->index('created_at');
            $table->index('facebook_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_comments');
    }
};
