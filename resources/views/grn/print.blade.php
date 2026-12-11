<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>GRN — {{ $grn->grn_number }}</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:Arial,sans-serif; font-size:12px; color:#1a1a1a; background:#fff; padding:20px; }
        .header { text-align:center; border-bottom:2px solid #059669; padding-bottom:12px; margin-bottom:16px; }
        .shop-name { font-size:22px; font-weight:bold; }
        .doc-title { font-size:16px; font-weight:bold; color:#059669; margin:8px 0 2px; text-transform:uppercase; letter-spacing:2px; }
        .grn-number { font-size:26px; font-weight:bold; font-family:monospace; color:#059669; }
        .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:14px; }
        .info-block { border:1px solid #ddd; border-radius:6px; padding:10px; }
        .info-title { font-weight:bold; font-size:10px; text-transform:uppercase; color:#666; border-bottom:1px solid #eee; padding-bottom:4px; margin-bottom:6px; }
        .info-row { display:flex; justify-content:space-between; margin-bottom:3px; font-size:11px; }
        table { width:100%; border-collapse:collapse; margin:14px 0; }
        th { background:#f0fdf4; text-align:left; padding:6px 8px; border:1px solid #ddd; font-size:10px; text-transform:uppercase; }
        td { padding:6px 8px; border:1px solid #ddd; font-size:11px; }
        .text-right { text-align:right; }
        .totals { border:2px solid #059669; border-radius:6px; padding:12px; max-width:280px; margin-left:auto; margin-bottom:16px; }
        .sig-area { display:grid; grid-template-columns:1fr 1fr; gap:40px; margin-top:30px; }
        .sig-box { border-top:1px solid #333; padding-top:6px; text-align:center; color:#666; font-size:10px; margin-top:40px; }
        .footer { text-align:center; color:#999; font-size:10px; margin-top:16px; border-top:1px solid #eee; padding-top:8px; }
        @media print { .no-print { display:none !important; } }
    </style>
</head>
<body>
    <div class="no-print" style="background:#059669;color:#fff;padding:10px 20px;margin:-20px -20px 20px;display:flex;align-items:center;gap:12px;">
        <button onclick="window.print()" style="background:#fff;color:#059669;border:none;padding:8px 20px;border-radius:6px;font-weight:bold;cursor:pointer;">🖨️ Print GRN</button>
        <a href="{{ route('grn.show', $grn) }}" style="color:#fff;text-decoration:none;">← Back</a>
        <span style="margin-left:auto;opacity:0.8;">{{ $grn->grn_number }}</span>
    </div>

    <div class="header">
        <img src="{{ asset('images/rbl-logo-light.svg') }}" alt="" style="height:70px;width:auto;display:block;margin-bottom:6px;">
        <div class="shop-name">{{ $settings['shop_name'] ?? 'My Shop' }}</div>
        @if(!empty($settings['shop_address']))<div style="font-size:11px;color:#555;">{{ $settings['shop_address'] }}</div>@endif
        @if(!empty($settings['shop_phone']))<div style="font-size:11px;color:#555;">📞 {{ $settings['shop_phone'] }}</div>@endif
        <div class="doc-title">Goods Received Note</div>
        <div class="grn-number">{{ $grn->grn_number }}</div>
    </div>

    <div class="grid-2">
        <div class="info-block">
            <div class="info-title">📥 GRN Details</div>
            <div class="info-row"><span>Received Date</span><span>{{ $grn->received_date->format('d M Y') }}</span></div>
            @if($grn->invoice_number)<div class="info-row"><span>Invoice #</span><span style="font-family:monospace">{{ $grn->invoice_number }}</span></div>@endif
            @if($grn->purchaseOrder)<div class="info-row"><span>PO Reference</span><span style="font-family:monospace">{{ $grn->purchaseOrder->po_number }}</span></div>@endif
            <div class="info-row"><span>Received By</span><span>{{ $grn->received_by ?? '—' }}</span></div>
        </div>
        <div class="info-block">
            <div class="info-title">🏭 Supplier</div>
            <div style="font-weight:bold;font-size:13px;margin-bottom:4px;">{{ $grn->supplier->name }}</div>
            @if($grn->supplier->phone)<div class="info-row"><span>Phone</span><span>{{ $grn->supplier->phone }}</span></div>@endif
            @if($grn->supplier->address)<div style="font-size:11px;color:#555;margin-top:4px;">{{ $grn->supplier->address }}</div>@endif
        </div>
    </div>

    <table>
        <thead>
            <tr><th>#</th><th>Product</th><th>SKU</th><th>Batch #</th>
            <th class="text-right">Qty Received</th><th class="text-right">Unit Cost</th><th class="text-right">Line Total</th></tr>
        </thead>
        <tbody>
            @foreach($grn->items as $idx => $item)
            <tr>
                <td>{{ $idx+1 }}</td>
                <td><strong>{{ $item->product->name }}</strong></td>
                <td style="font-family:monospace">{{ $item->product->sku }}</td>
                <td style="font-family:monospace">{{ $item->batch_number ?? '—' }}</td>
                <td class="text-right"><strong>{{ $item->qty_received }}</strong></td>
                <td class="text-right">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->unit_cost,2) }}</td>
                <td class="text-right"><strong>{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($item->line_total,2) }}</strong></td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="info-row" style="font-weight:bold;font-size:14px;">
            <span>INVOICE TOTAL</span>
            <span style="color:#059669;">{{ $settings['currency_symbol'] ?? 'Rs.' }}{{ number_format($grn->invoice_total,2) }}</span>
        </div>
    </div>

    @if($grn->notes)<div style="border:1px solid #ddd;border-radius:6px;padding:10px;margin-bottom:16px;"><strong style="font-size:10px;text-transform:uppercase;color:#666;">Notes</strong><p style="margin-top:4px;font-size:11px;">{{ $grn->notes }}</p></div>@endif

    <div class="sig-area">
        <div><div class="sig-box">Store / Warehouse</div></div>
        <div><div class="sig-box">Delivery Person</div></div>
    </div>
    <div class="footer">{{ $settings['shop_name'] ?? 'My Shop' }} — GRN — Generated: {{ now()->format('d M Y H:i') }}</div>
    <script>window.onload = function() { window.print(); }</script>
</body>
</html>
