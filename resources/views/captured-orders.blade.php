<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Orders — FB Live Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .badge { padding: 2px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; }
        .badge-pending    { background:#fef9c3; color:#854d0e; }
        .badge-confirmed  { background:#dcfce7; color:#166534; }
        .badge-processing { background:#dbeafe; color:#1e40af; }
        .badge-shipped    { background:#f3e8ff; color:#6b21a8; }
        .badge-cancelled  { background:#fee2e2; color:#991b1b; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen">

<nav class="bg-blue-700 text-white px-6 py-3 flex items-center justify-between shadow-md">
    <div class="flex items-center gap-3">
        <a href="/" class="font-bold text-lg tracking-tight">📺 FB Live Shop</a>
    </div>
    <div class="flex gap-5 text-sm font-medium">
        <a href="/"                class="hover:text-blue-200 transition">Dashboard</a>
        <a href="/products"        class="hover:text-blue-200 transition">Products</a>
        <a href="/captured-orders" class="text-white underline">All Orders</a>
        <a href="/orders/export"   class="hover:text-blue-200 transition">Export CSV</a>
    </div>
</nav>

<div class="max-w-screen-xl mx-auto p-5">
    <div class="flex items-center justify-between mb-5">
        <h1 class="text-xl font-bold text-slate-800">All Captured Orders</h1>
        <a href="/orders/export"
            class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-4 py-2 rounded-xl transition">
            ⬇ Export CSV
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    <th class="text-left px-4 py-3 text-slate-500 font-medium">Order #</th>
                    <th class="text-left px-4 py-3 text-slate-500 font-medium">Customer</th>
                    <th class="text-left px-4 py-3 text-slate-500 font-medium">Product</th>
                    <th class="text-right px-4 py-3 text-slate-500 font-medium">Qty</th>
                    <th class="text-right px-4 py-3 text-slate-500 font-medium">Total</th>
                    <th class="text-center px-4 py-3 text-slate-500 font-medium">DM Sent</th>
                    <th class="text-center px-4 py-3 text-slate-500 font-medium">Status</th>
                    <th class="text-left px-4 py-3 text-slate-500 font-medium">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse($orders as $order)
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-4 py-3 font-mono text-slate-500 text-xs">{{ $order->order_number }}</td>
                    <td class="px-4 py-3 font-medium text-slate-800">{{ $order->customer_name }}</td>
                    <td class="px-4 py-3 text-slate-600">
                        <span class="font-mono text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded text-xs">{{ $order->product_code }}</span>
                        {{ $order->product_name }}
                    </td>
                    <td class="px-4 py-3 text-right text-slate-600">{{ $order->quantity }}</td>
                    <td class="px-4 py-3 text-right font-semibold text-emerald-600">฿{{ number_format($order->total_price, 2) }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($order->auto_replied)
                        <span class="text-blue-500 text-xs">✉ Yes</span>
                        @else
                        <span class="text-slate-300 text-xs">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="badge badge-{{ $order->status }}">{{ ucfirst($order->status) }}</span>
                    </td>
                    <td class="px-4 py-3 text-slate-400 text-xs">{{ $order->created_at->format('d M Y H:i') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-4 py-16 text-center text-slate-400">
                        <p class="text-3xl mb-2">🛒</p>
                        No orders yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $orders->links() }}
    </div>
</div>

</body>
</html>
