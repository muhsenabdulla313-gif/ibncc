<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductReview extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'order_id',
        'order_item_id',
        'rating',
        'title',
        'review',
        'is_verified_purchase',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'rating'               => 'integer',
            'is_verified_purchase' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (ProductReview $review) {
            static::syncProductRating($review->product_id);
        });

        static::deleted(function (ProductReview $review) {
            static::syncProductRating($review->product_id);
        });
    }

    public static function syncProductRating(int $productId): void
    {
        $stats = static::where('product_id', $productId)
            ->where('status', 'approved')
            ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        Product::where('id', $productId)->update([
            'rating_count' => (int) ($stats->cnt ?? 0),
            'rating_avg'   => round((float) ($stats->avg_rating ?? 0), 2),
        ]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
