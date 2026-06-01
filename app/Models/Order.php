<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'facebook_user_id', 'customer_name', 'phone',
        'product_code', 'product_name', 'unit_price', 'quantity', 'total_price',
        'raw_comment', 'facebook_comment_id', 'facebook_video_id',
        'status', 'auto_replied', 'admin_note',
    ];

    protected $casts = [
        'unit_price'   => 'decimal:2',
        'total_price'  => 'decimal:2',
        'auto_replied' => 'boolean',
        'quantity'     => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Order $order) {
            $last = static::max('id') ?? 0;
            $order->order_number = 'ORD-' . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
        });
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
