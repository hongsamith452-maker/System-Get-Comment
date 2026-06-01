<?php

namespace App\Services;

use App\Models\Product;

class CommentParserService
{
    /**
     * Parse a comment and return order data, or null if not an order.
     *
     * Supported formats:
     *   #ORDER P01
     *   buy P02 qty 3
     *   ទិញ P01 0123456789
     *   P03 order x2
     */
    public function parse(string $comment): ?array
    {
        $comment = trim($comment);
        if (empty($comment)) {
            return null;
        }

        $lower = mb_strtolower($comment);

        // 1. Must contain a trigger keyword
        if (! $this->hasKeyword($lower)) {
            return null;
        }

        // 2. Must contain a product code like P01, P1, P001
        $code = $this->extractCode($comment);
        if (! $code) {
            return null;
        }

        // 3. Product must exist and be active
        $product = Product::findByCode($code);
        if (! $product) {
            return null;
        }

        // 4. Extract quantity and phone
        $qty   = $this->extractQty($comment);
        $phone = $this->extractPhone($comment);

        return [
            'product_code' => $product->code,
            'product_name' => $product->name,
            'unit_price'   => (float) $product->price,
            'quantity'     => $qty,
            'total_price'  => round((float) $product->price * $qty, 2),
            'phone'        => $phone,
        ];
    }

    private function hasKeyword(string $lower): bool
    {
        foreach (config('facebook.keywords', ['#order','order','buy','ទិញ']) as $kw) {
            if (str_contains($lower, $kw)) {
                return true;
            }
        }
        return false;
    }

    private function extractCode(string $comment): ?string
    {
        if (preg_match('/\bP(\d{1,4})\b/i', $comment, $m)) {
            return 'P' . str_pad((int) $m[1], 2, '0', STR_PAD_LEFT);
        }
        return null;
    }

    private function extractQty(string $comment): int
    {
        // qty 3 or quantity 3
        if (preg_match('/(?:qty|quantity)\s*:?\s*(\d+)/i', $comment, $m)) {
            return max(1, min(99, (int) $m[1]));
        }
        // x3 or ×3
        if (preg_match('/[x×]\s*(\d+)/i', $comment, $m)) {
            return max(1, min(99, (int) $m[1]));
        }
        return 1;
    }

    private function extractPhone(string $comment): ?string
    {
        // Cambodian: 0[1-9] + 7-8 digits or +855 prefix
        if (preg_match('/(?:\+?855|0)[1-9]\d{7,8}/', $comment, $m)) {
            return $m[0];
        }
        return null;
    }
}
