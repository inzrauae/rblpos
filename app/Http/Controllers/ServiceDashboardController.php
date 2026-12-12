<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SalaryPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Services-only figures: what each service sold for, what it cost to deliver,
 * and the profit, for a chosen date range.
 */
class ServiceDashboardController extends Controller
{
    /** Orders whose money counts as earned. Pending (unpaid) is shown separately. */
    private const EARNED = ['completed', 'partial_refund'];

    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to'   => 'nullable|date|after_or_equal:from',
        ]);

        $from = $request->from ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to   = $request->to   ? Carbon::parse($request->to)->endOfDay()     : now()->endOfDay();

        // Returned quantities are taken off both revenue and cost.
        $netQty  = '(order_items.quantity - order_items.returned_quantity)';
        $revenue = "order_items.line_total * $netQty / order_items.quantity";
        $cost    = "COALESCE(order_items.unit_cost, products.service_cost, 0) * $netQty";

        $lines = fn () => OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('products.type', Product::TYPE_SERVICE)
            ->whereBetween('orders.created_at', [$from, $to]);

        // Per service
        $stats = $lines()
            ->whereIn('orders.status', self::EARNED)
            ->groupBy('order_items.product_id')
            ->selectRaw("order_items.product_id,
                SUM($netQty) as qty,
                SUM($revenue) as revenue,
                SUM($cost) as cost,
                COUNT(DISTINCT orders.id) as orders")
            ->get()->keyBy('product_id');

        $services = Product::services()->with('category')->orderBy('name')->get()
            ->map(function (Product $s) use ($stats) {
                $row     = $stats->get($s->id);
                $price   = (float) $s->service_price;
                $unitCost= (float) ($s->service_cost ?? 0);
                $revenue = (float) ($row->revenue ?? 0);
                $cost    = (float) ($row->cost ?? 0);
                return (object) [
                    'id'          => $s->id,
                    'name'        => $s->name,
                    'sku'         => $s->sku,
                    'category'    => $s->category?->name,
                    'is_active'   => $s->is_active,
                    'price'       => $price,
                    'unit_cost'   => $s->service_cost === null ? null : $unitCost,
                    'unit_profit' => $price - $unitCost,
                    'unit_margin' => $price > 0 ? ($price - $unitCost) / $price * 100 : 0,
                    'qty'         => (int) ($row->qty ?? 0),
                    'orders'      => (int) ($row->orders ?? 0),
                    'revenue'     => $revenue,
                    'cost'        => $cost,
                    'profit'      => $revenue - $cost,
                    'margin'      => $revenue > 0 ? ($revenue - $cost) / $revenue * 100 : 0,
                ];
            })
            ->sortByDesc('revenue')->values();

        $totals = (object) [
            'revenue' => $services->sum('revenue'),
            'cost'    => $services->sum('cost'),
            'qty'     => $services->sum('qty'),
            'orders'  => (int) $lines()->whereIn('orders.status', self::EARNED)
                ->whereColumn('order_items.returned_quantity', '<', 'order_items.quantity')
                ->distinct()->count('orders.id'),
        ];
        $totals->profit = $totals->revenue - $totals->cost;
        $totals->margin = $totals->revenue > 0 ? $totals->profit / $totals->revenue * 100 : 0;

        // Unpaid service work (pending invoices): value of the service lines and how many invoices.
        $pending = $lines()->where('orders.status', 'pending')
            ->selectRaw("COALESCE(SUM($revenue),0) as value, COUNT(DISTINCT orders.id) as invoices")
            ->first();

        // Sales with no cost recorded anywhere: their profit is overstated.
        $missingCost = $lines()->whereIn('orders.status', self::EARNED)
            ->whereColumn('order_items.returned_quantity', '<', 'order_items.quantity')
            ->whereNull('order_items.unit_cost')->whereNull('products.service_cost')
            ->count();

        // Net profit for the business: gross profit from services and products,
        // less worker salaries paid in the period.
        $goods = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('product_batches', 'product_batches.id', '=', 'order_items.batch_id')
            ->where(fn ($q) => $q->whereNull('products.type')->orWhere('products.type', '!=', Product::TYPE_SERVICE))
            ->whereIn('orders.status', self::EARNED)
            ->whereBetween('orders.created_at', [$from, $to])
            ->selectRaw("COALESCE(SUM($revenue),0) as revenue,
                COALESCE(SUM(COALESCE(order_items.unit_cost, product_batches.cost_price, 0) * $netQty),0) as cost")
            ->first();

        $net = (object) [
            'service_profit' => $totals->profit,
            'product_revenue'=> (float) $goods->revenue,
            'product_profit' => (float) $goods->revenue - (float) $goods->cost,
            'salaries'       => SalaryPayment::totalBetween($from, $to),
        ];
        $net->gross  = $net->service_profit + $net->product_profit;
        $net->profit = $net->gross - $net->salaries;

        // Daily trend
        $daily = $lines()->whereIn('orders.status', self::EARNED)
            ->groupBy(DB::raw('DATE(orders.created_at)'))
            ->orderBy(DB::raw('DATE(orders.created_at)'))
            ->selectRaw("DATE(orders.created_at) as day, SUM($revenue) as revenue, SUM($cost) as cost")
            ->get()->keyBy('day');

        $trend = collect();
        for ($d = $from->copy()->startOfDay(); $d->lte($to) && $trend->count() < 366; $d->addDay()) {
            $row = $daily->get($d->toDateString());
            $rev = round((float) ($row->revenue ?? 0), 2);
            $cst = round((float) ($row->cost ?? 0), 2);
            $trend->push(['date' => $d->format('d M'), 'revenue' => $rev, 'cost' => $cst, 'profit' => round($rev - $cst, 2)]);
        }

        // Latest service sales
        $recent = $lines()->whereIn('orders.status', array_merge(self::EARNED, ['pending']))
            ->orderByDesc('orders.created_at')
            ->limit(10)
            ->get([
                'orders.id as order_id', 'orders.order_number', 'orders.customer_name', 'orders.status', 'orders.created_at',
                'order_items.product_name', 'order_items.quantity', 'order_items.returned_quantity', 'order_items.line_total',
                DB::raw("COALESCE(order_items.unit_cost, products.service_cost, 0) as unit_cost"),
            ]);

        return view('services.dashboard', [
            'from'        => $from,
            'to'          => $to,
            'services'    => $services,
            'totals'      => $totals,
            'pending'     => $pending,
            'missingCost' => $missingCost,
            'trend'       => $trend,
            'recent'      => $recent,
            'net'         => $net,
        ]);
    }
}
