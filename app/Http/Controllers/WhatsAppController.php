<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;

class WhatsAppController extends Controller
{
    /**
     * Generate a WhatsApp receipt URL for an order.
     * Uses wa.me deep link (free, no API key needed).
     */
    public function orderReceipt(Order $order)
    {
        $order->load(['items', 'payments', 'customer']);
        $settings = Setting::getAllAsArray();

        $currency = $settings['currency_symbol'] ?? 'Rs.';
        $shopName = $settings['shop_name'] ?? 'My Shop';
        $phone    = $order->customer?->phone ?? null;

        $text = $this->buildReceiptText($order, $settings);

        return response()->json([
            'phone'   => $this->cleanPhone($phone),
            'text'    => $text,
            'wa_url'  => 'https://wa.me/' . $this->cleanPhone($phone) . '?text=' . rawurlencode($text),
            'wa_url_no_phone' => 'https://wa.me/?text=' . rawurlencode($text),
        ]);
    }

    /**
     * Build the formatted WhatsApp receipt text.
     */
    private function buildReceiptText(Order $order, array $settings): string
    {
        $currency = $settings['currency_symbol'] ?? 'Rs.';
        $shopName = $settings['shop_name'] ?? 'My Shop';
        $shopPhone = $settings['shop_phone'] ?? '';
        $shopAddress = $settings['shop_address'] ?? '';

        $header = $settings['receipt_header'] ?? '';
        $footer = $settings['receipt_footer'] ?? 'Thank you for your purchase!';

        $lines   = [];
        $lines[] = "━━━━━━━━━━━━━━━━━━━━━━";
        $lines[] = "🛍️ *{$shopName}*";
        if ($shopAddress) $lines[] = "📍 {$shopAddress}";
        if ($shopPhone)   $lines[] = "📞 {$shopPhone}";
        if ($header)      $lines[] = $header;
        $lines[] = "━━━━━━━━━━━━━━━━━━━━━━";
        $lines[] = "🧾 *Receipt: {$order->order_number}*";
        $lines[] = "📅 " . $order->created_at->format('d M Y H:i');
        if ($order->customer_name) $lines[] = "👤 " . $order->customer_name;
        $lines[] = "━━━━━━━━━━━━━━━━━━━━━━";

        foreach ($order->items as $item) {
            $lineTotal = number_format($item->line_total, 2);
            $lines[] = "▸ *{$item->product_name}*";
            $lines[] = "  {$item->quantity} × {$currency}" . number_format($item->unit_price, 2) . " = {$currency}{$lineTotal}";
        }

        $lines[] = "━━━━━━━━━━━━━━━━━━━━━━";

        if ($order->item_discounts > 0) {
            $lines[] = "📉 Discounts: -{$currency}" . number_format($order->item_discounts, 2);
        }
        if ($order->tax > 0) {
            $lines[] = "🏷️ Tax: {$currency}" . number_format($order->tax, 2);
        }

        $lines[] = "💰 *TOTAL: {$currency}" . number_format($order->total, 2) . "*";

        foreach ($order->payments as $payment) {
            $method = ucwords(str_replace('_', ' ', $payment->method));
            $lines[] = "💳 Paid ({$method}): {$currency}" . number_format($payment->amount, 2);
        }

        if ($order->change_given > 0) {
            $lines[] = "🔄 Change: {$currency}" . number_format($order->change_given, 2);
        }

        $lines[] = "━━━━━━━━━━━━━━━━━━━━━━";
        $lines[] = "✅ {$footer}";
        $lines[] = "_Powered by {$shopName} POS_";

        return implode("\n", $lines);
    }

    /**
     * Remove non-numeric characters and ensure country code.
     */
    private function cleanPhone(?string $phone): string
    {
        if (!$phone) return '';
        // Remove spaces, dashes, parentheses
        $cleaned = preg_replace('/[^\d+]/', '', $phone);
        // If starts with 0, assume local and add 94 (Sri Lanka) — adjust as needed
        if (str_starts_with($cleaned, '0')) {
            $cleaned = '94' . substr($cleaned, 1);
        }
        // Remove leading +
        return ltrim($cleaned, '+');
    }
}
