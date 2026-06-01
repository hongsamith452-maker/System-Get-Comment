<?php

namespace App\Jobs;

use App\Models\LiveStream;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PollLiveComments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 1;
    public int $timeout = 60;

    public function __construct(
        private readonly string $videoId,
        private readonly int    $streamId
    ) {}

    public function handle(): void
    {
        $stream = LiveStream::find($this->streamId);

        if (! $stream || ! $stream->isActive()) {
            Log::info('[Poll] Stream inactive, stopping poll', ['stream_id' => $this->streamId]);
            return;
        }

        $token   = config('facebook.page_access_token');
        $version = config('facebook.graph_version', 'v19.0');

        $params = [
            'fields'       => 'id,message,from,created_time',
            'limit'        => 100,
            'access_token' => $token,
        ];

        if ($stream->after_cursor) {
            $params['after'] = $stream->after_cursor;
        }

        $response = Http::timeout(15)->get(
            "https://graph.facebook.com/{$version}/{$this->videoId}/comments",
            $params
        );

        if ($response->failed()) {
            $error = $response->json('error.message') ?? 'Unknown error';
            Log::error('[Poll] Graph API error', ['error' => $error, 'video_id' => $this->videoId]);

            $stream->update(['error_message' => $error]);

            // Retry in 10 seconds
            self::dispatch($this->videoId, $this->streamId)
                ->onQueue('live-polling')
                ->delay(now()->addSeconds(10));
            return;
        }

        $data     = $response->json('data', []);
        $newCursor = $response->json('paging.cursors.after');

        if (! empty($data)) {
            Log::info('[Poll] Fetched comments', ['count' => count($data), 'video_id' => $this->videoId]);

            foreach ($data as $comment) {
                ProcessLiveComment::dispatch(
                    array_merge($comment, ['video_id' => $this->videoId]),
                    'polling'
                )->onQueue('comments');
            }

            $stream->update([
                'after_cursor'     => $newCursor ?? $stream->after_cursor,
                'comments_fetched' => $stream->comments_fetched + count($data),
                'error_message'    => null,
            ]);
        }

        // Re-queue self every 5 seconds while stream is active
        self::dispatch($this->videoId, $this->streamId)
            ->onQueue('live-polling')
            ->delay(now()->addSeconds(5));
    }
}
