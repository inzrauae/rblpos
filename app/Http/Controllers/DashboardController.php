<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Customer;
use App\Models\ReturnOrder;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today     = Carbon::today();
        $yesterday = Carbon::yesterday();
        $thisMonth = Carbon::now()->startOfMonth();

        // Today's stats
        $todayRevenue = Order::whereDate('created_at', $today)
            ->whereIn('status', ['completed','partial_refund'])
            ->sum('total');

        $todayOrders = Order::whereDate('created_at', $today)
            ->whereIn('status', ['completed','partial_refund'])
            ->count();

        $yesterdayRevenue = Order::whereDate('created_at', $yesterday)
            ->whereIn('status', ['completed','partial_refund'])
            ->sum('total');

        $monthRevenue = Order::where('created_at', '>=', $thisMonth)
            ->whereIn('status', ['completed','partial_refund'])
            ->sum('total');

        $totalCustomers = Customer::where('is_active', true)->count();
        $newCustomers   = Customer::whereDate('created_at', $today)->count();

        // Low stock alerts
        $lowStockProducts = Product::goods()->with(['batches' => fn($q) => $q->where('is_current', true)])
            ->where('is_active', true)
            ->get()
            ->filter(fn($p) => $p->total_stock <= $p->low_stock_threshold && $p->total_stock > 0)
            ->take(5);

        $outOfStock = Product::goods()->with('batches')
            ->where('is_active', true)
            ->get()
            ->filter(fn($p) => $p->total_stock <= 0)
            ->count();

        // Revenue last 7 days
        $last7Days = collect(range(6, 0))->map(function ($daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);
            return [
                'date'    => $date->format('M d'),
                'revenue' => (float) Order::whereDate('created_at', $date)
                    ->whereIn('status', ['completed','partial_refund'])
                    ->sum('total'),
                'orders'  => Order::whereDate('created_at', $date)
                    ->whereIn('status', ['completed','partial_refund'])
                    ->count(),
            ];
        });

        // Top products this month
        $topProducts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.created_at', '>=', $thisMonth)
            ->whereIn('orders.status', ['completed','partial_refund'])
            ->select(
                'order_items.product_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.line_total) as total_revenue')
            )
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        // Recent orders
        $recentOrders = Order::with(['customer','payments'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        // Returns today
        $todayReturns = ReturnOrder::whereDate('created_at', $today)->sum('refund_amount');

        // Products vs services sold this month
        $salesByType = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('orders.created_at', '>=', $thisMonth)
            ->whereIn('orders.status', ['completed','partial_refund'])
            ->select('products.type', DB::raw('SUM(order_items.line_total) as revenue'), DB::raw('SUM(order_items.quantity) as qty'))
            ->groupBy('products.type')
            ->get()
            ->keyBy('type');
        $productSales  = (float) ($salesByType['product']->revenue ?? 0);
        $productQty    = (int)   ($salesByType['product']->qty ?? 0);
        $serviceSales  = (float) ($salesByType['service']->revenue ?? 0);
        $serviceQty    = (int)   ($salesByType['service']->qty ?? 0);
        $activeServices = Product::services()->where('is_active', true)->count();

        $settings = Setting::getAllAsArray();

        return view('dashboard.index', compact(
            'todayRevenue','todayOrders','yesterdayRevenue','monthRevenue',
            'totalCustomers','newCustomers','lowStockProducts','outOfStock',
            'last7Days','topProducts','recentOrders','todayReturns',
            'productSales','productQty','serviceSales','serviceQty',
            'activeServices','settings'
        ));
    }
}
