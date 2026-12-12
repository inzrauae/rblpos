@extends('layouts.app')
@section('title','Services Dashboard')
@section('page_title','🛠️ Services Dashboard')
@section('page_subtitle', 'Revenue, cost and profit of services · '.$from->format('d M Y').' – '.$to->format('d M Y'))

@section('header_actions')
<a href="{{ route('products.index', ['type' => 'service']) }}" class="btn-outline">Manage Services</a>
<a href="{{ route('salaries.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn-outline">👷 Salaries</a>
<a href="{{ route('products.create', ['type' => 'service']) }}" class="btn-crystal">+ New Service</a>
@endsection

@php
    $cur = $settings['currency_symbol'] ?? 'Rs.';
    $m = fn($v) => $cur.number_format($v, 2);
@endphp

@section('content')
<div class="space-y-5">

    {{-- Date range --}}
    <form method="GET" class="glass-card p-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">From</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="input-crystal py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1" style="color:var(--text-muted)">To</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="input-crystal py-2">
        </div>
        <button class="btn-crystal">Apply</button>
        <div class="flex flex-wrap gap-2 ml-auto text-xs">
            <a class="btn-outline btn-sm" href="{{ route('services.dashboard', ['from' => now()->toDateString(), 'to' => now()->toDateString()]) }}">Today</a>
            <a class="btn-outline btn-sm" href="{{ route('services.dashboard') }}">This month</a>
            <a class="btn-outline btn-sm" href="{{ route('services.dashboard', ['from' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to' => now()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Last month</a>
            <a class="btn-outline btn-sm" href="{{ route('services.dashboard', ['from' => now()->startOfYear()->toDateString(), 'to' => now()->toDateString()]) }}">This year</a>
        </div>
    </form>

    @if($errors->any())
    <div class="glass-card p-3 text-sm text-rose-500">{{ $errors->first() }}</div>
    @endif

    {{-- KPI cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        <div class="stat-card border-iridescent">
            <span style="color:var(--text-muted);font-size:12px;font-weight:600;">SERVICE REVENUE</span>
            <div class="text-2xl font-bold text-crystal-600 dark:text-crystal-400">{{ $m($totals->revenue) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">Selling value, after discounts &amp; returns</div>
        </div>
        <div class="stat-card">
            <span style="color:var(--text-muted);font-size:12px;font-weight:600;">SERVICE COST</span>
            <div class="text-2xl font-bold" style="color:var(--text-primary)">{{ $m($totals->cost) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">Your cost to deliver</div>
        </div>
        <div class="stat-card">
            <span style="color:var(--text-muted);font-size:12px;font-weight:600;">GROSS PROFIT</span>
            <div class="text-2xl font-bold {{ $totals->profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $m($totals->profit) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">Revenue − cost</div>
        </div>
        <div class="stat-card">
            <span style="color:var(--text-muted);font-size:12px;font-weight:600;">PROFIT MARGIN</span>
            <div class="text-2xl font-bold {{ $totals->margin >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ number_format($totals->margin, 1) }}%</div>
            <div class="text-xs" style="color:var(--text-muted)">Profit ÷ revenue</div>
        </div>
        <div class="stat-card">
            <span style="color:var(--text-muted);font-size:12px;font-weight:600;">SERVICES SOLD</span>
            <div class="text-2xl font-bold" style="color:var(--text-primary)">{{ number_format($totals->qty) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">on {{ $totals->orders }} {{ Str::plural('invoice', $totals->orders) }}</div>
        </div>
        <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="stat-card hover:opacity-90 transition block">
            <span style="color:var(--text-muted);font-size:12px;font-weight:600;">UNPAID (PENDING)</span>
            <div class="text-2xl font-bold text-amber-600">{{ $m($pending->value ?? 0) }}</div>
            <div class="text-xs" style="color:var(--text-muted)">{{ (int) ($pending->invoices ?? 0) }} pending {{ Str::plural('invoice', (int) ($pending->invoices ?? 0)) }} · not in profit yet</div>
        </a>
    </div>

    {{-- Net profit after salaries --}}
    <div class="glass-card p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">🧮 Net profit (after salaries)</h3>
            <a href="{{ route('salaries.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn-outline btn-sm">+ Record salary</a>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 items-center text-center">
            <div>
                <div class="text-xs font-semibold" style="color:var(--text-muted)">SERVICES PROFIT</div>
                <div class="text-lg font-bold {{ $net->service_profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $m($net->service_profit) }}</div>
            </div>
            <div>
                <div class="text-xs font-semibold" style="color:var(--text-muted)">+ PRODUCTS PROFIT</div>
                <div class="text-lg font-bold {{ $net->product_profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $m($net->product_profit) }}</div>
            </div>
            <div>
                <div class="text-xs font-semibold" style="color:var(--text-muted)">= GROSS PROFIT</div>
                <div class="text-lg font-bold" style="color:var(--text-primary)">{{ $m($net->gross) }}</div>
            </div>
            <div>
                <div class="text-xs font-semibold" style="color:var(--text-muted)">− SALARIES</div>
                <div class="text-lg font-bold text-rose-500">{{ $m($net->salaries) }}</div>
            </div>
            <div class="rounded-xl p-2" style="background:rgb(var(--brand-500) / 0.06);border:1px solid var(--border)">
                <div class="text-xs font-semibold" style="color:var(--text-muted)">= NET PROFIT</div>
                <div class="text-2xl font-bold {{ $net->profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $m($net->profit) }}</div>
            </div>
        </div>
    </div>

    @if($missingCost > 0)
    <div class="glass-card p-3 text-sm text-amber-600">
        ⚠️ {{ $missingCost }} service {{ Str::plural('sale', $missingCost) }} in this period {{ $missingCost === 1 ? 'has' : 'have' }} no cost entered, so profit is shown higher than it really is.
        Add a <strong>Cost to You</strong> on each service (Services → Edit).
    </div>
    @endif

    {{-- Trend chart --}}
    <div class="glass-card p-5">
        <h3 class="font-bold text-sm mb-3" style="color:var(--text-primary)">📈 Daily revenue, cost &amp; profit</h3>
        <div style="height:280px;"><canvas id="serviceTrend"></canvas></div>
    </div>

    {{-- Per-service table --}}
    <div class="glass-card overflow-hidden">
        <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color:var(--border)">
            <h3 class="font-bold text-sm" style="color:var(--text-primary)">🧾 Profit by service</h3>
            <span class="text-xs" style="color:var(--text-muted)">Price &amp; cost columns are the current list values; totals use the cost at the time of each sale.</span>
        </div>
        <div class="overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Service</th>
                    <th class="text-right">Selling price</th>
                    <th class="text-right">Cost</th>
                    <th class="text-right">Profit / unit</th>
                    <th class="text-right">Sold</th>
                    <th class="text-right">Revenue</th>
                    <th class="text-right">Total cost</th>
                    <th class="text-right">Profit</th>
                    <th class="text-right">Margin</th>
                </tr>
            </thead>
            <tbody>
            @forelse($services as $s)
                <tr>
                    <td>
                        <a href="{{ route('products.edit', $s->id) }}" class="font-semibold text-sm hover:underline">{{ $s->name }}</a>
                        @unless($s->is_active)<span class="badge badge-gray ml-1">Inactive</span>@endunless
                        <p class="text-xs" style="color:var(--text-muted)">{{ $s->sku }}{{ $s->category ? ' · '.$s->category : '' }}</p>
                    </td>
                    <td class="text-right">{{ $m($s->price) }}</td>
                    <td class="text-right">
                        @if($s->unit_cost === null)
                            <a href="{{ route('products.edit', $s->id) }}" class="badge badge-warning">Set cost</a>
                        @else
                            {{ $m($s->unit_cost) }}
                        @endif
                    </td>
                    <td class="text-right {{ $s->unit_profit >= 0 ? '' : 'text-rose-500' }}">
                        @if($s->unit_cost === null)
                            <span style="color:var(--text-muted)">—</span>
                        @else
                            {{ $m($s->unit_profit) }}
                            <span class="text-xs" style="color:var(--text-muted)">({{ number_format($s->unit_margin, 0) }}%)</span>
                        @endif
                    </td>
                    <td class="text-right">{{ $s->qty }}</td>
                    <td class="text-right font-semibold">{{ $m($s->revenue) }}</td>
                    <td class="text-right">{{ $m($s->cost) }}</td>
                    <td class="text-right font-bold {{ $s->profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $m($s->profit) }}</td>
                    <td class="text-right">{{ $s->revenue > 0 ? number_format($s->margin, 1).'%' : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center py-8" style="color:var(--text-muted)">No services yet. <a href="{{ route('products.create', ['type' => 'service']) }}" class="underline">Add your first service</a>.</td></tr>
            @endforelse
            </tbody>
            @if($services->isNotEmpty())
            <tfoot>
                <tr class="font-bold">
                    <td colspan="4">Total</td>
                    <td class="text-right">{{ $totals->qty }}</td>
                    <td class="text-right">{{ $m($totals->revenue) }}</td>
                    <td class="text-right">{{ $m($totals->cost) }}</td>
                    <td class="text-right {{ $totals->profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $m($totals->profit) }}</td>
                    <td class="text-right">{{ $totals->revenue > 0 ? number_format($totals->margin, 1).'%' : '—' }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
        </div>
    </div>

    {{-- Recent service sales --}}
    <div class="glass-card overflow-hidden">
        <div class="px-5 py-4 border-b" style="border-color:var(--border)"><h3 class="font-bold text-sm" style="color:var(--text-primary)">🕒 Latest service sales</h3></div>
        <div class="overflow-x-auto">
        <table class="data-table">
            <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Service</th><th class="text-right">Qty</th><th class="text-right">Amount</th><th class="text-right">Profit</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($recent as $r)
                @php
                    $net = max(0, $r->quantity - $r->returned_quantity);
                    $amount = $r->quantity > 0 ? $r->line_total * $net / $r->quantity : 0;
                    $profit = $amount - $r->unit_cost * $net;
                @endphp
                <tr>
                    <td><a href="{{ route('orders.show', $r->order_id) }}" class="font-mono font-bold text-xs hover:underline">{{ $r->order_number }}</a></td>
                    <td class="text-xs">{{ \Illuminate\Support\Carbon::parse($r->created_at)->format('d M Y H:i') }}</td>
                    <td class="text-sm">{{ $r->customer_name ?: 'Walk-in' }}</td>
                    <td class="text-sm">{{ $r->product_name }}</td>
                    <td class="text-right">{{ $net }}@if($r->returned_quantity > 0)<span class="text-xs" style="color:var(--text-muted)"> ({{ $r->returned_quantity }} returned)</span>@endif</td>
                    <td class="text-right">{{ $m($amount) }}</td>
                    <td class="text-right {{ $profit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500' }}">{{ $m($profit) }}</td>
                    <td>
                        @if($r->status === 'pending')<span class="badge badge-warning">⏳ Pending</span>
                        @elseif($r->status === 'partial_refund')<span class="badge badge-warning">Partial refund</span>
                        @else<span class="badge badge-success">Paid</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center py-8" style="color:var(--text-muted)">No service sales in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
const isDark = () => document.documentElement.classList.contains('dark');
const gridColor  = () => isDark() ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
const labelColor = () => isDark() ? '#a3a3a3' : '#64748b';
const trend = @json($trend);
const cur = @json($cur);
let chart;
window.applyChartTheme = function () {
    if (chart) chart.destroy();
    chart = new Chart(document.getElementById('serviceTrend'), {
        type: 'bar',
        data: {
            labels: trend.map(t => t.date),
            datasets: [
                { label: 'Revenue', data: trend.map(t => t.revenue), backgroundColor: themeColor('brand-600', 0.75), borderRadius: 6 },
                { label: 'Cost',    data: trend.map(t => t.cost),    backgroundColor: themeColor('brand-300', 0.6),  borderRadius: 6 },
                { label: 'Profit',  data: trend.map(t => t.profit),  type: 'line', borderColor: themeColor('accent'), backgroundColor: themeColor('accent', 0.15),
                  borderWidth: 2.5, pointRadius: 3, pointBackgroundColor: themeColor('accent'), tension: 0.35, fill: true },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { labels: { color: labelColor() } },
                tooltip: { callbacks: { label: c => c.dataset.label + ': ' + cur + Number(c.raw).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) } },
            },
            scales: {
                x: { grid: { color: gridColor() }, ticks: { color: labelColor() } },
                y: { grid: { color: gridColor() }, ticks: { color: labelColor(), callback: v => cur + Number(v).toLocaleString() } },
            }
        }
    });
};
window.applyChartTheme();
})();
</script>
@endpush
