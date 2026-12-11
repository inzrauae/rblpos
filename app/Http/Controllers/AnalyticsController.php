<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\ReturnOrder;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\ArrayExport;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $range      = $request->get('range', '30');
        $startDate  = match($range) {
            '7'       => Carbon::today()->subDays(6),
            '30'      => Carbon::today()->subDays(29),
            '90'      => Carbon::today()->subDays(89),
            'month'   => Carbon::now()->startOfMonth(),
            'year'    => Carbon::now()->startOfYear(),
            default   => Carbon::today()->subDays(29),
        };
        $endDate = Carbon::today()->endOfDay();

        // Revenue & orders summary
        $summary = Order::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['completed','partial_refund'])
            ->selectRaw('
                COUNT(*) as total_orders,
                SUM(total) as total_revenue,
                AVG(total) as avg_order_value,
                SUM(item_discounts + cart_discount + promotion_discount) as total_discounts
            ')
            ->first();

        $totalReturns = ReturnOrder::whereBetween('created_at', [$startDate, $endDate])
            ->sum('refund_amount');

        $netRevenue = ($summary->total_revenue ?? 0) - $totalReturns;

        // Daily revenue chart
        $dailyRevenue = Order::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['completed','partial_refund'])
            ->selectRaw('DATE(created_at) as date, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $chartDates    = [];
        $chartRevenue  = [];
        $chartOrders   = [];
        $current = clone $startDate;
        while ($current <= $endDate) {
            $dateStr = $current->toDateString();
            $chartDates[]   = $current->format('M d');
            $chartRevenue[] = $dailyRevenue[$dateStr]->revenue ?? 0;
            $chartOrders[]  = $dailyRevenue[$dateStr]->orders  ?? 0;
            $current->addDay();
        }

        // Sales by category
        $categoryRevenue = DB::table('order_items')
            ->join('orders',    'order_items.order_id',   '=', 'orders.id')
            ->join('products',  'order_items.product_id', '=', 'products.id')
            ->join('categories','products.category_id',   '=', 'categories.id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->whereIn('orders.status', ['completed','partial_refund'])
            ->select('categories.name', 'categories.icon', DB::raw('SUM(order_items.line_total) as revenue'), DB::raw('SUM(order_items.quantity) as qty'))
            ->groupBy('categories.id','categories.name','categories.icon')
            ->orderByDesc('revenue')
            ->get();

        // Top products
        $topProducts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->whereIn('orders.status', ['completed','partial_refund'])
            ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as total_qty'), DB::raw('SUM(order_items.line_total) as total_revenue'))
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->get();

        // Payment methods
        $paymentMethods = DB::table('order_payments')
            ->join('orders', 'order_payments.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->whereIn('orders.status', ['completed','partial_refund'])
            ->select('order_payments.method', DB::raw('SUM(order_payments.amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('order_payments.method')
            ->get();

        // Customer stats
        $newCustomers   = Customer::whereBetween('created_at', [$startDate, $endDate])->count();
        $activeCustomers= Order::whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('customer_id')->distinct('customer_id')->count();
        $avgLoyalty = (int) Customer::avg('loyalty_points');
        $topTier = Customer::groupBy('tier')->selectRaw('tier, COUNT(*) as cnt')->orderByDesc('cnt')->value('tier') ?? 'None';

        $customerStats = [
            'new'         => $newCustomers,
            'returning'   => $activeCustomers,
            'avg_loyalty' => $avgLoyalty,
            'top_tier'    => ucfirst($topTier),
        ];

        $summaryArr = [
            'revenue'   => $summary->total_revenue ?? 0,
            'orders'    => $summary->total_orders ?? 0,
            'avg_order' => $summary->avg_order_value ?? 0,
            'items'     => DB::table('order_items')->join('orders','order_items.order_id','=','orders.id')
                ->whereBetween('orders.created_at',[$startDate,$endDate])
                ->whereIn('orders.status',['completed','partial_refund'])
                ->sum('order_items.quantity'),
        ];

        $defaultRange = '30';
        $hourExpr = DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', created_at) AS INTEGER)"
            : 'HOUR(created_at)';
        $hourlySales = Order::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['completed','partial_refund'])
            ->selectRaw("{$hourExpr} as hour, COUNT(*) as orders, SUM(total) as revenue")
            ->groupBy('hour')
            ->get()
            ->keyBy('hour');

        return view('analytics.index', [
            'summary'        => $summaryArr,
            'customerStats'  => $customerStats,
            'defaultRange'   => $defaultRange,
            'range'          => $range,
            'chartDates'     => $chartDates,
            'chartRevenue'   => $chartRevenue,
            'chartOrders'    => $chartOrders,
            'categoryRevenue'=> $categoryRevenue,
            'topProducts'    => $topProducts,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function exportPdf(Request $request)
    {
        $range     = $request->get('range', '30');
        $startDate = match($range) {
            '7' => Carbon::today()->subDays(6),
            'month' => Carbon::now()->startOfMonth(),
            'year'  => Carbon::now()->startOfYear(),
            default => Carbon::today()->subDays((int)$range - 1),
        };
        $endDate = Carbon::today()->endOfDay();
        $period  = $startDate->format('d M Y') . ' – ' . $endDate->format('d M Y');

        $summaryRow = Order::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['completed','partial_refund'])
            ->selectRaw('COUNT(*) as orders, SUM(total) as revenue, AVG(total) as avg_order')
            ->first();

        $summary = [
            'revenue'   => $summaryRow->revenue ?? 0,
            'orders'    => $summaryRow->orders ?? 0,
            'avg_order' => $summaryRow->avg_order ?? 0,
            'items'     => DB::table('order_items')->join('orders','order_items.order_id','=','orders.id')
                ->whereBetween('orders.created_at',[$startDate,$endDate])
                ->whereIn('orders.status',['completed','partial_refund'])
                ->sum('order_items.quantity'),
        ];

        $dailyData = Order::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['completed','partial_refund'])
            ->selectRaw('DATE(created_at) as date, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('date')->orderBy('date')->get()
            ->map(fn($r) => ['date'=>$r->date,'revenue'=>$r->revenue,'orders'=>$r->orders])->all();

        $topProducts = DB::table('order_items')
            ->join('orders','order_items.order_id','=','orders.id')
            ->whereBetween('orders.created_at',[$startDate,$endDate])
            ->whereIn('orders.status',['completed','partial_refund'])
            ->select('order_items.product_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(line_total) as total_revenue'))
            ->groupBy('order_items.product_name')->orderByDesc('total_revenue')->limit(10)->get();

        $paymentMethods = DB::table('order_payments')
            ->join('orders','order_payments.order_id','=','orders.id')
            ->whereBetween('orders.created_at',[$startDate,$endDate])
            ->whereIn('orders.status',['completed','partial_refund'])
            ->select('order_payments.method', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('order_payments.method')->get();

        $settings = \App\Models\Setting::getAllAsArray();

        $pdf = Pdf::loadView('analytics.pdf', compact('summary','dailyData','topProducts','paymentMethods','settings','period'))
            ->setPaper('A4', 'portrait');

        return $pdf->download('sales-report-' . now()->format('Y-m-d') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $range     = $request->get('range', '30');
        $startDate = Carbon::today()->subDays((int)$range - 1);
        $endDate   = Carbon::today()->endOfDay();

        $orders = Order::with(['items','payments','customer'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['completed','partial_refund'])
            ->orderByDesc('created_at')
            ->get();

        // Build CSV-like Excel manually using maatwebsite
        $data = [['Order #','Date','Customer','Items','Subtotal','Discount','Tax','Total','Payment Methods','Status']];
        foreach ($orders as $order) {
            $methods = $order->payments->pluck('method')->unique()->implode(', ');
            $data[] = [
                $order->order_number,
                $order->created_at->format('Y-m-d H:i'),
                $order->customer_name ?? 'Walk-in',
                $order->items->count(),
                $order->subtotal,
                $order->item_discounts + $order->cart_discount + $order->promotion_discount,
                $order->tax,
                $order->total,
                $methods,
                $order->status,
            ];
        }

        $filename = 'sales-report-' . now()->format('Y-m-d') . '.xlsx';
        return Excel::download(new \App\Exports\ArrayExport($data), $filename);
    }

    public function exportCsv(Request $request)
    {
        $range     = $request->get('range', '30');
        $startDate = Carbon::today()->subDays((int)$range - 1);

        $orders = Order::with(['items','payments','customer'])
            ->where('created_at', '>=', $startDate)
            ->whereIn('status', ['completed','partial_refund'])
            ->orderByDesc('created_at')
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="sales-' . now()->format('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Order #','Date','Customer','Total','Status']);
            foreach ($orders as $order) {
                fputcsv($file, [
                    $order->order_number,
                    $order->created_at->format('Y-m-d H:i'),
                    $order->customer_name ?? 'Walk-in',
                    $order->total,
                    $order->status,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
