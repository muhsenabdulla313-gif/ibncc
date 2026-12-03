<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CartMergeService
{
    /**
     * Merge guest session cart items into the authenticated user's database cart.
     * Clears the guest session cart only after the database transaction succeeds.
     */
    public function mergeSessionToUser(User $user): int
    {
        $guestCart = session()->get('cart', []);

        if (!is_array($guestCart) || empty($guestCart)) {
            return 0;
        }

        $mergedCount = 0;

        DB::transaction(function () use ($user, $guestCart, &$mergedCount) {
            foreach ($guestCart as $entry) {
                if (!is_array($entry)) {
                    continue;
                }

                $variantId = (int) ($entry['variant_id'] ?? 0);
                $guestQty  = (float) ($entry['qty'] ?? 0);
                $mode      = ($entry['mode'] ?? 'retail') === 'wholesale' ? 'wholesale' : 'retail';

                if ($variantId <= 0 || $guestQty <= 0) {
                    continue;
                }

                $variant = ProductVariant::with('product')->find($variantId);

                // Skip unavailable or inactive products/variants safely
                if (!$variant || !$variant->is_active || !$variant->product || $variant->product->status !== 'active') {
                    continue;
                }

                $product = $variant->product;

                $existing = CartItem::where('user_id', $user->id)
                    ->where('variant_id', $variantId)
                    ->where('mode', $mode)
                    ->lockForUpdate()
                    ->first();

                $combinedQty = ($existing ? (float) $existing->qty : 0.0) + $guestQty;

                // Enforce wholesale MOQ & max order qty
                $minQty = ($mode === 'wholesale') ? max(1.0, (float) ($product->min_order_qty ?? 1)) : 1.0;
                $combinedQty = max($minQty, $combinedQty);

                if ($product->max_order_qty) {
                    $combinedQty = min($combinedQty, (float) $product->max_order_qty);
                }

                // Respect available stock when stock tracking is enabled
                if ($product->track_stock) {
                    $available = (float) $variant->available_stock;
                    if ($available <= 0 || ($mode === 'wholesale' && $available < $minQty)) {
                        continue;
                    }
                    $combinedQty = min($combinedQty, $available);
                }

                if ($existing) {
                    $existing->update([
                        'product_id' => $product->id,
                        'qty'        => $combinedQty,
                    ]);
                } else {
                    CartItem::create([
                        'user_id'    => $user->id,
                        'product_id' => $product->id,
                        'variant_id' => $variantId,
                        'mode'       => $mode,
                        'qty'        => $combinedQty,
                    ]);
                }

                $mergedCount++;
            }
        });

        // Clear guest session cart only after successful commit
        session()->forget('cart');

        return $mergedCount;
    }
}
