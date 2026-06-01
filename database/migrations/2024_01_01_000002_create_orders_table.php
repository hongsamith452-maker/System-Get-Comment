<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique();
            $table->string('facebook_user_id')->nullable()->index();
            $table->string('customer_name');
            $table->string('phone', 20)->nullable();
            $table->string('product_code', 10)->index();
            $table->string('product_name');
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('total_price', 10, 2);
            $table->text('raw_comment');
            $table->string('facebook_comment_id')->nullable()->index();
            $table->string('facebook_video_id')->nullable();
            $table->enum('status', ['pending','confirmed','processing','shipped','cancelled'])
                  ->default('pending')->index();
            $table->boolean('auto_replied')->default(false);
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
