<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;

/**
 * Works out what a promotion takes off a cart. The POS preview and the saved
 * sale both use this, so the price the cashier sees is the price charged.
 *
 * Lines: [['product_id', 'quantity', 'unit_price', 'discount_amount'], ...]
 * Result: ['ok' => bool, 'message' => string, 'discounts' => [line index => discount per unit], 'total' => float]
 */
class PromotionCalculator
{
    public static function apply(?Promotion $promo, array $lines, ?Customer $customer): array
    {
        $none = fn (string $msg) => ['ok' => false, 'message' => $msg, 'discounts' => [], 'total' => 0.0];

        if (!$promo) {
            return $none('Promotion not found.');
        }
        if (!$promo->is_active_now) {
            return $none("“{$promo->name}” is not active today or has reached its usage limit.");
        }

        if ($promo->applicable_to === 'customer_tier') {
            if (!$customer) {
                return $none("“{$promo->name}” is for selected customer tiers. Pick the customer first.");
            }
            if (!in_array($customer->tier, $promo->customer_tiers ?? [])) {
                return $none("{$customer->name} ({$customer->tier}) is not in a tier this promotion is for.");
            }
        }

        if ($promo->max_usage_per_customer) {
            if (!$customer) {
                return $none("“{$promo->name}” has a per-customer limit. Pick the customer first.");
            }
            $used = Order::where('customer_id', $customer->id)->where('promotion_id', $promo->id)
                ->whereNotIn('status', ['void', 'refunded'])->count();
            if ($used >= $promo->max_usage_per_customer) {
                return $none("{$customer->name} has already used “{$promo->name}” {$used} time(s).");
            }
        }

        $products = Product::whereIn('id', collect($lines)->pluck('product_id')->filter()->unique())
            ->get(['id', 'category_id'])->keyBy('id');

        // Which lines the promotion covers, and what is left to discount on each unit.
        $eligible = [];
        $eligibleValue = 0.0;
        foreach ($lines as $i => $line) {
            $product = $products->get($line['product_id'] ?? 0);
            if (!$product || !self::covers($promo, $product)) {
                continue;
            }
            $qty   = max(0, (int) ($line['quantity'] ?? 0));
            $room  = max(0, (float) $line['unit_price'] - (float) ($line['discount_amount'] ?? 0));
            if ($qty < 1 || $room <= 0) {
                continue;
            }
            $eligible[$i]   = ['qty' => $qty, 'room' => $room];
            $eligibleValue += $room * $qty;
        }

        if (!$eligible) {
            return $none("Nothing in the cart is covered by “{$promo->name}”.");
        }

        if ($promo->min_purchase_amount && $eligibleValue + 0.001 < $promo->min_purchase_amount) {
            return $none("“{$promo->name}” needs a purchase of at least ".number_format($promo->min_purchase_amount, 2)
                .' (cart has '.number_format($eligibleValue, 2).').');
        }

        $discounts = [];
        $value     = max(0, (float) $promo->value);

        switch ($promo->type) {
            case 'percentage':
            case 'category_discount':
                $pct = min(100, $value);
                foreach ($eligible as $i => $e) {
                    $discounts[$i] = round($e['room'] * $pct / 100, 2);
                }
                break;

            case 'fixed_amount':
            case 'min_purchase':
                // One amount off the covered items, shared out by value.
                $amount = min($value, $eligibleValue);
                foreach ($eligible as $i => $e) {
                    $share = $amount * ($e['room'] * $e['qty']) / $eligibleValue;
                    $discounts[$i] = min($e['room'], round($share / $e['qty'], 2));
                }
                break;

            case 'buy_x_get_y':
                $buy = max(1, (int) $promo->buy_quantity);
                $get = max(1, (int) $promo->get_quantity);
                foreach ($eligible as $i => $e) {
                    $free = intdiv($e['qty'], $buy + $get) * $get;
                    if ($free > 0) {
                        // The free units are spread over the line as a per-unit discount.
                        $discounts[$i] = round($e['room'] * $free / $e['qty'], 2);
                    }
                }
                if (!$discounts) {
                    return $none("Buy {$buy} get {$get}: add at least ".($buy + $get).' of the same item.');
                }
                break;

            default:
                return $none("Promotions of type “{$promo->type}” can't be applied at the POS.");
        }

        $discounts = array_filter($discounts, fn ($d) => $d > 0);
        $total = 0.0;
        foreach ($discounts as $i => $d) {
            $total += $d * $eligible[$i]['qty'];
        }

        return [
            'ok'        => $total > 0,
            'message'   => $total > 0 ? "“{$promo->name}” applied." : "“{$promo->name}” gives no discount on this cart.",
            'discounts' => $discounts,
            'total'     => round($total, 2),
        ];
    }

    private static function covers(Promotion $promo, Product $product): bool
    {
        // A category discount always works by category.
        if ($promo->type === 'category_discount' || $promo->applicable_to === 'category') {
            $ids = array_map('intval', $promo->category_ids ?? []);
            return !$ids || in_array((int) $product->category_id, $ids);
        }
        if ($promo->applicable_to === 'product') {
            $ids = array_map('intval', $promo->product_ids ?? []);
            return !$ids || in_array((int) $product->id, $ids);
        }
        return true;
    }
}
