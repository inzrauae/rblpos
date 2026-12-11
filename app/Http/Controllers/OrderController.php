<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::with(['customer','payments'])
            ->when($request->search, fn($q,$s) =>
                $q->where('order_number','like',"%{$s}%")
                  ->orWhere('customer_name','like',"%{$s}%"))
            ->when($request->status, fn($q,$s) => $q->where('status', $s))
            ->when($request->date_from, fn($q,$d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->date_to,   fn($q,$d) => $q->whereDate('created_at', '<=', $d))
            ->orderByDesc('created_at')
            ->paginate(20)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['customer','items.product','payments','returns.items']);
        return view('orders.show', compact('order'));
    }

    /** Record a payment against a pending (unpaid / part-paid) order. */
    public function addPayment(Request $request, Order $order)
    {
        abort_unless($order->status === 'pending', 422, 'Only pending orders can take a payment.');

        $data = $request->validate([
            'method'    => 'required|in:cash,card,digital_wallet,bank_transfer',
            'amount'    => 'required|numeric|min:0.01',
            'reference' => 'nullable|string|max:100',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($order, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $order->payments()->create($data);

            $paid = round($order->amount_paid + $data['amount'], 2);
            $order->update([
                'amount_paid'  => $paid,
                'change_given' => round(max(0, $paid - $order->total), 2),
                'status'       => $paid >= round($order->total, 2) ? 'completed' : 'pending',
            ]);
        });

        $order->refresh();
        return back()->with('success', $order->status === 'completed'
            ? 'Payment recorded. The invoice is now fully paid.'
            : 'Payment recorded. Balance due: '.number_format($order->balance_due, 2));
    }

    /** Printable A4 invoice (opens in the browser). */
    public function invoice(Order $order)
    {
        return view('orders.invoice', $this->invoiceData($order) + ['forPdf' => false]);
    }

    /** Same invoice as a downloadable PDF. */
    public function invoicePdf(Order $order)
    {
        $pdf = Pdf::loadView('orders.invoice', $this->invoiceData($order) + ['forPdf' => true])
            ->setPaper('a4');

        return $pdf->download('Invoice-'.$order->order_number.'.pdf');
    }

    private function invoiceData(Order $order): array
    {
        $order->load(['customer', 'items.product', 'payments']);
        $settings = Setting::getAllAsArray();

        // Embed the logo so it renders the same in the browser and in the PDF.
        $logo = null;
        if (!empty($settings['logo_path'])) {
            $path = storage_path('app/public/'.$settings['logo_path']);
            if (is_file($path)) {
                $mime = mime_content_type($path) ?: 'image/png';
                $logo = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
            }
        }

        if (!$logo && str_starts_with($settings['shop_name'] ?? '', 'RBL')) {
            $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/rbl-logo.png')));
        }

        return compact('order', 'settings', 'logo');
    }
}
