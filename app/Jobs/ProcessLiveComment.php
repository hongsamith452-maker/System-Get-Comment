<?php

namespace App\Jobs;

use App\Models\LiveComment;
use App\Models\LiveStream;
use App\Models\Order;
use App\Services\FacebookReplyService;
use App\Services\OrderParserService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessLiveComment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 30;

    public function __construct(
        private readonly array  $payload,
        private readonly string $source = 'webhook'
    ) {}

    public function handle(
        OrderParserService   $parser,
        FacebookReplyService $fb
    ): void {
        $commentId = $this->payload['id']            ?? null;
        $message   = $this->payload['message']       ?? '';
        $userId    = $this->payload['from']['id']    ?? null;
        $userName  = $this->payload['from']['name']  ?? 'Customer';
        $videoId   = $this->payload['video_id']      ?? null;

        if (empty($message) || empty($userId)) {
            Log::debug('[ProcessComment] Skipped — empty message or user', $this->payload);
            return;
        }

        // ── 1. Find the active stream ─────────────────────────────────
        $stream = $videoId
            ? LiveStream::where('video_id', $videoId)->latest()->first()
            : LiveStream::where('status', 'active')->latest()->first();

        // ── 2. Deduplicate ────────────────────────────────────────────
        if ($commentId && LiveComment::where('facebook_comment_id', $commentId)->exists()) {
            Log::debug('[ProcessComment] Duplicate, skipping', ['comment_id' => $commentId]);
            return;
        }

        // ── 3. Save comment ───────────────────────────────────────────
        LiveComment::create([
            'stream_id'           => $stream?->id,
            'facebook_comment_id' => $commentId,
            'facebook_user_id'    => $userId,
            'from_name'           => $userName,
            'message'             => $message,
            'video_id'            => $videoId,
            'source'              => $this->source,
        ]);

        Log::info('[ProcessComment] Saved', [
            'from'    => $userName,
            'message' => substr($message, 0, 80),
        ]);

        // ── 4. Parse order ────────────────────────────────────────────
        $parsed = $parser->parse($message);

        if (! $parsed) {
            Log::debug('[ProcessComment] No product code found', ['message' => $message]);
            return;
        }

        ['product' => $product, 'qty' => $qty] = $parsed;

        // ── 5. Out of stock ───────────────────────────────────────────
        if (! $product->hasStock($qty)) {
            $reply = $this->buildOutOfStockReply($userName, $product->name, $qty, $product->stock);
            if ($commentId && $this->source !== 'test') {
                $fb->replyToComment($commentId, $reply);
            } else {
                Log::info('[ProcessComment] [TEST] Out-of-stock reply', ['reply' => $reply]);
            }
            return;
        }

        // ── 6. Create order atomically ────────────────────────────────
        $order = DB::transaction(function () use ($product, $qty, $userId, $userName, $message, $commentId, $videoId) {
            $product->decrement('stock', $qty);

            return Order::create([
                'facebook_user_id'    => $userId,
                'customer_name'       => $userName,
                'product_code'        => $product->code,
                'product_name'        => $product->name,
                'unit_price'          => $product->price,
                'quantity'            => $qty,
                'total_price'         => $product->price * $qty,
                'raw_comment'         => $message,
                'facebook_comment_id' => $commentId,
                'facebook_video_id'   => $videoId,
                'status'              => 'pending',
                'auto_replied'        => false,
            ]);
        });

        Log::info('[ProcessComment] Order created', [
            'order'   => $order->order_number,
            'product' => $product->code,
            'qty'     => $qty,
            'total'   => $order->total_price,
        ]);

        // ── 7. Reply on Facebook ──────────────────────────────────────
        $reply   = $this->buildOrderReply($userName, $order, $product->name);
        $replied = false;

        if ($commentId && $this->source !== 'test') {
            $replied = $fb->replyToComment($commentId, $reply);
        } else {
            Log::info('[ProcessComment] [TEST] Reply (not sent)', ['reply' => $reply]);
            $replied = true;
        }

        if ($replied) {
            $order->update(['auto_replied' => true]);
        }
    }

    // ── Reply templates ───────────────────────────────────────────────

    private function buildOrderReply(string $name, Order $order, string $productName): string
    {
        return implode("\n", [
            "✅ ขอบคุณคุณ {$name}!",
            "📦 รับออเดอร์: {$productName} x{$order->quantity}",
            "💰 ยอดรวม: ฿" . number_format((float) $order->total_price, 2),
            "🔖 เลขออเดอร์: {$order->order_number}",
            "",
            "กรุณา DM มาแจ้งที่อยู่จัดส่งและเบอร์โทรค่ะ 🙏",
        ]);
    }

    private function buildOutOfStockReply(string $name, string $productName, int $wanted, int $remaining): string
    {
        if ($remaining === 0) {
            return "😔 ขออภัยคุณ {$name} สินค้า {$productName} หมดแล้วค่ะ";
        }

        return implode("\n", [
            "😔 ขออภัยคุณ {$name}",
            "สินค้า {$productName} มีเหลือเพียง {$remaining} ชิ้นค่ะ",
            "ต้องการ {$remaining} ชิ้นแทนได้เลยค่ะ 😊",
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('[ProcessComment] Job failed', [
            'error'   => $e->getMessage(),
            'payload' => $this->payload,
        ]);
    }
}
