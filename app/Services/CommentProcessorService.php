<?php

namespace App\Services;

use App\Models\LiveComment;
use App\Models\LiveStream;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommentProcessorService
{
    public function __construct(
        private OrderParserService   $parser,
        private FacebookReplyService $fb,
    ) {}

    public function handle(array $payload, string $source = 'webhook'): void
    {
        $commentId = $payload['id']           ?? null;
        $message   = $payload['message']      ?? '';
        $userId    = $payload['from']['id']   ?? null;
        $userName  = $payload['from']['name'] ?? 'Customer';
        $videoId   = $payload['video_id']     ?? null;

        if (empty($message) || empty($userId)) {
            Log::debug('[Processor] Skipped — missing message or user');
            return;
        }

        // ── 1. Deduplicate ────────────────────────────────────────────
        if ($commentId && LiveComment::where('facebook_comment_id', $commentId)->exists()) {
            Log::debug('[Processor] Duplicate comment, skipping', ['comment_id' => $commentId]);
            return;
        }

        // ── 2. Find active stream ─────────────────────────────────────
        $stream = $videoId
            ? LiveStream::where('video_id', $videoId)->latest()->first()
            : LiveStream::where('status', 'active')->latest()->first();

        // ── 3. Save comment to DB ─────────────────────────────────────
        LiveComment::create([
            'stream_id'           => $stream?->id,
            'facebook_comment_id' => $commentId,
            'facebook_user_id'    => $userId,
            'from_name'           => $userName,
            'message'             => $message,
            'video_id'            => $videoId,
            'source'              => $source,
        ]);

        Log::info('[Processor] Comment saved', [
            'from'    => $userName,
            'message' => substr($message, 0, 80),
        ]);

        // ── 4. Parse order from comment ───────────────────────────────
        $parsed = $this->parser->parse($message);

        if (! $parsed) {
            Log::debug('[Processor] No product code found — comment saved only');
            return;
        }

        ['product' => $product, 'qty' => $qty] = $parsed;

        // ── 5. Out of stock → DM customer ─────────────────────────────
        if (! $product->hasStock($qty)) {
            $dm = $this->outOfStockDM($userName, $product->name, $qty, $product->stock);

            if ($source !== 'test') {
                $this->fb->sendDM($userId, $dm);
            } else {
                Log::info('[TEST] Out-of-stock DM (not sent)', ['dm' => $dm]);
            }
            return;
        }

        // ── 6. Create order atomically ────────────────────────────────
        $order = DB::transaction(function () use (
            $product, $qty, $userId, $userName,
            $message, $commentId, $videoId
        ) {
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

        Log::info('[Processor] Order created', [
            'order'   => $order->order_number,
            'product' => $product->code,
            'qty'     => $qty,
            'total'   => $order->total_price,
        ]);

        // ── 7. Send Messenger DM ──────────────────────────────────────
        $dm      = $this->orderConfirmedDM($userName, $order, $product->name);
        $replied = false;

        if ($source !== 'test') {
            $replied = $this->fb->sendDM($userId, $dm);
        } else {
            Log::info('[TEST] Order DM (not sent)', ['dm' => $dm]);
            $replied = true;
        }

        if ($replied) {
            $order->update(['auto_replied' => true]);
        }
    }

    // ── DM Templates ──────────────────────────────────────────────────

    private function orderConfirmedDM(string $name, Order $order, string $productName): string
    {
        return implode("\n", [
            "✅ สวัสดีคุณ {$name}!",
            "",
            "รับออเดอร์ของคุณแล้วค่ะ 🎉",
            "📦 สินค้า: {$productName}",
            "🔢 จำนวน: {$order->quantity} ชิ้น",
            "💰 ยอดรวม: ฿" . number_format((float) $order->total_price, 2),
            "🔖 เลขออเดอร์: {$order->order_number}",
            "",
            "กรุณาแจ้งที่อยู่จัดส่งและเบอร์โทรกลับมาในแชทนี้เลยค่ะ 🙏",
        ]);
    }

    private function outOfStockDM(string $name, string $productName, int $wanted, int $remaining): string
    {
        if ($remaining === 0) {
            return implode("\n", [
                "😔 สวัสดีคุณ {$name}",
                "ขออภัยนะคะ สินค้า {$productName} หมดแล้วค่ะ",
                "ติดตามสินค้าใหม่ได้ในไลฟ์ครั้งหน้านะคะ 😊",
            ]);
        }

        return implode("\n", [
            "😔 สวัสดีคุณ {$name}",
            "ขออภัยนะคะ สินค้า {$productName} มีเหลือเพียง {$remaining} ชิ้นค่ะ",
            "สั่ง {$remaining} ชิ้นได้เลยค่ะ 😊",
        ]);
    }
}
