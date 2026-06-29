<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactEnquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $deliveredOrders = Order::query()
            ->where('shipping_status', Order::SHIPPING_DELIVERED)
            ->whereNotNull('shipped_at')
            ->whereNotNull('delivered_at')
            ->get(['shipped_at', 'delivered_at']);

        $averageDeliveryTime = $deliveredOrders->isEmpty()
            ? null
            : round($deliveredOrders->avg(fn (Order $order) => $order->shipped_at->diffInDays($order->delivered_at, false)), 1);

        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'totalCategories' => Category::count(),
            'totalProducts' => Product::count(),
            'lowStockVariants' => ProductVariant::whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->where('stock_quantity', '>', 0)
                ->count(),
            'outOfStockVariants' => ProductVariant::where('stock_quantity', '<=', 0)->count(),
            'totalOrders' => Order::count(),
            'totalRevenue' => Order::whereIn('payment_status', ['paid'])->sum('total_amount'),
            'pendingShipments' => Order::where('shipping_status', Order::SHIPPING_PENDING)->count(),
            'shippedToday' => Order::whereIn('shipping_status', [Order::SHIPPING_SHIPPED, Order::SHIPPING_IN_TRANSIT])
                ->whereDate('shipped_at', today())
                ->count(),
            'outForDelivery' => Order::where('shipping_status', Order::SHIPPING_OUT_FOR_DELIVERY)->count(),
            'deliveredToday' => Order::where('shipping_status', Order::SHIPPING_DELIVERED)
                ->whereDate('delivered_at', today())
                ->count(),
            'averageDeliveryTime' => $averageDeliveryTime,
            'latestShipments' => Order::query()
                ->with('address')
                ->whereNotNull('shipping_status')
                ->latest('updated_at')
                ->take(6)
                ->get(),
            'totalEnquiries' => ContactEnquiry::count(),
            'newEnquiries' => ContactEnquiry::where('status', ContactEnquiry::STATUS_NEW)->count(),
            'totalNewsletterSubscribers' => NewsletterSubscriber::where('status', NewsletterSubscriber::STATUS_ACTIVE)->count(),
            'recentUsers' => User::latest()->take(5)->get(),
            'recentProducts' => Product::with('categories')->latest()->take(5)->get(),
        ]);
    }
}
