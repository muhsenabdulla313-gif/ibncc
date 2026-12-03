<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    /**
     * Store a new verified customer product review.
     */
    public function store(Request $request, Product $product)
    {
        $userId = (int) auth()->id();

        // Server-side verification: must have a delivered order item for this product
        $deliveredItem = $product->eligibleDeliveredOrderItemFor($userId);
        if (!$deliveredItem) {
            $msg = 'Only customers who have purchased and received this product can submit a review.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 403)
                : back()->withErrors(['review' => $msg]);
        }

        // Prevent duplicate reviews for the same customer and product
        $existing = ProductReview::where('user_id', $userId)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $msg = 'You have already reviewed this product. You can edit your existing review instead.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->withErrors(['review' => $msg]);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title'  => 'nullable|string|max:150',
            'review' => 'required|string|min:5|max:2000',
        ]);

        $review = ProductReview::create([
            'user_id'              => $userId,
            'product_id'           => $product->id,
            'order_id'             => $deliveredItem->order_id,
            'order_item_id'        => $deliveredItem->id,
            'rating'               => (int) $validated['rating'],
            'title'                => filled($validated['title'] ?? null) ? trim($validated['title']) : null,
            'review'               => trim($validated['review']),
            'is_verified_purchase' => true,
            'status'               => 'approved',
        ]);

        $review->load('user:id,name');
        $product->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Thank you! Your verified review has been published.',
                'review'  => [
                    'id'                   => $review->id,
                    'rating'               => $review->rating,
                    'title'                => $review->title,
                    'review'               => $review->review,
                    'is_verified_purchase' => $review->is_verified_purchase,
                    'customer_name'        => $review->user?->name ?? 'Customer',
                    'created_at_human'     => $review->created_at?->format('M d, Y'),
                ],
                'summary' => [
                    'rating_avg'   => (float) $product->rating_avg,
                    'rating_count' => (int) $product->rating_count,
                ],
            ], 201);
        }

        return back()->with('success', 'Thank you! Your verified review has been published.');
    }

    /**
     * Update an existing review owned by the authenticated customer.
     */
    public function update(Request $request, Product $product, ProductReview $review)
    {
        $userId = (int) auth()->id();

        if ((int) $review->user_id !== $userId || (int) $review->product_id !== (int) $product->id) {
            $msg = 'You are not authorized to edit this review.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 403)
                : abort(403);
        }

        // Re-verify delivered purchase ownership
        $deliveredItem = $product->eligibleDeliveredOrderItemFor($userId);
        if (!$deliveredItem) {
            $msg = 'Verified delivered purchase is required to update this review.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 403)
                : back()->withErrors(['review' => $msg]);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title'  => 'nullable|string|max:150',
            'review' => 'required|string|min:5|max:2000',
        ]);

        $review->update([
            'rating' => (int) $validated['rating'],
            'title'  => filled($validated['title'] ?? null) ? trim($validated['title']) : null,
            'review' => trim($validated['review']),
        ]);

        $product->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your review has been updated.',
                'review'  => [
                    'id'               => $review->id,
                    'rating'           => $review->rating,
                    'title'            => $review->title,
                    'review'           => $review->review,
                    'created_at_human' => $review->updated_at?->format('M d, Y'),
                ],
                'summary' => [
                    'rating_avg'   => (float) $product->rating_avg,
                    'rating_count' => (int) $product->rating_count,
                ],
            ]);
        }

        return back()->with('success', 'Your review has been updated.');
    }
}
