@php
    $cur      = $settings['currency_symbol'] ?? 'Rs.';
    $money    = fn ($v) => $cur.' '.number_format((float) $v, 2);
    $shopName = $settings['shop_name'] ?? 'My Shop';
    $taxLabel = $settings['tax_label'] ?? 'Tax';
    $customer = $order->customer;
    $discountTotal = $order->item_discounts + $order->cart_discount + $order->promotion_discount;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoice {{ $order->order_number }} — {{ $shopName }}</title>
<style>
    @page { size: A4; margin: 16mm 14mm; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; font-size: 11px; color: #1f2937; margin: 0; background: #fff; }
    .page { max-width: 190mm; margin: 0 auto; padding: {{ $forPdf ? '0' : '12mm 0' }}; }
    table { width: 100%; border-collapse: collapse; }
    .muted { color: #6b7280; }
    .right { text-align: right; }
    .center { text-align: center; }
    h1.title { font-size: 26px; letter-spacing: 2px; margin: 0; color: #4c1d95; }
    .shop-name { font-size: 18px; font-weight: bold; margin: 0 0 4px; }
    .header td { vertical-align: top; }
    .rule { border-top: 2px solid #4c1d95; margin: 14px 0; }
    .box-title { font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #6b7280; margin-bottom: 4px; }
    .meta td { padding: 2px 0; }
    .items th { background: #f3f0ff; color: #4c1d95; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; padding: 8px 6px; text-align: left; border-bottom: 1px solid #ddd6fe; }
    .items td { padding: 8px 6px; border-bottom: 1px solid #eee; vertical-align: top; }
    .items th.right, .items td.right { text-align: right; }
    .tag { display: inline-block; font-size: 8px; font-weight: bold; padding: 1px 5px; border-radius: 3px; background: #e0f2fe; color: #0369a1; text-transform: uppercase; margin-left: 4px; }
    .totals td { padding: 4px 6px; }
    .totals .grand td { font-size: 14px; font-weight: bold; color: #4c1d95; border-top: 2px solid #4c1d95; padding-top: 8px; }
    .stamp { display: inline-block; border: 2px solid #dc2626; color: #dc2626; font-weight: bold; padding: 3px 10px; text-transform: uppercase; letter-spacing: 1px; font-size: 11px; }
    .stamp.paid { border-color: #059669; color: #059669; }
    .stamp.pending { border-color: #d97706; color: #d97706; }
    .footer { margin-top: 24px; font-size: 10px; }
    .toolbar { position: sticky; top: 0; background: #f9fafb; border-bottom: 1px solid #e5e7eb; padding: 10px; text-align: center; }
    .toolbar a, .toolbar button { display: inline-block; margin: 0 4px; padding: 8px 16px; border-radius: 8px; border: 1px solid #7c3aed; background: #7c3aed; color: #fff; font-size: 13px; text-decoration: none; cursor: pointer; font-family: inherit; }
    .toolbar .secondary { background: #fff; color: #7c3aed; }
    @media print { .toolbar { display: none; } .page { padding: 0; } }
    .header { background:#090909; color:#fff; border-bottom:4px solid #d9b62b; }
    .header td { padding:18px 12px; }
    .header .meta td { padding:3px 0; }
    .header .muted { color:#ddd; }
    h1.title, .shop-name { color:#edc62e; }
    .rule { border-color:#d9b62b; }
    .items th { background:#090909; color:#edc62e; border:1px solid #555; padding:11px 6px; }
    .items td { border:1px solid #ddd; padding:12px 6px; }
    .items tbody tr:nth-child(even) { background:#f3f3f3; }
    .items tr { page-break-inside:avoid; }
    .totals .grand td { background:#fff5cc; color:#171717; border-color:#d9b62b; padding:12px 6px; }
    .footer .center { border-top:2px solid #d9b62b !important; color:#8a6c0c; }
    .toolbar a,.toolbar button { background:#111; border-color:#111; color:#edc62e; }
    .toolbar .secondary { color:#111; }
    @media print { body { print-color-adjust:exact; -webkit-print-color-adjust:exact; } }
</style>
</head>
<body>

@unless($forPdf)
<div class="toolbar">
    <button type="button" onclick="window.print()">🖨️ Print</button>
    <a href="{{ route('orders.invoice.pdf', $order) }}">⬇️ Download PDF</a>
    <a href="{{ route('orders.show', $order) }}" class="secondary">← Back to order</a>
</div>
@endunless

<div class="page">

    {{-- Header --}}
    <table class="header">
        <tr>
            <td style="width:60%">
                @if($logo)
                    <img src="{{ $logo }}" alt="" style="max-height:60px;max-width:180px;margin-bottom:6px;"><br>
                @endif
                <p class="shop-name">{{ $shopName }}</p>
                @if(!empty($settings['shop_address']))<div class="muted">{!! nl2br(e($settings['shop_address'])) !!}</div>@endif
                @if(!empty($settings['shop_phone']))<div class="muted">Tel: {{ $settings['shop_phone'] }}</div>@endif
                @if(!empty($settings['shop_email']))<div class="muted">{{ $settings['shop_email'] }}</div>@endif
                @if(!empty($settings['shop_website']))<div class="muted">{{ $settings['shop_website'] }}</div>@endif
                @if(!empty($settings['tax_number']))<div class="muted">{{ $settings['tax_number'] }}</div>@endif
            </td>
            <td class="right" style="width:40%">
                <h1 class="title">SERVICE INVOICE</h1>
                <table class="meta" style="margin-top:8px;">
                    <tr><td class="muted right">Invoice No.</td><td class="right" style="width:50%"><strong>{{ $order->order_number }}</strong></td></tr>
                    <tr><td class="muted right">Date</td><td class="right">{{ $order->created_at->format('d M Y') }}</td></tr>
                    <tr><td class="muted right">Time</td><td class="right">{{ $order->created_at->format('h:i A') }}</td></tr>
                    @if($order->cashier_name)<tr><td class="muted right">Served by</td><td class="right">{{ $order->cashier_name }}</td></tr>@endif
                </table>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    {{-- Bill to / status --}}
    <table>
        <tr>
            <td style="width:60%;vertical-align:top;">
                <div class="box-title">Bill To</div>
                @if($customer)
                    <strong>{{ $customer->name }}</strong><br>
                    @if($customer->phone)<span class="muted">{{ $customer->phone }}</span><br>@endif
                    @if($customer->email)<span class="muted">{{ $customer->email }}</span><br>@endif
                    @if($customer->address)<span class="muted">{{ $customer->address }}{{ $customer->city ? ', '.$customer->city : '' }}</span><br>@endif
                @else
                    <strong>{{ $order->customer_name ?: 'Walk-in Customer' }}</strong>
                @endif
            </td>
            <td class="right" style="width:40%;vertical-align:top;">
                @switch($order->status)
                    @case('refunded') <span class="stamp">Refunded</span> @break
                    @case('partial_refund') <span class="stamp">Partially refunded</span> @break
                    @case('void') <span class="stamp">Void</span> @break
                    @case('pending') <span class="stamp pending">Pending</span> @break
                    @default
                        @if($order->amount_paid >= $order->total)<span class="stamp paid">Paid</span>@endif
                @endswitch
            </td>
        </tr>
    </table>

    {{-- Line items --}}
    <table class="items" style="margin-top:16px;">
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th>Description</th>
                <th class="right" style="width:10%">Qty</th>
                <th class="right" style="width:15%">Unit Price</th>
                <th class="right" style="width:13%">Discount</th>
                <th class="right" style="width:16%">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
            @php $lineDiscount = ($item->discount_amount + $item->promotion_discount) * $item->quantity; @endphp
            <tr>
                <td class="muted">{{ $loop->iteration }}</td>
                <td>
                    <strong>{{ $item->product_name }}</strong>
                    @if($item->product?->is_service)<span class="tag">Service</span>@endif
                    @if($item->product_sku)<br><span class="muted" style="font-size:9px;">{{ $item->product_sku }}</span>@endif
                </td>
                <td class="right">{{ $item->quantity }} <span class="muted">{{ $item->product?->unit }}</span></td>
                <td class="right">{{ $money($item->unit_price) }}</td>
                <td class="right">{{ $lineDiscount > 0 ? '-'.$money($lineDiscount) : '—' }}</td>
                <td class="right"><strong>{{ $money($item->line_total) }}</strong></td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Payments + totals --}}
    <table style="margin-top:14px;">
        <tr>
            <td style="width:52%;vertical-align:top;padding-right:16px;">
                @if($order->payments->isNotEmpty())
                <div class="box-title">Payment</div>
                <table class="meta">
                    @foreach($order->payments as $p)
                    <tr>
                        <td>{{ $p->method_label }}@if($p->reference) <span class="muted">({{ $p->reference }})</span>@endif</td>
                        <td class="right">{{ $money($p->amount) }}</td>
                    </tr>
                    @endforeach
                </table>
                @endif
                @if($order->notes)
                <div class="box-title" style="margin-top:12px;">Notes</div>
                <div>{!! nl2br(e($order->notes)) !!}</div>
                @endif
            </td>
            <td style="width:48%;vertical-align:top;">
                <table class="totals">
                    <tr><td class="muted">Subtotal</td><td class="right">{{ $money($order->subtotal) }}</td></tr>
                    @if($discountTotal > 0)
                    <tr><td class="muted">Discount</td><td class="right">-{{ $money($discountTotal) }}</td></tr>
                    @endif
                    @if($order->tax > 0)
                    <tr><td class="muted">{{ $taxLabel }}{{ !empty($settings['tax_rate']) ? ' ('.rtrim(rtrim($settings['tax_rate'], '0'), '.').'%)' : '' }}</td><td class="right">{{ $money($order->tax) }}</td></tr>
                    @endif
                    <tr class="grand"><td>Total</td><td class="right">{{ $money($order->total) }}</td></tr>
                    <tr><td class="muted">Amount paid</td><td class="right">{{ $money($order->amount_paid) }}</td></tr>
                    @if($order->change_given > 0)
                    <tr><td class="muted">Change</td><td class="right">{{ $money($order->change_given) }}</td></tr>
                    @endif
                    @if($order->amount_paid < $order->total)
                    <tr><td><strong>Balance due</strong></td><td class="right"><strong>{{ $money($order->total - $order->amount_paid) }}</strong></td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    @if(!empty($settings['bank_account_number']))
    <div style="margin-top:24px;page-break-inside:avoid;">
        <div style="background:#090909;color:#edc62e;padding:10px;font-weight:bold;">BANK PAYMENT DETAILS</div>
        <table style="border:1px solid #d9b62b;background:#fffbea;margin-top:10px;">
            <tr>
                <td style="padding:12px;"><strong>Bank</strong><br>{{ $settings['bank_name'] ?? '' }}</td>
                <td style="padding:12px;"><strong>Account Name</strong><br>{{ $settings['bank_account_name'] ?? '' }}</td>
                <td style="padding:12px;"><strong>Account Number</strong><br>{{ $settings['bank_account_number'] }}</td>
            </tr>
        </table>
    </div>
    @endif
    <div class="footer">
        @if(!empty($settings['invoice_terms']))
        <div class="box-title">Terms</div>
        <div class="muted" style="margin-bottom:12px;">{!! nl2br(e($settings['invoice_terms'])) !!}</div>
        @endif
        <div class="center muted" style="border-top:1px solid #eee;padding-top:10px;">
            {{ $settings['receipt_footer'] ?? 'Thank you for your business!' }}
        </div>
    </div>
</div>
</body>
</html>
