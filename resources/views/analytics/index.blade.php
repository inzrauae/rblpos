@extends('layouts.app')
@section('title','Analytics')
@section('page_title','📈 Analytics')
@section('page_subtitle','Sales reports & business insights')

@section('header_actions')
<div class="flex gap-2">
    <a href="{{ route('analytics.export.pdf') }}?{{ http_build_query(request()->query()) }}" class="btn-danger btn-sm">📄 PDF</a>
    <a href="{{ route('analytics.export.excel') }}?{{ http_build_query(request()->query()) }}" class="btn-success btn-sm">📊 Excel</a>
    <a href="{{ route('analytics.export.csv') }}?{{ http_build_query(request()->query()) }}" class="btn-outline btn-sm">📁 CSV</a>
</div>
@endsection

@section('content')
<div class="space-y-5">

    {{-- Date Range Filter --}}
    <div class="glass-card p-4">
        <form method="GET" class="flex flex-wrap gap-3 items-center">
            @foreach(['7'=>'7 Days','30'=>'30 Days','90'=>'90 Days','month'=>'This Month','year'=>'This Year'] as $val=>$label)
            <a href="{{ route('analytics.index', ['range'=>$val]) }}"
               class="{{ request('range',$defaultRange)===$val ? 'btn-crystal btn-sm' : 'btn-outline btn-sm' }}">
                {{ $label }}
            </a>
            @endforeach
            <div class="flex gap-2 ml-auto">
                <input type="date" name="from" value="{{ request('from') }}" class="input-crystal py-1.5 w-36">
                <input type="date" name="to" value="{{ request('to') }}" class="input-crystal py-1.5 w-36">
                <button type="submit" class="btn-crystal btn-sm">Apply</button>
            </div>
        </form>
    </div>

    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat-card">
            <div class="flex justify-between"><span style="font-size:12px;color:var(--text-muted);font-weight:600;">TOTAL REVENUE</span><span class="text-2xl">💰</span></div>
            <div class="text-2xl font-bold text-crystal-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($summary['revenue'] ?? 0, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="flex justify-between"><span style="font-size:12px;color:var(--text-muted);font-weight:600;">TOTAL ORDERS</span><span class="text-2xl">🛒</span></div>
            <div class="text-2xl font-bold" style="color:var(--text-primary)">{{ number_format($summary['orders'] ?? 0) }}</div>
        </div>
        <div class="stat-card">
            <div class="flex justify-between"><span style="font-size:12px;color:var(--text-muted);font-weight:600;">AVG ORDER VALUE</span><span class="text-2xl">📊</span></div>
            <div class="text-2xl font-bold text-emerald-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($summary['avg_order'] ?? 0, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="flex justify-between"><span style="font-size:12px;color:var(--text-muted);font-weight:600;">ITEMS SOLD</span><span class="text-2xl">📦</span></div>
            <div class="text-2xl font-bold text-cyan-600">{{ number_format($summary['items'] ?? 0) }}</div>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="chart-container lg:col-span-2">
            <h3 class="font-bold text-sm mb-4" style="color:var(--text-primary)">📈 Daily Revenue & Orders</h3>
            <canvas id="dailyChart" height="130"></canvas>
        </div>
        <div class="chart-container">
            <h3 class="font-bold text-sm mb-4" style="color:var(--text-primary)">💳 Payment Methods</h3>
            <canvas id="paymentChart" height="180"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- Top Products --}}
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-4" style="color:var(--text-primary)">🏆 Top Products</h3>
            @foreach($topProducts as $product)
            <div class="flex items-center gap-3 py-2 border-b last:border-0" style="border-color:var(--border)">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold text-crystal-600" style="background:rgb(var(--brand-500) / 0.1);">{{ $loop->iteration }}</div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-xs truncate" style="color:var(--text-primary)">{{ $product->product_name }}</p>
                    <p class="text-[10px]" style="color:var(--text-muted)">{{ $product->total_qty }} units sold</p>
                </div>
                <span class="font-bold text-sm text-crystal-600">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($product->total_revenue, 2) }}</span>
            </div>
            @endforeach
        </div>

        {{-- Category Revenue --}}
        <div class="glass-card p-5">
            <h3 class="font-bold text-sm mb-4" style="color:var(--text-primary)">📂 Revenue by Category</h3>
            <canvas id="categoryChart" height="200"></canvas>
        </div>
    </div>

    {{-- Customer Stats --}}
    <div class="glass-card p-5">
        <h3 class="font-bold text-sm mb-4" style="color:var(--text-primary)">👥 Customer Insights</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach([
                ['🆕','New Customers',$customerStats['new'] ?? 0, 'crystal'],
                ['🔄','Returning',$customerStats['returning'] ?? 0,'emerald'],
                ['💎','Avg Loyalty Pts',$customerStats['avg_loyalty'] ?? 0,'amber'],
                ['🏆','Top Tier',$customerStats['top_tier'] ?? 'None','cyan'],
            ] as [$icon,$label,$val,$color])
            <div class="text-center p-4 rounded-xl" style="background:rgb(var(--brand-500) / 0.05);">
                <div class="text-2xl mb-1">{{ $icon }}</div>
                <div class="text-xl font-bold text-{{ $color }}-600 dark:text-{{ $color }}-400">{{ $val }}</div>
                <div class="text-xs" style="color:var(--text-muted)">{{ $label }}</div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const isDark     = () => document.documentElement.classList.contains('dark');
const gridColor  = () => isDark() ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
const labelColor = () => isDark() ? '#a3a3a3' : '#64748b';

let __charts = [];
window.applyChartTheme = function () {
__charts.forEach(c => c.destroy());
__charts = [];
// Daily Revenue Chart
__charts.push(new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($chartDates) !!},
        datasets: [{
            label: 'Revenue', data: {!! json_encode($chartRevenue) !!},
            backgroundColor: themeColor('brand-600',0.75), borderColor: themeColor('brand-600'),
            borderWidth: 2, borderRadius: 6, yAxisID: 'y',
        },{
            label: 'Orders', data: {!! json_encode($chartOrders) !!}, type: 'line',
            borderColor: themeColor('accent'), backgroundColor: themeColor('accent',0.12),
            borderWidth: 2, tension: 0.4, yAxisID: 'y1', fill: true,
        }]
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { labels: { color: labelColor(), font: { size: 11 } } } },
        scales: {
            x: { grid: { color: gridColor() }, ticks: { color: labelColor(), maxTicksLimit: 10 } },
            y: { grid: { color: gridColor() }, ticks: { color: labelColor(), callback: v => '{{ $settings['currency_symbol'] ?? 'Rs.' }}'+v }, position: 'left' },
            y1: { grid: { display: false }, ticks: { color: labelColor() }, position: 'right' },
        }
    }
}));

// Payment Methods Donut
const pmtData = {!! json_encode($paymentMethods) !!};
__charts.push(new Chart(document.getElementById('paymentChart'), {
    type: 'doughnut',
    data: {
        labels: pmtData.map(p => p.method),
        datasets: [{ data: pmtData.map(p => p.total),
            backgroundColor: [themeColor('brand-600'),themeColor('accent'),themeColor('warning'),themeColor('info')],
            borderWidth: 2, borderColor: isDark() ? '#141414' : '#fff' }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom', labels: { color: labelColor(), font: { size: 11 } } } }
    }
}));

// Category Bar Chart
const catData = {!! json_encode($categoryRevenue) !!};
__charts.push(new Chart(document.getElementById('categoryChart'), {
    type: 'bar',
    data: {
        labels: catData.map(c => c.name),
        datasets: [{ label: 'Revenue', data: catData.map(c => c.revenue),
            backgroundColor: [themeColor('brand-600'),themeColor('accent'),themeColor('warning'),themeColor('info'),themeColor('brand-300'),themeColor('brand-800')],
            borderRadius: 6 }]
    },
    options: {
        indexAxis: 'y', responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridColor() }, ticks: { color: labelColor() } },
            y: { grid: { display: false }, ticks: { color: labelColor() } }
        }
    }
}));
};
window.applyChartTheme();
</script>
@endpush
