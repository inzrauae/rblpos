<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Order — {{ $purchaseOrder->po_number }}</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; color: #1a1a1a; background: #fff; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #b80d15; padding-bottom: 12px; margin-bottom: 16px; }
        .shop-name { font-size: 22px; font-weight: bold; }
        .doc-title { font-size: 16px; font-weight: bold; color: #b80d15; margin: 8px 0 2px; text-transform: uppercase; letter-spacing: 2px; }
        .po-number { font-size: 26px; font-weight: bold; font-family: monospace; color: #b80d15; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 14px; }
        .info-block { border: 1px solid #ddd; border-radius: 6px; padding: 10px; }
        .info-title { font-weight: bold; font-size: 10px; text-transform: uppercase; color: #666; border-bottom: 1px solid #eee; padding-bottom: 4px; margin-bottom: 6px; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 3px; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin: 14px 0; }
        th { background: #f3f4f6; text-align: left; padding: 6px 8px; border: 1px solid #ddd; font-size: 10px; text-transform: uppercase; }
        td { padding: 6px 8px; border: 1px solid #ddd; font-size: 11px; }
        .text-right { text-align: right; }
        .totals { border: 2px solid #b80d15; border-radius: 6px; padding: 12px; margin-bottom: 16px; max-width: 280px; margin-left: auto; }
        .sig-area { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 30px; }
        .sig-box { border-top: 1px solid #333; padding-top: 6px; text-align: center; color: #666; font-size: 10px; margin-top: 40px; }
        .footer { text-align: center; color: #999; font-size: 10px; margin-top: 16px; border-top: 1px solid #eee; padding-top: 8px; }
        .status-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; background: #e0e7ff; color: #b80d15; font-size: 11px; font-weight: bold; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div class="no-print" style="background:#b80d15;color:#fff;padding:10px 20px;margin:-20px -20px 20px;display:flex;align-items:center;gap:12px;">
        <button onclick="window.print()" style="background:#fff;color:#b80d15;border:none;padding:8px 20px;border-radius:6px;font-weight:bold;cursor:pointer;">🖨️ Print Purchase Order</button>
        <a href="{{ route('purchase-orders.show', $purchaseOrder) }}" style="color:#fff;text-decoration:none;font-size:13px;">← Back</a>
        <span style="margin-left:auto;opacity:0.8;">{{ $purchaseOrder->po_number }}</span>
    </div>

    <div class="header">
        <img src="{{ asset('images/rbl-logo-light.svg') }}" alt="" style="height:70px;width:auto;display:block;margin-bottom:6px;">
        <div class="shop-name">{{ $settings['shop_name'] ?? 'My Shop' }}</div>
        @if(!empty($settings['shop_address']))<div style="font-size:11px;color:#555;">{{ $settings['shop_address'] }}</div>@endif
        @if(!empty($settings['shop_phone']))<div style="font-size:11px;color:#555;">📞 {{ $settings['shop_phone'] }}</div>@endif
        <div class="doc-title">Purchase Order</div>
        <div class="po-number">{{ $purchaseOrder->po_number }}</div>
        <div style="margin-top:4px;"><span class="status-badge">{{ ucfirst($purchaseOrder->status) }}</span></div>
    </div>

    <div class="grid-2">
        <div class="info-block">
            <div class="info-title">📋 Order Details</div>
            <div class="info-row"><span>Order Date</span><span>{{ $purchaseOrder->order_date->format('d M Y') }}</span></div>
            @if($purchaseOrder->expected_date)<div class="info-row"><span>Expected By</span><span>{{ $purchaseOrder->expected_date->format('d M Y') }}</span></div>@endif
            <div class="info-row"><span>Created By</span><span>{{ $purchaseOrder->created_by ?? '—' }}</span></div>
        </div>
        <div class="info-block">
            <div class="info-title">🏭 Supplier</div>
            <div style="font-weight:bold;font-size:13px;margin-bottom:4px;">{{ $purchaseOrder->supplier->name }}</div>
            @if($purchaseOrder->supplier->contact_person)<div class="info-row"><span>Contact</span><span>{{ $purchaseOrder->supplier->contact_person }}</span></div>@endif
            @if($purchaseOrder->supplier->phone)<div class="info-row"><span>Phone</span><span>{{ $purchaseOrder->supplier->phone }}</span></div>@endif
            @if($purchaseOrder->supplier->address)<div style="font-size:11px;color:#555;margin-top:4px;">{{ $purchaseOrder->supplier->address }}</div>@endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th><th>Product</th><th>SKU</th>
                <th class="text-right">Qty Ordered</th>
                <th class="text-right">Unit Cost</th>
                <th class="text-right">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchaseOrder->items as $idx => $item)
            <tr>
                <td>{{ $idx+1 }}</td>
                <td><strong>{{ $item->product->name }}</strong></td>
                <td style="font-family:monospace">{{ $item->product->sku }}</td>
                <td class="text-right">{{ $item->qty_ordered }}</td>
                <td class="text-right">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->unit_cost, 2) }}</td>
                <td class="text-right"><strong>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->line_total, 2) }}</strong></td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="info-row"><span>Subtotal</span><span>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($purchaseOrder->subtotal, 2) }}</span></div>
        @if($purchaseOrder->shipping_cost > 0)
        <div class="info-row"><span>Shipping</span><span>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($purchaseOrder->shipping_cost, 2) }}</span></div>
        @endif
        <div class="info-row" style="font-weight:bold;font-size:14px;border-top:1px solid #c7d2fe;padding-top:6px;margin-top:4px;">
            <span>TOTAL</span>
            <span style="color:#b80d15;">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($purchaseOrder->total, 2) }}</span>
        </div>
    </div>

    @if($purchaseOrder->notes)<div style="border:1px solid #ddd;border-radius:6px;padding:10px;margin-bottom:16px;"><strong style="font-size:10px;text-transform:uppercase;color:#666;">Notes / Terms</strong><p style="margin-top:4px;font-size:11px;">{{ $purchaseOrder->notes }}</p></div>@endif

    <div class="sig-area">
        <div><div class="sig-box">Prepared By</div></div>
        <div><div class="sig-box">Approved By</div></div>
    </div>

    <div class="footer">{{ $settings['shop_name'] ?? 'My Shop' }} — Purchase Order — Generated: {{ now()->format('d M Y H:i') }}</div>

    <script>window.onload = function() { window.print(); }</script>
</body>
</html>
