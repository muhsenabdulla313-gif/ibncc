<?php

namespace Database\Seeders;

use App\Models\OrderItem;
use App\Models\ProductReview;
use Illuminate\Database\Seeder;

class ProductReviewSeeder extends Seeder
{
    public function run(): void
    {
        $deliveredItems = OrderItem::with(['order.buyer', 'product'])
            ->where('status', 'delivered')
            ->whereHas('order', function ($q) {
                $q->where('status', '!=', 'cancelled')
                    ->whereHas('buyer');
            })
            ->whereHas('product')
            ->orderByDesc('id')
            ->get();

        if ($deliveredItems->isEmpty()) {
            $this->command?->warn('ProductReviewSeeder: No delivered order items with valid buyers and products found. Skipped seeding reviews.');
            return;
        }

        $templates = [
            [
                'rating' => 5,
                'title'  => 'Excellent quality and timely delivery',
                'review' => 'The product arrived neatly packed and matched the listing description completely. Very satisfied with the overall quality and finish.',
            ],
            [
                'rating' => 5,
                'title'  => 'Great value for money',
                'review' => 'Ordered this for our regular requirement and the consistency was impressive. Packaging was secure and delivery was smooth.',
            ],
            [
                'rating' => 4,
                'title'  => 'Good product, reliable seller',
                'review' => 'Good quality item and responsive seller communication. Everything arrived in good condition with only minor outer box wear.',
            ],
            [
                'rating' => 4,
                'title'  => 'Very good experience overall',
                'review' => 'Meets expectations well. Pricing is fair compared to local suppliers and the dispatch updates were helpful.',
            ],
            [
                'rating' => 3,
                'title'  => 'Decent quality as expected',
                'review' => 'The product is satisfactory for standard use. Delivery took slightly longer than expected, but the item itself works fine.',
            ],
        ];

        $created = 0;
        $skippedDuplicates = 0;

        foreach ($deliveredItems as $idx => $item) {
            $buyerId = $item->order?->buyer_id;
            $productId = $item->product_id;

            if (!$buyerId || !$productId) {
                continue;
            }

            $exists = ProductReview::where('user_id', $buyerId)
                ->where('product_id', $productId)
                ->exists();

            if ($exists) {
                $skippedDuplicates++;
                continue;
            }

            $tpl = $templates[$idx % count($templates)];

            ProductReview::create([
                'user_id'              => $buyerId,
                'product_id'           => $productId,
                'order_id'             => $item->order_id,
                'order_item_id'        => $item->id,
                'rating'               => $tpl['rating'],
                'title'                => $tpl['title'],
                'review'               => $tpl['review'],
                'is_verified_purchase' => true,
                'status'               => 'approved',
            ]);

            $created++;
        }

        $this->command?->info("ProductReviewSeeder: Created {$created} verified approved review(s), skipped {$skippedDuplicates} duplicate(s).");
    }
}
