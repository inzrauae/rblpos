<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category','batches'])
            ->when($request->search, fn($q,$s) => $q->where(fn($w) => $w->where('name','like',"%{$s}%")->orWhere('sku','like',"%{$s}%")))
            ->when(in_array($request->type, ['product','service']), fn($q) => $q->where('type', $request->type))
            ->when($request->category_id, fn($q,$c) => $q->where('category_id', $c))
            ->when($request->status !== null, fn($q) => $q->where('is_active', $request->status === 'active'));

        $products   = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('products.index', compact('products','categories'));
    }

    public function create(Request $request)
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $type = $request->type === 'service' ? 'service' : 'product';
        return view('products.create', compact('categories', 'type'));
    }

    public function store(Request $request)
    {
        $isService = $request->input('type') === Product::TYPE_SERVICE;

        $data = $request->validate([
            'type'                => 'required|in:product,service',
            'name'                => 'required|string|max:255',
            'sku'                 => 'required|string|unique:products',
            'category_id'         => 'required|exists:categories,id',
            'description'         => 'nullable|string',
            'unit'                => 'required|string|max:50',
            'low_stock_threshold' => $isService ? 'nullable|integer|min:0' : 'required|integer|min:0',
            'show_in_pos'         => 'boolean',
            'image'               => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            // Services: fixed price, no stock
            'service_price'       => $isService ? 'required|numeric|min:0' : 'nullable',
            'service_cost'        => 'nullable|numeric|min:0',
            // Products: first stock batch
            'batch_number'        => $isService ? 'nullable' : 'required|string',
            'purchase_date'       => $isService ? 'nullable' : 'required|date',
            'cost_price'          => $isService ? 'nullable' : 'required|numeric|min:0',
            'selling_price'       => $isService ? 'nullable' : 'required|numeric|min:0',
            'quantity'            => $isService ? 'nullable' : 'required|integer|min:0',
            'supplier'            => 'nullable|string',
            'expiry_date'         => 'nullable|date',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = DB::transaction(function () use ($data, $request, $isService, $imagePath) {
            $product = Product::create([
                'type'                => $data['type'],
                'name'                => $data['name'],
                'sku'                 => $data['sku'],
                'category_id'         => $data['category_id'],
                'description'         => $data['description'] ?? null,
                'unit'                => $data['unit'],
                'service_price'       => $isService ? $data['service_price'] : null,
                'service_cost'        => $isService ? ($data['service_cost'] ?? null) : null,
                'low_stock_threshold' => $isService ? 0 : $data['low_stock_threshold'],
                'show_in_pos'         => $request->boolean('show_in_pos', true),
                'image'               => $imagePath,
            ]);

            if (!$isService) {
                ProductBatch::create([
                    'product_id'        => $product->id,
                    'batch_number'      => $data['batch_number'],
                    'purchase_date'     => $data['purchase_date'],
                    'cost_price'        => $data['cost_price'],
                    'selling_price'     => $data['selling_price'],
                    'quantity'          => $data['quantity'],
                    'original_quantity' => $data['quantity'],
                    'expiry_date'       => $data['expiry_date'] ?? null,
                    'supplier'          => $data['supplier'] ?? null,
                    'is_current'        => true,
                ]);
            }

            return $product;
        });

        return redirect()->route('products.index', ['type' => $product->type])
            ->with('success', ($isService ? 'Service' : 'Product').' "'.$product->name.'" created successfully!');
    }

    public function show(Product $product)
    {
        $product->load(['category','batches']);
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $product->load(['category','batches']);
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        return view('products.edit', compact('product','categories'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name'                => 'required|string|max:255',
            'sku'                 => 'required|string|unique:products,sku,'.$product->id,
            'category_id'         => 'required|exists:categories,id',
            'description'         => 'nullable|string',
            'unit'                => 'required|string|max:50',
            'low_stock_threshold' => $product->is_service ? 'nullable|integer|min:0' : 'required|integer|min:0',
            'show_in_pos'         => 'boolean',
            'image'               => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'service_price'       => $product->is_service ? 'required|numeric|min:0' : 'nullable',
            'service_cost'        => 'nullable|numeric|min:0',
        ]);
        if (!$product->is_service) {
            unset($data['service_price'], $data['service_cost']);
        }

        if ($request->hasFile('image')) {
            if ($product->image) Storage::disk('public')->delete($product->image);
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $data['show_in_pos'] = $request->boolean('show_in_pos', true);
        $data['low_stock_threshold'] = $data['low_stock_threshold'] ?? 0;
        $product->update($data);

        return redirect()->route('products.show', $product)
            ->with('success', 'Product updated successfully!');
    }

    public function destroy(Product $product)
    {
        if ($product->batches()->sum('quantity') > 0) {
            return back()->with('error', '❌ Cannot delete product with active stock.');
        }
        if ($product->is_service && \App\Models\OrderItem::where('product_id', $product->id)->exists()) {
            $product->update(['is_active' => false]);
            return redirect()->route('products.index', ['type' => 'service'])
                ->with('success', 'Service has past sales, so it was deactivated instead of deleted.');
        }
        $type = $product->type;
        $product->delete();
        return redirect()->route('products.index', ['type' => $type])
            ->with('success', '🗑️ Deleted successfully.');
    }

    // Batch operations
    public function addBatch(Request $request, Product $product)
    {
        if ($product->is_service) {
            return back()->with('error', 'Services do not have stock batches.');
        }
        $data = $request->validate([
            'batch_number'  => 'required|string',
            'purchase_date' => 'required|date',
            'cost_price'    => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'quantity'      => 'required|integer|min:1',
            'supplier'      => 'nullable|string',
            'expiry_date'   => 'nullable|date',
            'notes'         => 'nullable|string',
        ]);

        // Mark old batches as not current if this one supersedes
        if ($request->boolean('set_as_current')) {
            $product->batches()->update(['is_current' => false]);
        }

        ProductBatch::create(array_merge($data, [
            'product_id'        => $product->id,
            'original_quantity' => $data['quantity'],
            'is_current'        => true,
        ]));

        return redirect()->route('products.show', $product)
            ->with('success', '✅ New batch added successfully!');
    }
}
