<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Analytics Report — {{ $period }}</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e1b4b; padding: 24px; }
    h1 { font-size: 18px; color: #e3121b; margin-bottom: 4px; }
    .subtitle { font-size: 11px; color: #6b7280; margin-bottom: 24px; }
    h2 { font-size: 13px; color: #111111; margin: 18px 0 8px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    th { background: #e3121b; color: white; padding: 6px 8px; text-align: left; font-size: 10px; }
    td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; font-size: 10px; }
    tr:nth-child(even) td { background: #fef5f5; }
    .kpi-grid { display: flex; gap: 12px; margin-bottom: 20px; }
    .kpi { flex: 1; background: #fef5f5; border: 1px solid #f5c2c4; border-radius: 8px; padding: 10px; text-align: center; }
    .kpi-val { font-size: 16px; font-weight: bold; color: #e3121b; }
    .kpi-label { font-size: 9px; color: #6b7280; margin-top: 2px; }
    .footer { margin-top: 30px; font-size: 9px; color: #9ca3af; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 12px; }
</style>
</head>
<body>
<h1>{{ $settings['shop_name'] ?? 'My Shop' }} — Analytics Report</h1>
<p class="subtitle">Period: {{ $period }} · Generated: {{ now()->format('d M Y H:i') }}</p>

<div class="kpi-grid">
    <div class="kpi"><div class="kpi-val">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($summary['revenue'] ?? 0, 2) }}</div><div class="kpi-label">TOTAL REVENUE</div></div>
    <div class="kpi"><div class="kpi-val">{{ number_format($summary['orders'] ?? 0) }}</div><div class="kpi-label">TOTAL ORDERS</div></div>
    <div class="kpi"><div class="kpi-val">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($summary['avg_order'] ?? 0, 2) }}</div><div class="kpi-label">AVG ORDER</div></div>
    <div class="kpi"><div class="kpi-val">{{ number_format($summary['items'] ?? 0) }}</div><div class="kpi-label">ITEMS SOLD</div></div>
</div>

<h2>Daily Revenue</h2>
<table>
    <thead><tr><th>Date</th><th>Revenue</th><th>Orders</th></tr></thead>
    <tbody>
        @foreach($dailyData as $row)
        <tr>
            <td>{{ $row['date'] }}</td>
            <td>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($row['revenue'], 2) }}</td>
            <td>{{ $row['orders'] }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<h2>Top Products</h2>
<table>
    <thead><tr><th>#</th><th>Product</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
    <tbody>
        @foreach($topProducts as $i => $product)
        <tr>
            <td>{{ $i+1 }}</td>
            <td>{{ $product->product_name }}</td>
            <td>{{ $product->total_qty }}</td>
            <td>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($product->total_revenue, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<h2>Payment Methods</h2>
<table>
    <thead><tr><th>Method</th><th>Count</th><th>Total</th></tr></thead>
    <tbody>
        @foreach($paymentMethods as $pmt)
        <tr>
            <td>{{ ucfirst(str_replace('_',' ',$pmt->method)) }}</td>
            <td>{{ $pmt->count }}</td>
            <td>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($pmt->total, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="footer">{{ $settings['shop_name'] ?? 'My Shop' }} · Confidential Business Report · {{ now()->format('d M Y') }}</div>
</body>
</html>
