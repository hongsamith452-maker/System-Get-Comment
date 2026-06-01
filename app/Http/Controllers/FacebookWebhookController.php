<?php

namespace App\Http\Controllers;

use App\Services\CommentProcessorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class FacebookWebhookController extends Controller
{
    /**
     * GET /api/facebook/webhook
     * Facebook calls this once to verify your endpoint.
     */
    public function verify(Request $request): Response
    {
        $mode      = $request->query('hub_mode');
        $token     = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === config('facebook.webhook_verify_token')) {
            Log::info('[Webhook] Verified by Facebook');
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        Log::warning('[Webhook] Verification failed', ['token_received' => $token]);
        abort(403, 'Verification failed — check FACEBOOK_VERIFY_TOKEN in .env');
    }

    /**
     * POST /api/facebook/webhook
     * Receives comment events — responds instantly then processes in background.
     */
    public function receive(Request $request): void
    {
        $body = $request->json()->all();

        Log::debug('[Webhook] Payload received', ['object' => $body['object'] ?? null]);

        // Collect valid new comments only
        $comments = [];

        if (($body['object'] ?? '') === 'page') {
            foreach ($body['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $field = $change['field'] ?? '';
                    $value = $change['value'] ?? [];

                    if (
                        in_array($field, ['feed', 'live_videos', 'comments']) &&
                        ($value['item'] ?? '') === 'comment' &&
                        ($value['verb'] ?? '') === 'add' &&
                        ! empty($value['message']) &&
                        ! empty($value['from']['id']) &&
                        $value['from']['id'] !== config('facebook.page_id')
                    ) {
                        $comments[] = $value;
                    }
                }
            }
        }

        // ── Respond 200 OK to Facebook immediately ────────────────────
        ob_start();
        echo 'OK';
        $size = ob_get_length();
        header('Content-Length: ' . $size);
        header('Connection: close');
        header('Content-Type: text/plain');
        ob_end_flush();
        flush();

        // ── PHP-FPM: close HTTP connection, keep process alive ────────
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        // ── Process comments after Facebook already got 200 ───────────
        $processor = app(CommentProcessorService::class);

        foreach ($comments as $comment) {
            try {
                $processor->handle($comment, 'webhook');
            } catch (\Throwable $e) {
                Log::error('[Webhook] Processing error', [
                    'error'   => $e->getMessage(),
                    'comment' => $comment,
                ]);
            }
        }
    }
}
