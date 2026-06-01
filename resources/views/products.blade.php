<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products — FB Live Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen">

<nav class="bg-blue-700 text-white px-6 py-3 flex items-center justify-between shadow-md">
    <a href="/" class="font-bold text-lg tracking-tight">📺 FB Live Shop</a>
    <div class="flex gap-5 text-sm font-medium">
        <a href="/"                class="hover:text-blue-200 transition">Dashboard</a>
        <a href="/products"        class="text-white underline">Products</a>
        <a href="/captured-orders" class="hover:text-blue-200 transition">All Orders</a>
        <a href="/orders/export"   class="hover:text-blue-200 transition">Export CSV</a>
    </div>
</nav>

<div class="max-w-screen-lg mx-auto p-5 space-y-5">

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm">
        ✅ {{ session('success') }}
    </div>
    @endif

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-slate-800">Products</h1>
        <div class="flex gap-2">
            <form method="POST" action="/products/generate">
                @csrf
                <button class="bg-slate-600 hover:bg-slate-700 text-white text-sm font-medium px-4 py-2 rounded-xl transition">
                    Generate Samples
                </button>
            </form>
        </div>
    </div>

    {{-- Add Product Form --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
        <h2 class="font-semibold text-slate-700 mb-4">Add Product</h2>
        <form method="POST" action="/products" class="grid grid-cols-5 gap-3">
            @csrf
            <input name="code"  type="text"   placeholder="Code (e.g. P01)" required
                class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            <input name="name"  type="text"   placeholder="Product name" required
                class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            <input name="price" type="number" placeholder="Price" step="0.01" min="0" required
                class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            <input name="stock" type="number" placeholder="Stock" min="0" required
                class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-xl transition">
                Add Product
            </button>
        </form>
    </div>

    {{-- Products Table --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    <th class="text-left px-4 py-3 text-slate-500 font-medium">Code</th>
                    <th class="text-left px-4 py-3 text-slate-500 font-medium">Name</th>
                    <th class="text-right px-4 py-3 text-slate-500 font-medium">Price</th>
                    <th class="text-right px-4 py-3 text-slate-500 font-medium">Stock</th>
                    <th class="text-center px-4 py-3 text-slate-500 font-medium">Active</th>
                    <th class="text-center px-4 py-3 text-slate-500 font-medium">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse($products as $product)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <span class="font-mono font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">{{ $product->code }}</span>
                    </td>
                    <td class="px-4 py-3 text-slate-800 font-medium">{{ $product->name }}</td>
                    <td class="px-4 py-3 text-right text-emerald-600 font-semibold">฿{{ number_format($product->price, 2) }}</td>
                    <td class="px-4 py-3 text-right text-slate-600">
                        <span class="{{ $product->stock <= 5 ? 'text-red-500 font-bold' : '' }}">{{ $product->stock }}</span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        {{ $product->is_active ? '✅' : '❌' }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex justify-center gap-2">
                            {{-- Edit (simple inline for now) --}}
                            <form method="POST" action="/products/{{ $product->id }}"
                                onsubmit="return confirmEdit(this)"
                                class="inline">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="code"  value="{{ $product->code }}">
                                <input type="hidden" name="name"  value="{{ $product->name }}">
                                <input type="hidden" name="price" id="price-{{ $product->id }}" value="{{ $product->price }}">
                                <input type="hidden" name="stock" id="stock-{{ $product->id }}" value="{{ $product->stock }}">
                                <input type="hidden" name="is_active" value="1">
                                <button type="button"
                                    onclick="editStock({{ $product->id }}, {{ $product->stock }})"
                                    class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-1.5 rounded-lg transition">
                                    Edit Stock
                                </button>
                            </form>

                            <form method="POST" action="/products/{{ $product->id }}" class="inline"
                                onsubmit="return confirm('Delete {{ $product->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="text-xs bg-red-50 hover:bg-red-100 text-red-600 px-3 py-1.5 rounded-lg transition">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-16 text-center text-slate-400">
                        <p class="text-3xl mb-2">📦</p>
                        No products yet. Add one above or click "Generate Samples".
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Bulk Import --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
        <h2 class="font-semibold text-slate-700 mb-2">Bulk Import CSV</h2>
        <p class="text-xs text-slate-400 mb-3">Format: code, name, price, stock (one row per product, no header needed)</p>
        <form method="POST" action="/products/bulk-import" enctype="multipart/form-data" class="flex items-center gap-3">
            @csrf
            <input type="file" name="csv" accept=".csv,.txt" required
                class="text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-xl transition">
                Import
            </button>
        </form>
    </div>

</div>

<script>
function editStock(id, currentStock) {
    const newStock = prompt('Enter new stock quantity:', currentStock);
    if (newStock === null) return;
    const parsed = parseInt(newStock);
    if (isNaN(parsed) || parsed < 0) { alert('Invalid quantity.'); return; }
    document.getElementById('stock-' + id).value = parsed;
    document.getElementById('stock-' + id).closest('form').submit();
}
</script>

</body>
</html>
