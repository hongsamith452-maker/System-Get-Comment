<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FacebookReplyService
{
    private string $token;
    private string $version;

    public function __construct()
    {
        $this->token   = config('facebook.page_access_token');
        $this->version = config('facebook.graph_version', 'v19.0');
    }

    /**
     * Send a private Messenger DM to the customer.
     * Requires pages_messaging permission.
     */
    public function sendDM(string $facebookUserId, string $message): bool
    {
        $response = Http::timeout(10)->post(
            "https://graph.facebook.com/{$this->version}/me/messages",
            [
                'recipient'      => ['id' => $facebookUserId],
                'message'        => ['text' => $message],
                'messaging_type' => 'RESPONSE',
                'access_token'   => $this->token,
            ]
        );

        if ($response->failed()) {
            Log::error('[Messenger] Failed to send DM', [
                'user_id' => $facebookUserId,
                'error'   => $response->json('error.message'),
                'code'    => $response->json('error.code'),
            ]);
            return false;
        }

        Log::info('[Messenger] DM sent successfully', [
            'user_id'    => $facebookUserId,
            'message_id' => $response->json('message_id'),
        ]);

        return true;
    }

    /**
     * Reply publicly on the comment (optional fallback).
     */
    public function replyToComment(string $commentId, string $message): bool
    {
        $response = Http::timeout(10)->post(
            "https://graph.facebook.com/{$this->version}/{$commentId}/comments",
            [
                'message'      => $message,
                'access_token' => $this->token,
            ]
        );

        if ($response->failed()) {
            Log::error('[Facebook] Failed to reply to comment', [
                'comment_id' => $commentId,
                'error'      => $response->json('error.message'),
            ]);
            return false;
        }

        Log::info('[Facebook] Comment replied', ['comment_id' => $commentId]);

        return true;
    }
}
