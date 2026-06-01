<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>FB Live Shop — Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=MuseoModerno:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <style>
        .bk-color{
            background-color: #313131;
        }
        .bk-color1{
            background-color: #385986;
        }
        .bk-color2{
            background-color: #38866c;
        }
        .bk-color2{
            background-color: #5c3886;
        }
        .bk-color-live{
            background-color: #5e5c5c;
        }
        body{
            font-family: "MuseoModerno", sans-serif;
            background-color: #0000;
        }
        .comment-new  { animation: slideDown 0.35s ease; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to   { opacity: 1; transform: none; }
        }
        .badge { padding: 2px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; }
        .badge-pending    { background:#fef9c3; color:#854d0e; }
        .badge-confirmed  { background:#dcfce7; color:#166534; }
        .badge-processing { background:#dbeafe; color:#1e40af; }
        .badge-shipped    { background:#f3e8ff; color:#6b21a8; }
        .badge-cancelled  { background:#fee2e2; color:#991b1b; }
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 4px; }
    </style>
</head>
<body class="min-h-screen bk-color">

{{-- TOP NAV --}}
<nav class="bg-blue-700 text-white px-6 py-3 flex items-center justify-between shadow-md">
    <div class="flex items-center gap-3">
        <span class="text-xl">📺</span>
        <span class="font-bold text-lg tracking-tight">FB Live Shop</span>
    </div>
    <div class="flex gap-5 text-sm font-medium">
        <a href="/"                class="hover:text-blue-200 transition">Dashboard</a>
        <a href="/products"        class="hover:text-blue-200 transition">Products</a>
        <a href="/captured-orders" class="hover:text-blue-200 transition">All Orders</a>
        <a href="/orders/export"   class="hover:text-blue-200 transition">Export CSV</a>
    </div>
</nav>

<div class="max-w-screen-xl mx-auto p-5 space-y-5">

    {{-- FLASH MESSAGE --}}
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm">
        ✅ {{ session('success') }}
    </div>
    @endif

    {{-- STATS --}}
    <div class="grid grid-cols-3 gap-4">
        <div class="rounded-2xl shadow-sm p-5 border border-slate-100 bk-color1">
            <p class="text-white text-xs font-medium uppercase tracking-wide mb-1 ">Today's Orders</p>
            <p class="text-4xl font-bold text-white" id="stat-orders">{{ $stats['total_orders'] }}</p>
        </div>
        <div class="rounded-2xl shadow-sm p-5 border border-slate-100 bk-color2">
            <p class="text-white text-xs font-medium uppercase tracking-wide mb-1">Today's Revenue</p>
            <p class="text-4xl font-bold text-emerald-600" id="stat-revenue">${{ number_format($stats['total_revenue'], 2) }}</p>
        </div>
        <div class="rounded-2xl shadow-sm p-5 border border-slate-100 bk-color3">
            <p class="text-white text-xs font-medium uppercase tracking-wide mb-1">Pending</p>
            <p class="text-4xl font-bold text-amber-500" id="stat-pending">{{ $stats['pending_orders'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-5">

        {{-- COL 1: Stream + Products --}}
        <div class="space-y-4">

            {{-- Stream Connect Panel --}}
            <div class="bk-color-live rounded-2xl shadow-sm border border-slate-100 p-5">
                <h2 class="font-semibold text-slate-700 mb-4 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full {{ $activeStream ? 'bg-green-500 animate-pulse' : 'text-white' }}"></span>
                    Live Stream
                </h2>

                @if($activeStream)
                {{-- Active stream info --}}
                <div class="bg-green-50 border border-green-200 rounded-xl p-3 mb-4">
                    <p class="text-green-700 font-semibold text-sm">● Connected</p>
                    <p class="text-slate-600 text-sm truncate mt-0.5">{{ $activeStream->title }}</p>
                    <p class="text-slate-400 text-xs mt-1">Video ID: {{ $activeStream->video_id }}</p>
                    <p class="text-slate-400 text-xs">Started: {{ $activeStream->started_at?->diffForHumans() }}</p>
                </div>
                <button onclick="disconnectStream({{ $activeStream->id }})"
                    class="w-full bg-red-500 hover:bg-red-600 text-white text-sm font-medium py-2.5 rounded-xl transition">
                    ⏹ Disconnect Stream
                </button>
                @else
                <input id="stream-url" type="url"
                    placeholder="Paste Facebook Live URL..."
                    class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-blue-400">
                <label class="flex items-center gap-2 text-xs text-slate-500 mb-3 cursor-pointer">
                    <input type="checkbox" id="skip-verification" class="rounded">
                    Skip Facebook verification
                </label>
                <button onclick="connectStream()"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-xl transition">
                    ▶ Connect Stream
                </button>
                <p id="stream-msg" class="text-xs mt-2 text-slate-500 min-h-4"></p>
                @endif
            </div>

            {{-- Test Comment --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
                <h2 class="font-semibold text-slate-700 mb-3">🧪 Test Comment</h2>
                <input id="test-name" type="text" placeholder="Customer name" value="Test Customer"
                    class="w-full border border-slate-200 rounded-xl px-4 py-2 text-sm mb-2 focus:outline-none focus:ring-2 focus:ring-blue-400">
                <input id="test-msg" type="text" placeholder='Try: "P01 x2" or "Code P03"'
                    class="w-full border border-slate-200 rounded-xl px-4 py-2 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-blue-400">
                <button onclick="sendTestComment()"
                    class="w-full bg-slate-700 hover:bg-slate-800 text-white text-sm font-medium py-2.5 rounded-xl transition">
                    Send Test
                </button>
                <p id="test-msg-result" class="text-xs mt-2 text-slate-400 min-h-4"></p>
            </div>

            {{-- Products --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-semibold text-slate-700">📦 Products</h2>
                    <a href="/products" class="text-xs text-blue-600 hover:underline">Manage →</a>
                </div>
                <div class="space-y-1 max-h-56 overflow-y-auto pr-1">
                    @forelse($products as $p)
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-50 last:border-0">
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-bold text-blue-700 text-sm bg-blue-50 px-2 py-0.5 rounded">{{ $p->code }}</span>
                            <span class="text-slate-600 text-sm">{{ $p->name }}</span>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-emerald-600 font-semibold text-sm">฿{{ number_format($p->price, 0) }}</span>
                            <span class="text-slate-400 text-xs ml-1">×{{ $p->stock }}</span>
                        </div>
                    </div>
                    @empty
                    <p class="text-slate-400 text-sm text-center py-4">No products yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- COL 2: Live Comment Feed --}}
        <div class="col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col h-full">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-slate-700">💬 Live Comments</h2>
                    <div class="flex items-center gap-3 text-xs text-slate-400">
                        <span id="comment-count" class="bg-slate-100 text-slate-600 font-medium px-2.5 py-0.5 rounded-full">
                            {{ $recentComments->count() }}
                        </span>
                        <label class="flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" id="auto-scroll" checked class="rounded"> auto-scroll
                        </label>
                    </div>
                </div>

                <div id="comment-feed" class="flex-1 overflow-y-auto space-y-2 max-h-[620px] pr-1">
                    @forelse($recentComments as $comment)
                    <div class="bg-slate-50 rounded-xl p-3">
                        <div class="flex justify-between items-center mb-1">
                            <span class="font-semibold text-slate-800 text-sm">{{ $comment->from_name }}</span>
                            <span class="text-slate-400 text-xs">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-slate-600 text-sm leading-snug">{{ $comment->message }}</p>
                        @if($comment->source === 'test')
                        <span class="text-xs text-amber-500 mt-1 block">test</span>
                        @endif
                    </div>
                    @empty
                    <div id="no-comments" class="text-slate-400 text-sm text-center mt-16 px-4">
                        <p class="text-3xl mb-2">💬</p>
                        <p>No comments yet.</p>
                        <p class="text-xs mt-1">Connect a stream or send a test comment.</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- COL 3: Recent Orders --}}
        <div class="col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col h-full">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-slate-700">🛒 Recent Orders</h2>
                    <a href="/captured-orders" class="text-xs text-blue-600 hover:underline">View all →</a>
                </div>

                <div id="order-feed" class="flex-1 overflow-y-auto space-y-2 max-h-[620px] pr-1">
                    @forelse($recentOrders as $order)
                    <div class="border border-slate-100 rounded-xl p-3" id="order-row-{{ $order->id }}">
                        <div class="flex justify-between items-start mb-1">
                            <div>
                                <span class="text-xs text-slate-400 font-mono">{{ $order->order_number }}</span>
                                <p class="font-semibold text-slate-800 text-sm leading-tight">{{ $order->customer_name }}</p>
                            </div>
                            <span class="badge badge-{{ $order->status }}">{{ ucfirst($order->status) }}</span>
                        </div>
                        <p class="text-slate-500 text-xs mb-2">
                            {{ $order->product_code }} — {{ $order->product_name }} ×{{ $order->quantity }}
                        </p>
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-emerald-600 text-sm">฿{{ number_format($order->total_price, 2) }}</span>
                            <div class="flex items-center gap-1 text-xs text-slate-400">
                                @if($order->auto_replied)
                                <span title="DM sent" class="text-blue-500">✉ DM sent</span>
                                @endif
                                <select onchange="updateOrderStatus({{ $order->id }}, this.value)"
                                    class="border border-slate-200 rounded-lg px-1.5 py-0.5 text-xs ml-1">
                                    @foreach(['pending','confirmed','processing','shipped','cancelled'] as $s)
                                    <option value="{{ $s }}" {{ $order->status === $s ? 'selected' : '' }}>
                                        {{ ucfirst($s) }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-slate-400 text-sm text-center mt-16">
                        <p class="text-3xl mb-2">🛒</p>
                        <p>No orders yet.</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>{{-- end grid --}}
</div>{{-- end container --}}

<script>
const CSRF          = document.querySelector('meta[name="csrf-token"]').content;
let lastCommentId   = {{ $recentComments->max('id') ?? 0 }};
const activeStreamId = {{ $activeStream?->id ?? 'null' }};
let commentCount    = {{ $recentComments->count() }};

// ── Poll new comments every 5s ────────────────────────────────────────────────
async function pollComments() {
    try {
        const params = new URLSearchParams({ after_id: lastCommentId });
        if (activeStreamId) params.append('stream_id', activeStreamId);

        const res  = await fetch(`/api/comments?${params}`);
        const data = await res.json();

        if (!data.success || data.count === 0) return;

        lastCommentId = data.last_id;

        document.getElementById('no-comments')?.remove();
        const feed = document.getElementById('comment-feed');

        // Newest on top
        [...data.comments].reverse().forEach(c => {
            const div = document.createElement('div');
            div.className = 'comment-new bg-slate-50 rounded-xl p-3';
            div.innerHTML = `
                <div class="flex justify-between items-center mb-1">
                    <span class="font-semibold text-slate-800 text-sm">${esc(c.from_name ?? 'Anonymous')}</span>
                    <span class="text-slate-400 text-xs">just now</span>
                </div>
                <p class="text-slate-600 text-sm leading-snug">${esc(c.message)}</p>
                ${c.source === 'test' ? '<span class="text-xs text-amber-500 mt-1 block">test</span>' : ''}
            `;
            feed.prepend(div);
            commentCount++;
        });

        document.getElementById('comment-count').textContent = commentCount;

        if (document.getElementById('auto-scroll').checked) {
            feed.scrollTop = 0;
        }
    } catch (e) {
        console.error('[pollComments]', e);
    }
}

// ── Poll stats every 10s ──────────────────────────────────────────────────────
async function pollStats() {
    try {
        const res  = await fetch('/api/stats');
        const data = await res.json();
        document.getElementById('stat-orders').textContent  = data.total_orders;
        document.getElementById('stat-revenue').textContent = '฿' + Number(data.total_revenue).toLocaleString('th-TH', { minimumFractionDigits: 2 });
        document.getElementById('stat-pending').textContent = data.pending_orders;
    } catch(e) {}
}

// ── Connect stream ────────────────────────────────────────────────────────────
async function connectStream() {
    const url  = document.getElementById('stream-url').value.trim();
    const skip = document.getElementById('skip-verification').checked;
    const msg  = document.getElementById('stream-msg');

    if (!url) { msg.textContent = 'Please enter a Facebook Live URL.'; return; }
    msg.textContent = 'Connecting...';

    try {
        const res  = await fetch('/api/stream/connect', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ url, skip_verification: skip }),
        });
        const data = await res.json();
        msg.textContent = data.message ?? (data.success ? 'Connected!' : 'Failed.');
        if (data.success) setTimeout(() => location.reload(), 800);
    } catch(e) {
        msg.textContent = 'Network error.';
    }
}

// ── Disconnect stream ─────────────────────────────────────────────────────────
async function disconnectStream(streamId) {
    if (!confirm('Disconnect this stream?')) return;
    await fetch('/api/stream/disconnect', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ stream_id: streamId }),
    });
    location.reload();
}

// ── Update order status ───────────────────────────────────────────────────────
async function updateOrderStatus(orderId, status) {
    await fetch(`/api/orders/${orderId}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ status }),
    });
}

// ── Send test comment ─────────────────────────────────────────────────────────
async function sendTestComment() {
    const message = document.getElementById('test-msg').value.trim();
    const name    = document.getElementById('test-name').value.trim();
    const result  = document.getElementById('test-msg-result');

    if (!message) { result.textContent = 'Enter a message first.'; return; }

    result.textContent = 'Sending...';

    try {
        const res  = await fetch('/api/test-comment', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ message, name }),
        });
        const data = await res.json();
        result.textContent = data.success ? '✅ Processed! Check comments.' : '❌ ' + (data.message ?? 'Error');
        if (data.success) {
            document.getElementById('test-msg').value = '';
            setTimeout(pollComments, 500);
            setTimeout(pollStats, 600);
        }
    } catch(e) {
        result.textContent = 'Network error.';
    }
}

// ── Escape HTML ───────────────────────────────────────────────────────────────
function esc(s) {
    return String(s ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Start polling ─────────────────────────────────────────────────────────────
setInterval(pollComments, 5000);
setInterval(pollStats, 10000);
</script>

</body>
</html>
