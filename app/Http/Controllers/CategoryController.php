<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        // Categories are managed in Settings; there is no separate page.
        return redirect()->route('settings.index', ['tab' => 'categories']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:100|unique:categories,name',
            'sku_prefix' => 'required|string|max:8|unique:categories,sku_prefix',
            'color'      => 'nullable|string|max:30',
        ]);

        $category = Category::create([
            'name'       => $data['name'],
            'sku_prefix' => strtoupper($data['sku_prefix']),
            'color'      => $data['color'] ?? 'purple',
            'icon'       => 'ph-cube',
            'is_active'  => true,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success'  => true,
                'category' => ['id' => $category->id, 'name' => $category->name, 'sku_prefix' => $category->sku_prefix],
            ]);
        }
        return redirect()->route('settings.index', ['tab' => 'categories'])->with('success', 'Category created!');
    }

    public function generateSku(Category $category)
    {
        $prefix = $category->sku_prefix
            ?? strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $category->name), 0, 4));

        $count = Product::where('category_id', $category->id)->count() + 1;
        $sku   = $prefix . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        while (Product::where('sku', $sku)->exists()) {
            $count++;
            $sku = $prefix . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        }

        return response()->json(['sku' => $sku]);
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:100|unique:categories,name,' . $category->id,
            'sku_prefix' => 'required|string|max:8|unique:categories,sku_prefix,' . $category->id,
            'color'      => 'nullable|string|max:30',
            'is_active'  => 'boolean',
        ]);

        $data['sku_prefix'] = strtoupper($data['sku_prefix']);
        $data['is_active']  = $request->boolean('is_active', true);
        $category->update($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('settings.index', ['tab' => 'categories'])->with('success', 'Category updated!');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->count() > 0) {
            if (request()->wantsJson()) {
                return response()->json(['error' => 'Cannot delete a category that has products.'], 422);
            }
            return back()->with('error', 'Category has products. Reassign them first.');
        }
        $category->delete();
        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('settings.index', ['tab' => 'categories'])->with('success', 'Category deleted!');
    }
}
