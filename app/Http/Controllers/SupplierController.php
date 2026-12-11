<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\Setting;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::withCount(['purchaseOrders','grns'])
            ->when($request->search, fn($q, $s) =>
                $q->where(function($q2) use ($s) {
                    $q2->where('name', 'like', "%{$s}%")
                       ->orWhere('phone', 'like', "%{$s}%")
                       ->orWhere('email', 'like', "%{$s}%");
                })
            )
            ->when($request->status === 'inactive', fn($q) => $q->where('is_active', false))
            ->when($request->status !== 'inactive', fn($q) => $q->where('is_active', true));

        $suppliers = $query->orderBy('name')->paginate(20)->withQueryString();
        $settings  = Setting::getAllAsArray();
        return view('suppliers.index', compact('suppliers', 'settings'));
    }

    public function create()
    {
        $settings = Setting::getAllAsArray();
        return view('suppliers.create', compact('settings'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'contact_person' => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:30',
            'email'          => 'nullable|email|max:100',
            'address'        => 'nullable|string|max:500',
            'tax_number'     => 'nullable|string|max:50',
            'payment_terms'  => 'nullable|string|max:50',
            'notes'          => 'nullable|string',
            'is_active'      => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        $supplier = Supplier::create($data);
        return redirect()->route('suppliers.show', $supplier)->with('success', 'Supplier created successfully.');
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['purchaseOrders' => fn($q) => $q->latest()->limit(10)]);
        $settings = Setting::getAllAsArray();
        return view('suppliers.show', compact('supplier', 'settings'));
    }

    public function edit(Supplier $supplier)
    {
        $settings = Setting::getAllAsArray();
        return view('suppliers.edit', compact('supplier', 'settings'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'contact_person' => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:30',
            'email'          => 'nullable|email|max:100',
            'address'        => 'nullable|string|max:500',
            'tax_number'     => 'nullable|string|max:50',
            'payment_terms'  => 'nullable|string|max:50',
            'notes'          => 'nullable|string',
            'is_active'      => 'nullable|boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        $supplier->update($data);
        return redirect()->route('suppliers.show', $supplier)->with('success', 'Supplier updated.');
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();
        return redirect()->route('suppliers.index')->with('success', 'Supplier deleted.');
    }
}
