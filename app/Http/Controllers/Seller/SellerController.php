<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Services\ImageResizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SellerController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $sellerId = $user->id;

        // 1. Seller Dashboard Statistics (all from database)
        $productsQuery = Product::where('user_id', $sellerId);
        $totalProducts = (clone $productsQuery)->count();
        $activeProducts = (clone $productsQuery)->where('status', 'active')->count();
        $pendingProducts = (clone $productsQuery)->where('status', 'pending')->count();
        $rejectedProducts = (clone $productsQuery)->where('status', 'rejected')->count();
        $inactiveProducts = (clone $productsQuery)->whereIn('status', ['inactive', 'draft', 'rejected'])->count();

        $totalStock = (float) ProductVariant::whereHas('product', fn ($q) => $q->where('user_id', $sellerId))->sum('stock');

        $orderItemsQuery = OrderItem::where('seller_id', $sellerId);
        $totalOrders = (clone $orderItemsQuery)->count();
        $pendingOrders = (clone $orderItemsQuery)->where('status', 'placed')->count();
        $processingOrders = (clone $orderItemsQuery)->whereIn('status', ['contacted', 'confirmed', 'processing', 'packed', 'shipped', 'out_for_delivery'])->count();
        $completedOrders = (clone $orderItemsQuery)->where('status', 'delivered')->count();
        $totalSales = (float) (clone $orderItemsQuery)->whereNotIn('status', ['cancelled', 'returned'])->sum('line_total');

        $stats = [
            'total_products'    => $totalProducts,
            'active_products'   => $activeProducts,
            'pending_products'  => $pendingProducts,
            'rejected_products' => $rejectedProducts,
            'inactive_products' => $inactiveProducts,
            'total_stock'       => $totalStock,
            'total_orders'      => $totalOrders,
            'pending_orders'    => $pendingOrders,
            'processing_orders' => $processingOrders,
            'completed_orders'  => $completedOrders,
            'total_sales'       => $totalSales,
        ];

        // 2. Recent Products (last 5)
        $recentProducts = Product::where('user_id', $sellerId)
            ->with(['category', 'unit', 'variants', 'images', 'priceTiers'])
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // 3. Recent Orders (last 5)
        $recentOrders = OrderItem::with('order:id,order_no,buyer_name,buyer_phone,created_at')
            ->where('seller_id', $sellerId)
            ->latest()
            ->limit(5)
            ->get();

        // 4. Order items for retail & trading tables
        $items = OrderItem::with('order:id,order_no,buyer_name,created_at')
            ->where('seller_id', $sellerId)
            ->latest()->limit(300)->get();

        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        return view('seller.index', [
            'mode'           => $request->query('mode') === 'trading' ? 'trading' : 'marketplace',
            'stats'          => $stats,
            'recentProducts' => $recentProducts,
            'recentOrders'   => $recentOrders,
            'retailItems'    => $items->where('price_type', 'retail')->values(),
            'bulkItems'      => $items->where('price_type', 'wholesale')->values(),
            'rootCats'       => Category::active()->withCount('children')->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get(),
            'units'          => Unit::orderBy('name')->get(['id', 'name', 'short_name', 'allow_decimal']),
            'brands'         => Brand::where('is_active', true)->orderBy('name')->pluck('name'),
            'brandRequestCount' => \App\Models\BrandRequest::where('seller_id', $user->id)->where('status', 'pending')->count(),
            'cartBadgeCount' => CartItem::where('user_id', $user->id)->count(),
            'user'           => $user,
            'profile'        => $profile,
        ]);
    }

    /** View seller's public storefront with their products & orders */
    public function storeView(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        $marketplaceProducts = Product::where('user_id', $user->id)
            ->retail()
            ->with(['category', 'unit', 'variants', 'images'])
            ->latest('updated_at')
            ->get();

        $tradingProducts = Product::where('user_id', $user->id)
            ->trading()
            ->with(['category', 'unit', 'variants', 'images', 'priceTiers'])
            ->latest('updated_at')
            ->get();

        $orders = OrderItem::with('order')
            ->where('seller_id', $user->id)
            ->latest()
            ->limit(100)
            ->get();

        return view('seller.store', compact('user', 'profile', 'marketplaceProducts', 'tradingProducts', 'orders'));
    }

    /** Update seller's store profile (name, logo, banner, about, contact) */
    public function updateStore(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'store_name' => 'nullable|string|max:150',
            'about'      => 'nullable|string|max:2000',
            'phone'      => 'nullable|string|max:20',
            'whatsapp'   => 'nullable|string|max:20',
            'email'      => 'nullable|email|max:100',
            'logo'       => 'nullable|image|max:4096',
            'banner'     => 'nullable|image|max:8192',
        ]);

        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        if ($request->hasFile('logo')) {
            $abs = public_path('uploads/profiles');
            File::ensureDirectoryExists($abs);
            $name = 'logo-' . $user->id . '-' . Str::lower(Str::random(10));
            $ext = ImageResizer::save($request->file('logo')->getRealPath(), $abs . DIRECTORY_SEPARATOR . $name, 600);
            if ($profile->photo && str_starts_with($profile->photo, 'uploads/')) {
                File::delete(public_path($profile->photo));
            }
            $profile->photo = "uploads/profiles/{$name}.{$ext}";
        }

        if ($request->hasFile('banner')) {
            $abs = public_path('uploads/profiles');
            File::ensureDirectoryExists($abs);
            $name = 'banner-' . $user->id . '-' . Str::lower(Str::random(10));
            $ext = ImageResizer::save($request->file('banner')->getRealPath(), $abs . DIRECTORY_SEPARATOR . $name, 1400);
            if ($profile->cover && str_starts_with($profile->cover, 'uploads/')) {
                File::delete(public_path($profile->cover));
            }
            $profile->cover = "uploads/profiles/{$name}.{$ext}";
        }

        if (array_key_exists('store_name', $validated)) {
            $profile->organization = $validated['store_name'];
        }
        if (array_key_exists('about', $validated)) {
            $profile->about = $validated['about'];
        }
        if (array_key_exists('whatsapp', $validated)) {
            $profile->whatsapp = $validated['whatsapp'];
        }

        $profile->save();

        $userUpdate = [];
        if (!empty($validated['phone'])) {
            $userUpdate['phone'] = $validated['phone'];
        }
        if (!empty($validated['email'])) {
            $userUpdate['email'] = $validated['email'];
        }
        if (!empty($userUpdate)) {
            $user->update($userUpdate);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Store information updated successfully.',
                'store'   => [
                    'name'     => $profile->organization ?: $user->name,
                    'about'    => $profile->about,
                    'photo'    => $profile->photo_url,
                    'cover'    => $profile->cover_url,
                    'phone'    => $user->phone,
                    'whatsapp' => $profile->whatsapp,
                    'email'    => $user->email,
                ],
            ]);
        }

        return back()->with('success', 'Store information updated successfully.');
    }
}
