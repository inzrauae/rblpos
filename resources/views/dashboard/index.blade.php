@extends('layouts.app')
@section('title','Dashboard')
@section('page_title','📊 Dashboard')
@section('page_subtitle','Business Overview — Today & Trends')

@section('content')
<div class="space-y-5 animate-fade-in">

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat-card border-iridescent">
            <div class="flex items-center justify-between">
                <span style="color:var(--text-muted);font-size:12px;font-weight:600;">TODAY REVENUE</span>
                <span class="text-2xl">💰</span>
            </div>
            <div class="text-2xl font-bold text-crystal-600 dark:text-crystal-400">
                {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($todayRevenue, 2) }}
            </div>
            @php $diff = $todayRevenue - $yesterdayRevenue; @endphp
            <div class="text-xs {{ $diff >= 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                {{ $diff >= 0 ? '📈 +' : '📉 ' }}{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format(abs($diff), 2) }} vs yesterday
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between">
                <span style="color:var(--text-muted);font-size:12px;font-weight:600;">TODAY ORDERS</span>
                <span class="text-2xl">🛒</span>
            </div>
            <div class="text-2xl font-bold" style="color:var(--text-primary)">{{ $todayOrders }}</div>
            <div class="text-xs" style="color:var(--text-muted)">
                Avg: {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ $todayOrders > 0 ? number_format($todayRevenue / $todayOrders, 2) : '0.00' }}
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between">
                <span style="color:var(--text-muted);font-size:12px;font-weight:600;">MONTH REVENUE</span>
                <span class="text-2xl">📅</span>
            </div>
            <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($monthRevenue, 2) }}
            </div>
            <div class="text-xs" style="color:var(--text-muted)">{{ now()->format('F Y') }}</div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between">
                <span style="color:var(--text-muted);font-size:12px;font-weight:600;">CUSTOMERS</span>
                <span class="text-2xl">👥</span>
            </div>
            <div class="text-2xl font-bold" style="color:var(--text-primary)">{{ number_format($totalCustomers) }}</div>
            <div class="text-xs text-emerald-500">+{{ $newCustomers }} new today</div>
        </div>
    </div>

    {{-- Products vs Services (this month) --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <a href="{{ route('products.index', ['type' => 'product']) }}" class="stat-card hover:opacity-90 transition block">
            <div class="flex items-center justify-between">
                <span style="color:var(--text-muted);font-size:12px;font-weight:600;">PRODUCT SALES</span>
                <span class="text-2xl">📦</span>
            </div>
            <div class="text-2xl font-bold text-crystal-600 dark:text-crystal-400">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($productSales, 2) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">{{ now()->format('F Y') }}</div>
        </a>
        <a href="{{ route('products.index', ['type' => 'product']) }}" class="stat-card hover:opacity-90 transition block">
            <div class="flex items-center justify-between">
                <span style="color:var(--text-muted);font-size:12px;font-weight:600;">PRODUCT UNITS SOLD</span>
                <span class="text-2xl">🛍️</span>
            </div>
            <div class="text-2xl font-bold" style="color:var(--text-primary)">{{ number_format($productQty) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">this month</div>
        </a>
        <a href="{{ route('products.index', ['type' => 'service']) }}" class="stat-card hover:opacity-90 transition block">
            <div class="flex items-center justify-between">
                <span style="color:var(--text-muted);font-size:12px;font-weight:600;">SERVICE SALES</span>
                <span class="text-2xl">🛠️</span>
            </div>
            <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($serviceSales, 2) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">{{ now()->format('F Y') }}</div>
        </a>
        <a href="{{ route('products.index', ['type' => 'service']) }}" class="stat-card hover:opacity-90 transition block">
            <div class="flex items-center justify-between">
                <span style="color:var(--text-muted);font-size:12px;font-weight:600;">SERVICES DONE</span>
                <span class="text-2xl">✅</span>
            </div>
            <div class="text-2xl font-bold" style="color:var(--text-primary)">{{ number_format($serviceQty) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">{{ $activeServices }} active services offered</div>
        </a>
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Revenue Chart (last 7 days) --}}
        <div class="chart-container lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">📈 Revenue — Last 7 Days</h3>
            </div>
            <canvas id="revenueChart" height="120"></canvas>
        </div>

        {{-- Alerts --}}
        <div class="glass-card p-5 flex flex-col gap-3">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">⚠️ Stock Alerts</h3>
            @if($outOfStock > 0)
            <a href="{{ route('inventory.index') }}" class="flex items-center gap-3 p-3 rounded-xl transition-colors hover:opacity-80"
               style="background:rgb(var(--danger) / 0.08);border:1px solid rgb(var(--danger) / 0.2);">
                <span class="text-2xl">❌</span>
                <div>
                    <p class="font-bold text-rose-600 text-sm">{{ $outOfStock }} Out of Stock</p>
                    <p class="text-xs" style="color:var(--text-muted)">Needs restocking immediately</p>
                </div>
            </a>
            @endif
            @foreach($lowStockProducts as $product)
            <a href="{{ route('inventory.index') }}" class="flex items-center gap-3 p-2.5 rounded-xl hover:opacity-80"
               style="background:rgb(var(--warning) / 0.08);border:1px solid rgb(var(--warning) / 0.2);">
                <span class="text-xl">⚠️</span>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-xs truncate" style="color:var(--text-primary)">{{ $product->name }}</p>
                    <p class="text-[10px] text-amber-600">{{ $product->total_stock }} left (min: {{ $product->low_stock_threshold }})</p>
                </div>
            </a>
            @endforeach
            @if($outOfStock === 0 && $lowStockProducts->isEmpty())
            <div class="flex flex-col items-center justify-center py-6 gap-2">
                <span class="text-3xl">✅</span>
                <p class="text-xs" style="color:var(--text-muted)">All stock levels are healthy!</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Bottom Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        {{-- Top Products --}}
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-4" style="color:var(--text-primary)">🏆 Top Products This Month</h3>
            @forelse($topProducts as $product)
            <div class="flex items-center gap-3 py-2 border-b last:border-0" style="border-color:var(--border)">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-sm font-bold text-crystal-600"
                     style="background:rgb(var(--brand-500) / 0.1);">
                    {{ $loop->iteration }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-xs truncate" style="color:var(--text-primary)">{{ $product->product_name }}</p>
                    <p class="text-[10px]" style="color:var(--text-muted)">{{ $product->total_qty }} sold</p>
                </div>
                <span class="font-bold text-sm text-crystal-600 dark:text-crystal-400">
                    {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($product->total_revenue, 2) }}
                </span>
            </div>
            @empty
            <p class="text-sm text-center py-6" style="color:var(--text-muted)">No sales this month yet.</p>
            @endforelse
        </div>

        {{-- Recent Orders --}}
        <div class="glass-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-sm" style="color:var(--text-primary)">🕐 Recent Orders</h3>
                <a href="{{ route('orders.index') }}" class="text-xs text-crystal-600 hover:underline">View All →</a>
            </div>
            <div class="space-y-2">
                @forelse($recentOrders->take(6) as $order)
                <a href="{{ route('orders.show', $order) }}" class="flex items-center gap-3 p-3 rounded-xl hover:opacity-80 transition"
                   style="background:rgb(var(--brand-500) / 0.04);border:1px solid var(--border);">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-sm flex-shrink-0"
                         style="background:rgb(var(--brand-500) / 0.1);">
                        🧾
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-xs" style="color:var(--text-primary)">{{ $order->order_number }}</p>
                        <p class="text-[10px]" style="color:var(--text-muted)">{{ $order->customer_name ?? 'Walk-in' }} · {{ $order->created_at->diffForHumans() }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold text-sm text-crystal-600 dark:text-crystal-400">
                            {{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($order->total, 2) }}
                        </p>
                        {!! $order->status_badge !!}
                    </div>
                </a>
                @empty
                <p class="text-sm text-center py-6" style="color:var(--text-muted)">No orders yet today.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <a href="{{ route('pos.index') }}" class="btn-crystal btn-lg justify-center">🛒 New Sale</a>
        <a href="{{ route('orders.index') }}" class="btn-outline btn-lg justify-center">🧾 Invoices</a>
        <a href="{{ route('products.create') }}" class="btn-outline btn-lg justify-center">➕ Add Product / Service</a>
        <a href="{{ route('returns.create') }}" class="btn-outline btn-lg justify-center">🔄 Process Return</a>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const isDark = () => document.documentElement.classList.contains('dark');
const gridColor  = () => isDark() ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
const labelColor = () => isDark() ? '#a3a3a3' : '#64748b';

let __charts = [];
window.applyChartTheme = function () {
__charts.forEach(c => c.destroy());
__charts = [];
const labels   = {!! json_encode($last7Days->pluck('date')) !!};
const revenues = {!! json_encode($last7Days->pluck('revenue')) !!};
const orders   = {!! json_encode($last7Days->pluck('orders')) !!};

const ctx = document.getElementById('revenueChart');
__charts.push(new Chart(ctx, {
    type: 'bar',
    data: {
        labels,
        datasets: [{
            label: 'Revenue',
            data: revenues,
            backgroundColor: themeColor('brand-600',0.75),
            borderColor: themeColor('brand-600'),
            borderWidth: 2,
            borderRadius: 8,
            yAxisID: 'y',
        },{
            label: 'Orders',
            data: orders,
            type: 'line',
            borderColor: themeColor('accent'),
            backgroundColor: themeColor('accent',0.15),
            borderWidth: 2.5,
            pointRadius: 4,
            pointBackgroundColor: themeColor('accent'),
            tension: 0.4,
            yAxisID: 'y1',
            fill: true,
        }]
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { labels: { color: labelColor(), font: { size: 12 } } },
        },
        scales: {
            x: { grid: { color: gridColor() }, ticks: { color: labelColor() } },
            y: { grid: { color: gridColor() }, ticks: { color: labelColor(), callback: v => '{{ $settings['currency_symbol'] ?? 'Rs.' }}'+v.toFixed(0) }, position:'left' },
            y1: { grid: { display:false }, ticks: { color: labelColor() }, position:'right' },
        }
    }
}));
};
window.applyChartTheme();
</script>
@endpush
