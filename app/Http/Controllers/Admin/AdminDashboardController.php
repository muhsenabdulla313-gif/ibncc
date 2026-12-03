<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\BrandRequest;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $totalProducts = Product::count();
        $activeProducts = Product::where('status', 'active')->count();
        $pendingProducts = Product::where('status', 'pending')->count();
        $inactiveProducts = Product::whereIn('status', ['inactive', 'draft', 'rejected'])->count();
        $tradingProducts = Product::trading()->count();
        $retailProducts = Product::retail()->count();

        $totalCategories = Category::count();
        $tradingCategories = Category::trading()->count();
        $totalBrands = Brand::count();
        $pendingBrandRequests = BrandRequest::where('status', 'pending')->count();
        $pendingReviews = ProductReview::where('status', 'pending')->count();

        $totalOrders = Order::count();
        $totalSales = Order::where('status', '!=', 'cancelled')->sum('total');
        $placedOrders = Order::where('status', 'placed')->count();
        $completedOrders = Order::where('status', 'completed')->count();

        $totalUsers = User::count();
        $totalCustomers = User::nonAdmin()->count();
        $totalSellers = User::whereHas('products')->count();
        $activeBanners = Banner::where('is_active', true)->count();

        $recentOrders = Order::with('items')->latest()->take(6)->get();
        $recentProducts = Product::with(['category', 'brand', 'seller', 'defaultVariant', 'images'])->latest()->take(6)->get();
        $topSellers = User::whereHas('products')
            ->withCount([
                'products',
                'products as active_products_count' => fn ($q) => $q->where('status', 'active'),
                'sellerOrderItems as orders_count',
            ])
            ->orderByDesc('products_count')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalProducts',
            'activeProducts',
            'pendingProducts',
            'inactiveProducts',
            'tradingProducts',
            'retailProducts',
            'totalCategories',
            'tradingCategories',
            'totalBrands',
            'pendingBrandRequests',
            'pendingReviews',
            'totalOrders',
            'totalSales',
            'placedOrders',
            'completedOrders',
            'totalUsers',
            'totalCustomers',
            'totalSellers',
            'activeBanners',
            'recentOrders',
            'recentProducts',
            'topSellers'
        ));
    }
}
