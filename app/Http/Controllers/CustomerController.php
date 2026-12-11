<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::withCount('orders')
            ->when($request->search, fn($q,$s) =>
                $q->where('name','like',"%{$s}%")
                  ->orWhere('phone','like',"%{$s}%")
                  ->orWhere('email','like',"%{$s}%")
                  ->orWhere('code','like',"%{$s}%"))
            ->when($request->tier, fn($q,$t) => $q->where('tier', $t))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'nullable|email|unique:customers',
            'phone'   => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'city'    => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'notes'   => 'nullable|string',
        ]);

        $customer = Customer::create(array_merge($data, [
            'code' => $this->generateCode(),
        ]));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'customer' => $customer]);
        }

        return redirect()->route('customers.show', $customer)
            ->with('success', "✅ Customer {$customer->name} created!");
    }

    public function show(Customer $customer)
    {
        $customer->load(['orders' => fn($q) => $q->with('payments')->orderByDesc('created_at')->limit(20)]);
        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'nullable|email|unique:customers,email,'.$customer->id,
            'phone'   => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'city'    => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'notes'   => 'nullable|string',
        ]);

        $customer->update($data);
        return redirect()->route('customers.show', $customer)
            ->with('success', '✅ Customer updated!');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->orders()->count() > 0) {
            $customer->update(['is_active' => false]);
            return back()->with('info', '⚠️ Customer deactivated (has order history).');
        }
        $customer->delete();
        return redirect()->route('customers.index')->with('success', '🗑️ Customer deleted.');
    }

    public function search(Request $request)
    {
        $customers = Customer::where('is_active', true)
            ->where(fn($q) =>
                $q->where('name','like',"%{$request->q}%")
                  ->orWhere('phone','like',"%{$request->q}%")
                  ->orWhere('code','like',"%{$request->q}%")
            )
            ->limit(8)
            ->get(['id','code','name','phone','tier','loyalty_points']);

        return response()->json($customers);
    }

    private function generateCode(): string
    {
        $last = Customer::max('id') ?? 0;
        return 'CUS-' . str_pad($last + 1, 5, '0', STR_PAD_LEFT);
    }
}
