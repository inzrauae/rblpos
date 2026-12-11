@extends('layouts.app')
@section('title','Edit '.$product->name)
@section('page_title', $product->is_service ? 'Edit Service' : 'Edit Product')
@section('page_subtitle', $product->name)

@section('content')
<div class="max-w-3xl mx-auto" x-data="productEditForm()">

    <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')

        {{-- Product Details --}}
        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                <i class="ph ph-cube" style="font-size:18px;color:rgb(var(--brand-600));"></i> {{ $product->is_service ? 'Service' : 'Product' }} Details
            </h3>
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Name *</label>
                    <input type="text" name="name" value="{{ old('name',$product->name) }}" required class="input-crystal">
                    @error('name')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Category *</label>
                    <div class="flex gap-2">
                        <select name="category_id" required class="input-crystal flex-1">
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id',$product->category_id)==$cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">SKU *</label>
                    <input type="text" name="sku" value="{{ old('sku',$product->sku) }}" required class="input-crystal">
                    @error('sku')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Unit</label>
                    <select name="unit" class="input-crystal">
                        @foreach(['piece','set','box','pair','kg','litre','job','hour','session','visit'] as $u)
                        <option value="{{ $u }}" @selected(old('unit',$product->unit)===$u)>{{ ucfirst($u) }}</option>
                        @endforeach
                    </select>
                </div>
                @if($product->is_service)
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Selling Price *</label>
                    <input type="number" name="service_price" value="{{ old('service_price',$product->service_price) }}" step="0.01" min="0" required class="input-crystal">
                    @error('service_price')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Cost to You</label>
                    <input type="number" name="service_cost" value="{{ old('service_cost',$product->service_cost) }}" step="0.01" min="0" class="input-crystal" placeholder="0.00">
                    <p class="text-[11px] mt-1" style="color:var(--text-muted)">What delivering this service costs you (materials, ad spend, labour). Used for profit.</p>
                    @error('service_cost')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>
                @else
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Low Stock Alert</label>
                    <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold',$product->low_stock_threshold) }}" min="0" class="input-crystal">
                </div>
                @endif
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Description</label>
                    <textarea name="description" rows="2" class="input-crystal">{{ old('description',$product->description) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Image & POS Settings --}}
        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                <i class="ph ph-image" style="font-size:18px;color:rgb(var(--brand-600));"></i> Image & POS Settings
            </h3>
            <div class="grid grid-cols-2 gap-4 items-start">
                <div class="col-span-2 md:col-span-1">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Product Image</label>
                    <div class="border-2 border-dashed rounded-xl p-4 text-center cursor-pointer hover:border-crystal-400 transition-colors"
                         style="border-color:var(--border);"
                         @click="$refs.imageInput.click()">
                        <template x-if="!imagePreview">
                            @if($product->image)
                            <img src="{{ asset('storage/'.$product->image) }}" class="w-full h-32 object-contain rounded-lg">
                            @else
                            <div class="space-y-2">
                                <i class="ph ph-upload-simple" style="font-size:32px;color:var(--text-muted);"></i>
                                <p class="text-xs" style="color:var(--text-muted)">Click to upload new image</p>
                            </div>
                            @endif
                        </template>
                        <template x-if="imagePreview">
                            <img :src="imagePreview" class="w-full h-32 object-contain rounded-lg">
                        </template>
                    </div>
                    <input type="file" name="image" accept="image/*" x-ref="imageInput" class="hidden"
                           @change="previewImage($event)">
                </div>
                <div class="col-span-2 md:col-span-1 space-y-3">
                    <div class="p-4 rounded-xl" style="background:rgb(var(--brand-500) / 0.06);border:1px solid rgb(var(--brand-500) / 0.15);">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="hidden" name="show_in_pos" value="0">
                            <input type="checkbox" name="show_in_pos" value="1"
                                   @checked(old('show_in_pos', $product->show_in_pos))
                                   class="w-5 h-5 rounded accent-crystal-600">
                            <div>
                                <p class="text-sm font-semibold" style="color:var(--text-primary)">Show in POS Visual Grid</p>
                                <p class="text-xs" style="color:var(--text-muted)">Product appears in POS click-to-add grid</p>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-crystal flex items-center gap-2">
                <i class="ph ph-check-circle" style="font-size:16px;"></i> Save Changes
            </button>
            <a href="{{ route('products.show', $product) }}" class="btn-outline">Cancel</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function productEditForm() {
    return {
        imagePreview: null,
        previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = e => this.imagePreview = e.target.result;
                reader.readAsDataURL(file);
            }
        },
    };
}
</script>
@endpush
