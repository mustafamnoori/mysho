<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WhatsAppSetting;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $canViewOrders = $user->hasPermission('orders.view');
        $canEditProducts = $user->hasPermission('products.edit');
        $canViewProducts = $user->hasPermission('products.view');
        $canManageProducts = $user->hasPermission('products.create');

        $totalSales = 0.0;
        $totalOrders = 0;
        $totalCustomers = 0;
        $recentOrders = collect();
        $unreadOrdersCount = 0;

        if ($canViewOrders) {
            $totalSales = (float) Order::where('status', '!=', 'cancelled')->sum('total');
            $totalOrders = Order::count();
            $totalCustomers = User::where('role', 'customer')->count();
            $recentOrders = Order::with('user')->latest()->take(5)->get();
            $unreadOrdersCount = Order::whereNull('admin_read_at')->count();
        }

        // تنبيهات انخفاض المخزون حسب الحدّ المضبوط في إعدادات واتساب (الافتراضي 5)
        $lowStockThreshold = WhatsAppSetting::current()?->threshold() ?? 5;
        $totalProducts = 0;
        $lowStockCount = 0;
        $lowStockProducts = collect();

        if ($canViewProducts) {
            $totalProducts = Product::count();

            $lowStockQuery = Product::where('stock', '<=', $lowStockThreshold);
            $lowStockCount = (clone $lowStockQuery)->count();
            $lowStockProducts = (clone $lowStockQuery)
                ->orderBy('stock', 'asc')
                ->orderBy('name')
                ->take(10)
                ->get();
        }

        return view('admin.dashboard', compact(
            'totalSales',
            'totalOrders',
            'totalProducts',
            'totalCustomers',
            'recentOrders',
            'unreadOrdersCount',
            'lowStockProducts',
            'lowStockCount',
            'lowStockThreshold',
            'canViewOrders',
            'canViewProducts',
            'canManageProducts',
            'canEditProducts'
        ));
    }
}
