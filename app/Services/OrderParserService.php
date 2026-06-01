<?php

namespace App\Services;

use App\Models\Product;

class OrderParserService
{
    /**
     * Try to extract a product code and quantity from a raw comment.
     *
     * Matches patterns like:
     *   "P01"  "p01 x2"  "buy P03 qty 3"  "สั่ง P02 2ชิ้น"
     *
     * Returns ['product' => Product, 'qty' => int] or null.
     */
    public function parse(string $message): ?array
    {
        // Match product code: letter + 1-4 digits (e.g. P01, A3, SKU12)
        if (! preg_match('/\b([A-Za-z]\d{1,4})\b/', $message, $codeMatch)) {
            return null;
        }

        $code    = strtoupper($codeMatch[1]);
        $product = Product::findByCode($code);

        if (! $product) {
            return null;
        }

        // Try to find quantity in comment (default 1)
        $qty = 1;
        if (preg_match('/\b(\d+)\s*(?:x|ชิ้น|pcs|qty|pc)?\b/i', $message, $qtyMatch)) {
            $candidate = (int) $qtyMatch[1];
            if ($candidate > 0 && $candidate !== (int) ltrim($code, 'A..Za..z')) {
                $qty = min($candidate, 99);
            }
        }

        return ['product' => $product, 'qty' => $qty];
    }
}
