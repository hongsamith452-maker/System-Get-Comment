<?php
// database/migrations/2024_01_01_000004_create_orders_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('facebook_user_id')->nullable();
            $table->string('customer_name');
            $table->string('phone')->nullable();
            $table->string('product_code');
            $table->string('product_name');
            $table->decimal('unit_price', 10, 2);
            $table->integer('quantity')->default(1);
            $table->decimal('total_price', 10, 2);
            $table->text('raw_comment')->nullable();
            $table->string('facebook_comment_id')->nullable();
            $table->string('facebook_video_id')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'processing', 'shipped', 'cancelled'])->default('pending');
            $table->boolean('auto_replied')->default(false);
            $table->text('admin_note')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
            $table->index('facebook_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
