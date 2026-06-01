<?php

use App\Jobs\ProcessLiveComment;
use App\Models\Order;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

// ── php artisan facebook:subscribe ────────────────────────────────────
Artisan::command('facebook:subscribe', function () {
    $pageId = config('facebook.page_id');
    $token  = config('facebook.page_access_token');

    if (! $pageId || str_contains($pageId, 'your_')) {
        $this->error('Set FACEBOOK_PAGE_ID in .env first!');
        return;
    }

    $this->info("Subscribing page {$pageId} to webhook events...");

    $res = Http::post("https://graph.facebook.com/v19.0/{$pageId}/subscribed_apps", [
        'subscribed_fields' => 'live_videos,feed,comments',
        'access_token'      => $token,
    ]);

    $res->json('success')
        ? $this->info('✅ Subscribed to: live_videos, feed, comments')
        : $this->error('❌ Failed: ' . json_encode($res->json()));
})->purpose('Subscribe Facebook Page to live video webhook events');

// ── php artisan facebook:test "message" ───────────────────────────────
Artisan::command('facebook:test {message="#ORDER P01"}', function (string $message) {
    $this->info("Simulating: \"{$message}\"");

    ProcessLiveComment::dispatch([
        'message'  => $message,
        'from'     => ['id' => '999', 'name' => 'Test Customer'],
        'id'       => 'test_' . time(),
        'video_id' => 'test_video',
    ], 'test')->onQueue('comments');

    $this->info('✅ Queued! Make sure php artisan queue:work is running.');
    $this->info('   Check: http://localhost:8000');
})->purpose('Simulate a Facebook live stream comment for testing');

// ── php artisan facebook:stats ────────────────────────────────────────
Artisan::command('facebook:stats', function () {
    $this->table(['Metric', 'Value'], [
        ['Orders Today',   Order::today()->count()],
        ['Revenue Today',  '$' . number_format(Order::today()->sum('total_price'), 2)],
        ['Pending',        Order::today()->pending()->count()],
        ['Total All Time', Order::count()],
    ]);
})->purpose('Show live order statistics');
