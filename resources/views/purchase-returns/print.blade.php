<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Debit Note — {{ $purchaseReturn->return_number }}</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:Arial,sans-serif; font-size:12px; color:#1a1a1a; background:#fff; padding:20px; }
        .header { text-align:center; border-bottom:2px solid #dc2626; padding-bottom:12px; margin-bottom:16px; }
        .shop-name { font-size:22px; font-weight:bold; }
        .doc-title { font-size:16px; font-weight:bold; color:#dc2626; margin:8px 0 2px; text-transform:uppercase; letter-spacing:2px; }
        .doc-number { font-size:26px; font-weight:bold; font-family:monospace; color:#dc2626; }
        .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:14px; }
        .info-block { border:1px solid #ddd; border-radius:6px; padding:10px; }
        .info-title { font-weight:bold; font-size:10px; text-transform:uppercase; color:#666; border-bottom:1px solid #eee; padding-bottom:4px; margin-bottom:6px; }
        .info-row { display:flex; justify-content:space-between; margin-bottom:3px; font-size:11px; }
        table { width:100%; border-collapse:collapse; margin:14px 0; }
        th { background:#fef2f2; text-align:left; padding:6px 8px; border:1px solid #ddd; font-size:10px; text-transform:uppercase; }
        td { padding:6px 8px; border:1px solid #ddd; font-size:11px; }
        .text-right { text-align:right; }
        .totals { border:2px solid #dc2626; border-radius:6px; padding:12px; max-width:280px; margin-left:auto; margin-bottom:16px; }
        .sig-area { display:grid; grid-template-columns:1fr 1fr; gap:40px; margin-top:30px; }
        .sig-box { border-top:1px solid #333; padding-top:6px; text-align:center; color:#666; font-size:10px; margin-top:40px; }
        .footer { text-align:center; color:#999; font-size:10px; margin-top:16px; border-top:1px solid #eee; padding-top:8px; }
        @media print { .no-print { display:none !important; } }
    </style>
</head>
<body>
    <div class="no-print" style="background:#dc2626;color:#fff;padding:10px 20px;margin:-20px -20px 20px;display:flex;align-items:center;gap:12px;">
        <button onclick="window.print()" style="background:#fff;color:#dc2626;border:none;padding:8px 20px;border-radius:6px;font-weight:bold;cursor:pointer;">🖨️ Print Debit Note</button>
        <a href="{{ route('purchase-returns.show', $purchaseReturn) }}" style="color:#fff;text-decoration:none;">← Back</a>
        <span style="margin-left:auto;opacity:0.8;">{{ $purchaseReturn->return_number }}</span>
    </div>

    <div class="header">
        <img src="{{ asset('images/rbl-logo-light.svg') }}" alt="" style="height:70px;width:auto;display:block;margin-bottom:6px;">
        <div class="shop-name">{{ $settings['shop_name'] ?? 'My Shop' }}</div>
        @if(!empty($settings['shop_address']))<div style="font-size:11px;color:#555;">{{ $settings['shop_address'] }}</div>@endif
        @if(!empty($settings['shop_phone']))<div style="font-size:11px;color:#555;">📞 {{ $settings['shop_phone'] }}</div>@endif
        <div class="doc-title">⚠️ Debit Note / Purchase Return</div>
        <div class="doc-number">{{ $purchaseReturn->return_number }}</div>
    </div>

    <div class="grid-2">
        <div class="info-block">
            <div class="info-title">📋 Return Details</div>
            <div class="info-row"><span>Return Date</span><span>{{ $purchaseReturn->return_date->format('d M Y') }}</span></div>
            <div class="info-row"><span>Reason</span><span>{{ $purchaseReturn->reason }}</span></div>
            @if($purchaseReturn->grn)<div class="info-row"><span>GRN Reference</span><span style="font-family:monospace">{{ $purchaseReturn->grn->grn_number }}</span></div>@endif
            <div class="info-row"><span>Status</span><span>{{ ucfirst($purchaseReturn->status) }}</span></div>
        </div>
        <div class="info-block">
            <div class="info-title">🏭 Supplier (To)</div>
            <div style="font-weight:bold;font-size:13px;margin-bottom:4px;">{{ $purchaseReturn->supplier->name }}</div>
            @if($purchaseReturn->supplier->phone)<div class="info-row"><span>Phone</span><span>{{ $purchaseReturn->supplier->phone }}</span></div>@endif
            @if($purchaseReturn->supplier->address)<div style="font-size:11px;color:#555;margin-top:4px;">{{ $purchaseReturn->supplier->address }}</div>@endif
        </div>
    </div>

    <table>
        <thead>
            <tr><th>#</th><th>Product</th><th>SKU</th><th class="text-right">Qty Returned</th><th class="text-right">Unit Cost</th><th class="text-right">Line Total</th><th>Reason</th></tr>
        </thead>
        <tbody>
            @foreach($purchaseReturn->items as $idx => $item)
            <tr>
                <td>{{ $idx+1 }}</td>
                <td><strong>{{ $item->product->name }}</strong></td>
                <td style="font-family:monospace">{{ $item->product->sku }}</td>
                <td class="text-right"><strong>{{ $item->qty_returned }}</strong></td>
                <td class="text-right">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->unit_cost,2) }}</td>
                <td class="text-right"><strong style="color:#dc2626;">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->line_total,2) }}</strong></td>
                <td>{{ $item->reason ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="info-row" style="font-weight:bold;font-size:14px;">
            <span>DEBIT NOTE TOTAL</span>
            <span style="color:#dc2626;">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($purchaseReturn->total,2) }}</span>
        </div>
        <div style="font-size:10px;color:#666;margin-top:4px;">Amount to be credited by supplier</div>
    </div>

    @if($purchaseReturn->notes)<div style="border:1px solid #ddd;border-radius:6px;padding:10px;margin-bottom:16px;"><strong style="font-size:10px;text-transform:uppercase;color:#666;">Notes</strong><p style="margin-top:4px;font-size:11px;">{{ $purchaseReturn->notes }}</p></div>@endif

    <div class="sig-area">
        <div><div class="sig-box">Prepared By</div></div>
        <div><div class="sig-box">Supplier Acknowledgement</div></div>
    </div>
    <div class="footer">{{ $settings['shop_name'] ?? 'My Shop' }} — Debit Note — {{ $purchaseReturn->return_number }} — Generated: {{ now()->format('d M Y H:i') }}</div>
    <script>window.onload = function() { window.print(); }</script>
</body>
</html>
