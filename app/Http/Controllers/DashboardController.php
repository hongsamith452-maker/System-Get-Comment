<?php

namespace App\Http\Controllers;

use App\Models\LiveComment;
use App\Models\LiveStream;
use App\Models\Order;
use App\Models\Product;
use App\Services\CommentProcessorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // ── GET / ─────────────────────────────────────────────────────────
    public function index(): View
    {
        $stats = [
            'total_orders'   => Order::today()->count(),
            'total_revenue'  => (float) Order::today()->sum('total_price'),
            'pending_orders' => Order::today()->pending()->count(),
        ];

        $recentOrders   = Order::latest()->limit(30)->get();
        $products       = Product::active()->orderBy('code')->get();
        $activeStream   = LiveStream::where('status', 'active')->latest()->first();
        $recentComments = LiveComment::latest()->limit(50)->get();

        return view('dashboard', compact(
            'stats', 'recentOrders', 'products', 'activeStream', 'recentComments'
        ));
    }

    // ── GET /api/comments ─────────────────────────────────────────────
    public function apiComments(Request $request): JsonResponse
    {
        $query = LiveComment::query();

        if ($request->filled('after_id')) {
            $query->where('id', '>', (int) $request->input('after_id'));
        }
        if ($request->filled('stream_id')) {
            $query->where('stream_id', (int) $request->input('stream_id'));
        }
        if ($request->filled('video_id')) {
            $query->where('video_id', $request->input('video_id'));
        }

        $comments = $query->latest()->limit(50)->get();

        return response()->json([
            'success'  => true,
            'comments' => $comments,
            'last_id'  => $comments->max('id') ?? 0,
            'count'    => $comments->count(),
        ]);
    }

    // ── GET /api/stats ────────────────────────────────────────────────
    public function apiStats(): JsonResponse
    {
        return response()->json([
            'total_orders'   => Order::today()->count(),
            'total_revenue'  => (float) Order::today()->sum('total_price'),
            'pending_orders' => Order::today()->pending()->count(),
        ]);
    }

    // ── GET /api/orders ───────────────────────────────────────────────
    public function apiOrders(): JsonResponse
    {
        return response()->json(Order::latest()->limit(50)->get());
    }

    // ── POST /api/stream/connect ──────────────────────────────────────
    public function connectStream(Request $request): JsonResponse
    {
        $request->validate([
            'url'               => 'required|url',
            'skip_verification' => 'boolean',
        ]);

        $url              = $request->input('url');
        $videoId          = $this->extractVideoId($url);
        $skipVerification = $request->boolean('skip_verification');

        if (! $videoId) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot extract Video ID from URL. Make sure it is a Facebook Live URL.',
            ], 422);
        }

        $video = null;
        if (! $skipVerification) {
            $token    = config('facebook.page_access_token');
            $response = Http::timeout(10)->get(
                'https://graph.facebook.com/' . config('facebook.graph_version') . "/{$videoId}",
                ['fields' => 'id,title,live_status,status', 'access_token' => $token]
            );

            if ($response->failed()) {
                $error = $response->json('error.message') ?? 'Unknown Facebook API error';
                Log::warning('[Stream] Verification failed', ['error' => $error]);

                return response()->json([
                    'success'  => false,
                    'message'  => "Facebook API Error: {$error}",
                    'can_skip' => true,
                ], 422);
            }

            $video = $response->json();
        }

        // Stop existing active streams
        LiveStream::where('status', 'active')
            ->update(['status' => 'stopped', 'stopped_at' => now()]);

        $stream = LiveStream::updateOrCreate(
            ['video_id' => $videoId],
            [
                'url'           => $url,
                'title'         => $video['title'] ?? ('Live Video ' . $videoId),
                'status'        => 'active',
                'started_at'    => now(),
                'error_message' => null,
            ]
        );

        Log::info('[Stream] Connected', ['video_id' => $videoId, 'title' => $stream->title]);

        return response()->json([
            'success'   => true,
            'stream_id' => $stream->id,
            'video_id'  => $videoId,
            'title'     => $stream->title,
            'message'   => 'Stream connected! Waiting for webhook comments.',
        ]);
    }

    // ── POST /api/stream/disconnect ───────────────────────────────────
    public function disconnectStream(Request $request): JsonResponse
    {
        $streamId = $request->input('stream_id');

        LiveStream::where('id', $streamId)
            ->orWhere('status', 'active')
            ->update(['status' => 'stopped', 'stopped_at' => now()]);

        Log::info('[Stream] Disconnected', ['stream_id' => $streamId]);

        return response()->json(['success' => true]);
    }

    // ── PATCH /api/orders/{order}/status ─────────────────────────────
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,processing,shipped,cancelled',
        ]);

        $order->update(['status' => $request->status]);

        return response()->json(['success' => true, 'order' => $order->fresh()]);
    }

    // ── POST /api/test-comment ────────────────────────────────────────
    public function testComment(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:500',
            'name'    => 'nullable|string|max:100',
        ]);

        $payload = [
            'id'       => 'test_' . time(),
            'message'  => $request->message,
            'video_id' => 'test_video_001',
            'item'     => 'comment',
            'verb'     => 'add',
            'from'     => [
                'id'   => '0000000000',
                'name' => $request->input('name', 'Test Customer'),
            ],
        ];

        app(CommentProcessorService::class)->handle($payload, 'test');

        return response()->json(['success' => true, 'message' => 'Test comment processed']);
    }

    // ── GET /products ─────────────────────────────────────────────────
    public function products(): View
    {
        $products = Product::orderBy('code')->get();
        return view('products', compact('products'));
    }

    // ── POST /products ────────────────────────────────────────────────
    public function storeProduct(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'code'  => 'required|string|unique:products,code',
            'name'  => 'required|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ]);

        Product::create([
            'code'        => strtoupper($request->code),
            'name'        => $request->name,
            'description' => $request->description,
            'price'       => $request->price,
            'stock'       => $request->stock,
            'is_active'   => true,
        ]);

        return back()->with('success', 'Product added successfully');
    }

    // ── PUT /products/{id} ────────────────────────────────────────────
    public function updateProduct(Request $request, $id): \Illuminate\Http\RedirectResponse
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'code'  => 'required|string|unique:products,code,' . $id,
            'name'  => 'required|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ]);

        $product->update([
            'code'        => strtoupper($request->code),
            'name'        => $request->name,
            'description' => $request->description,
            'price'       => $request->price,
            'stock'       => $request->stock,
            'is_active'   => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Product updated successfully');
    }

    // ── DELETE /products/{id} ─────────────────────────────────────────
    public function deleteProduct($id): \Illuminate\Http\RedirectResponse
    {
        Product::findOrFail($id)->delete();
        return back()->with('success', 'Product deleted successfully');
    }

    // ── POST /products/generate ───────────────────────────────────────
    public function generateProducts(): \Illuminate\Http\RedirectResponse
    {
        $samples = [
            ['code' => 'P01', 'name' => 'T-Shirt', 'price' => 19.99, 'stock' => 100],
            ['code' => 'P02', 'name' => 'Hat',     'price' => 14.99, 'stock' => 50],
            ['code' => 'P03', 'name' => 'Shoes',   'price' => 49.99, 'stock' => 30],
            ['code' => 'P04', 'name' => 'Bag',     'price' => 29.99, 'stock' => 75],
            ['code' => 'P05', 'name' => 'Watch',   'price' => 99.99, 'stock' => 20],
        ];

        foreach ($samples as $p) {
            Product::firstOrCreate(['code' => $p['code']], array_merge($p, ['is_active' => true]));
        }

        return back()->with('success', 'Sample products generated');
    }

    // ── POST /products/bulk-import ────────────────────────────────────
    public function bulkImport(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate(['csv' => 'required|file|mimes:csv,txt']);

        $handle = fopen($request->file('csv')->getPathname(), 'r');
        fgetcsv($handle); // skip header row

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= 4) {
                Product::updateOrCreate(
                    ['code' => strtoupper($row[0])],
                    ['name' => $row[1], 'price' => (float) $row[2], 'stock' => (int) $row[3], 'is_active' => true]
                );
            }
        }
        fclose($handle);

        return back()->with('success', 'Products imported successfully');
    }

    // ── GET /orders/export ────────────────────────────────────────────
    public function exportOrders(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $orders  = Order::latest()->get();
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="orders_' . now()->format('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($orders) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Order Number', 'Customer', 'Product', 'Qty', 'Total', 'Phone', 'Status', 'Date']);
            foreach ($orders as $order) {
                fputcsv($file, [
                    $order->order_number,
                    $order->customer_name,
                    $order->product_code . ' - ' . $order->product_name,
                    $order->quantity,
                    $order->total_price,
                    $order->phone ?? '-',
                    $order->status,
                    $order->created_at,
                ]);
            }
            fclose($file);
        }, 200, $headers);
    }

    // ── GET /captured-orders ──────────────────────────────────────────
    public function capturedOrders(): View
    {
        $orders = Order::latest()->paginate(50);
        return view('captured-orders', compact('orders'));
    }

    // ── Helper: extract video ID from Facebook URL ────────────────────
    private function extractVideoId(string $url): ?string
    {
        $patterns = [
            '/facebook\.com\/[^\/]+\/videos\/(\d+)/',
            '/facebook\.com\/watch\/?\?.*v=(\d+)/',
            '/facebook\.com\/video\.php\?.*v=(\d+)/',
            '/facebook\.com\/reel\/(\d+)/',
            '/story_fbid=(\d+)/',
            '/\/(\d{10,})(?:\/|\?|$)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $m)) {
                return $m[1];
            }
        }

        return null;
    }
}
