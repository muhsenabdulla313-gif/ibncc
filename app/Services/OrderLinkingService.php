<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderLinkingService
{
    /**
     * Link eligible guest orders (buyer_id IS NULL) to an authenticated user
     * whose email ownership has been verified.
     *
     * Security guarantees:
     * - Never links using an unverified email (requires email_verified_at !== null).
     * - Never overwrites a non-NULL buyer_id.
     * - Normalizes email before matching.
     * - Runs inside a database transaction with row locking.
     * - Preserves all order items, seller relationships, totals, and statuses.
     */
    public function linkGuestOrdersToUser(User $user): int
    {
        if (empty($user->email) || is_null($user->email_verified_at)) {
            return 0;
        }

        $normalizedEmail = mb_strtolower(trim($user->email));
        if ($normalizedEmail === '') {
            return 0;
        }

        return DB::transaction(function () use ($user, $normalizedEmail): int {
            $eligibleIds = Order::query()
                ->whereNull('buyer_id')
                ->whereNotNull('buyer_email')
                ->whereRaw('LOWER(TRIM(buyer_email)) = ?', [$normalizedEmail])
                ->lockForUpdate()
                ->pluck('id');

            if ($eligibleIds->isEmpty()) {
                return 0;
            }

            return Order::query()
                ->whereIn('id', $eligibleIds)
                ->whereNull('buyer_id')
                ->update(['buyer_id' => $user->id]);
        });
    }
}
