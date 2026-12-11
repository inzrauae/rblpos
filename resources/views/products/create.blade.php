@extends('layouts.app')
@php $isServiceDefault = old('type', $type ?? 'product') === 'service'; @endphp
@section('title', $isServiceDefault ? 'Add Service' : 'Add Product')
@section('page_title', $isServiceDefault ? 'Add Service' : 'Add Product')
@section('page_subtitle','Products are stocked items; services are sold at a fixed price with no stock')

@section('content')
<div class="max-w-3xl mx-auto" x-data="productForm()" x-init="init()">

    <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <input type="hidden" name="type" :value="type">

        {{-- Type --}}
        <div class="glass-card p-4">
            <p class="text-xs font-semibold mb-2" style="color:var(--text-muted)">What are you adding?</p>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="type='product'"
                        :class="type==='product' ? 'btn-crystal' : 'btn-outline'" class="btn-lg justify-center">
                    <i class="ph ph-cube" style="font-size:18px;"></i> Product <span class="text-xs opacity-75">(stocked item)</span>
                </button>
                <button type="button" @click="type='service'"
                        :class="type==='service' ? 'btn-crystal' : 'btn-outline'" class="btn-lg justify-center">
                    <i class="ph ph-hand-heart" style="font-size:18px;"></i> Service <span class="text-xs opacity-75">(no stock)</span>
                </button>
            </div>
            @error('type')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
        </div>

        {{-- Details --}}
        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                <i class="ph ph-cube" style="font-size:18px;color:rgb(var(--brand-600));"></i>
                <span x-text="type==='service' ? 'Service Details' : 'Product Details'"></span>
            </h3>
            <div class="grid grid-cols-2 gap-4">

                {{-- Product Name --}}
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="input-crystal"
                           :placeholder="type==='service' ? 'e.g. Installation, Consultation (1 hour)' : 'e.g. Wireless Mouse'">
                    @error('name')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>

                {{-- Category with Inline Add --}}
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Category *</label>
                    <div class="flex gap-2">
                        <select name="category_id" x-model="selectedCategory" @change="fetchSku()" required
                                class="input-crystal flex-1">
                            <option value="">Select category…</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" data-prefix="{{ $cat->sku_prefix }}">{{ $cat->name }}</option>
                            @endforeach
                            <template x-for="cat in newCategories" :key="cat.id">
                                <option :value="cat.id" :data-prefix="cat.sku_prefix" x-text="cat.name"></option>
                            </template>
                        </select>
                        <button type="button" @click="showCatModal=true"
                                class="btn-outline px-3 flex-shrink-0" title="Add new category">
                            <i class="ph ph-plus" style="font-size:16px;"></i>
                        </button>
                    </div>
                    @error('category_id')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>

                {{-- SKU with Auto-Generate --}}
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">SKU *</label>
                    <div class="flex gap-2">
                        <input type="text" name="sku" x-model="sku" required class="input-crystal flex-1"
                               placeholder="e.g. DIN-0001">
                        <button type="button" @click="fetchSku()" :disabled="!selectedCategory"
                                class="btn-outline px-3 flex-shrink-0" title="Auto-generate SKU">
                            <i class="ph ph-arrows-clockwise" style="font-size:16px;"></i>
                        </button>
                    </div>
                    @error('sku')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>

                {{-- Unit --}}
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Unit</label>
                    <select name="unit" class="input-crystal">
                        @foreach(['piece','set','box','pair','kg','litre','job','hour','session','visit'] as $u)
                        <option value="{{ $u }}" @selected(old('unit', $isServiceDefault ? 'job' : 'piece')===$u)>{{ ucfirst($u) }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Service Price --}}
                <template x-if="type==='service'">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Selling Price *</label>
                    <input type="number" name="service_price" value="{{ old('service_price') }}" step="0.01" min="0" required class="input-crystal" placeholder="0.00">
                    @error('service_price')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>
                </template>
                <template x-if="type==='service'">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Cost to You</label>
                    <input type="number" name="service_cost" value="{{ old('service_cost') }}" step="0.01" min="0" class="input-crystal" placeholder="0.00">
                    <p class="text-[11px] mt-1" style="color:var(--text-muted)">What delivering this service costs you (materials, ad spend, labour). Used for profit.</p>
                    @error('service_cost')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>
                </template>

                {{-- Low Stock Alert --}}
                <div x-show="type==='product'">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Low Stock Alert</label>
                    <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', 5) }}"
                           min="0" class="input-crystal">
                </div>

                {{-- Description --}}
                <div class="col-span-2">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Description</label>
                    <textarea name="description" rows="2" class="input-crystal"
                              placeholder="Optional description…">{{ old('description') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Image & POS Settings --}}
        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                <i class="ph ph-image" style="font-size:18px;color:rgb(var(--brand-600));"></i> Image & POS Settings
            </h3>
            <div class="grid grid-cols-2 gap-4 items-start">

                {{-- Image Upload --}}
                <div class="col-span-2 md:col-span-1">
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Product Image</label>
                    <div class="border-2 border-dashed rounded-xl p-4 text-center cursor-pointer hover:border-crystal-400 transition-colors"
                         style="border-color:var(--border);"
                         @click="$refs.imageInput.click()">
                        <template x-if="!imagePreview">
                            <div class="space-y-2">
                                <i class="ph ph-upload-simple" style="font-size:32px;color:var(--text-muted);"></i>
                                <p class="text-xs" style="color:var(--text-muted)">Click to upload image<br><span class="opacity-60">JPG, PNG, WebP — max 2MB</span></p>
                            </div>
                        </template>
                        <template x-if="imagePreview">
                            <img :src="imagePreview" class="w-full h-32 object-contain rounded-lg">
                        </template>
                    </div>
                    <input type="file" name="image" accept="image/*" x-ref="imageInput" class="hidden"
                           @change="previewImage($event)">
                    @error('image')<p class="text-xs text-rose-500 mt-1">{{ $message }}</p>@enderror
                </div>

                {{-- POS Settings --}}
                <div class="col-span-2 md:col-span-1 space-y-3">
                    <div class="p-4 rounded-xl" style="background:rgb(var(--brand-500) / 0.06);border:1px solid rgb(var(--brand-500) / 0.15);">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="hidden" name="show_in_pos" value="0">
                            <input type="checkbox" name="show_in_pos" value="1"
                                   @checked(old('show_in_pos', true))
                                   class="w-5 h-5 rounded accent-crystal-600">
                            <div>
                                <p class="text-sm font-semibold" style="color:var(--text-primary)">Show in POS Visual Grid</p>
                                <p class="text-xs" style="color:var(--text-muted)">Appears in the POS click-to-add grid</p>
                            </div>
                        </label>
                    </div>
                    <p class="text-xs" style="color:var(--text-muted)">
                        <i class="ph ph-info"></i>
                        In keyboard/scanner mode, all active products are always searchable by SKU or name.
                    </p>
                </div>
            </div>
        </div>

        {{-- First Batch (products only) --}}
        <template x-if="type==='product'">
        <div class="glass-card p-6 space-y-4">
            <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                <i class="ph ph-package" style="font-size:18px;color:rgb(var(--brand-600));"></i> First Batch / Inventory
            </h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Batch Number *</label>
                    <input type="text" name="batch_number" value="{{ old('batch_number', 'BATCH-001') }}" required class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Purchase Date *</label>
                    <input type="date" name="purchase_date" value="{{ old('purchase_date', now()->toDateString()) }}" required class="input-crystal">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Cost Price *</label>
                    <input type="number" name="cost_price" value="{{ old('cost_price') }}" step="0.01" min="0" required class="input-crystal" placeholder="0.00">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Selling Price *</label>
                    <input type="number" name="selling_price" value="{{ old('selling_price') }}" step="0.01" min="0" required class="input-crystal" placeholder="0.00">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Quantity *</label>
                    <input type="number" name="quantity" value="{{ old('quantity') }}" min="0" required class="input-crystal" placeholder="0">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Supplier</label>
                    <input type="text" name="supplier" value="{{ old('supplier') }}" class="input-crystal" placeholder="Supplier name">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Expiry Date (optional)</label>
                    <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="input-crystal">
                </div>
            </div>
        </div>
        </template>

        <div class="flex gap-3">
            <button type="submit" class="btn-crystal btn-lg flex items-center gap-2">
                <i class="ph ph-check-circle" style="font-size:18px;"></i>
                <span x-text="type==='service' ? 'Create Service' : 'Create Product'"></span>
            </button>
            <a href="{{ route('products.index', ['type' => $isServiceDefault ? 'service' : 'product']) }}" class="btn-outline btn-lg">Cancel</a>
        </div>
    </form>

    {{-- Add Category Modal --}}
    <div x-show="showCatModal" class="modal-overlay" x-transition>
        <div class="modal-box max-w-md">
            <div class="modal-header">
                <h3 class="font-bold text-base" style="color:var(--text-primary)">Add New Category</h3>
                <button @click="showCatModal=false" class="text-2xl leading-none hover:opacity-60">&times;</button>
            </div>
            <div class="modal-body space-y-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Category Name *</label>
                    <input type="text" x-model="newCat.name" @input="autoPrefix()" class="input-crystal" placeholder="e.g. Dinnerware">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">SKU Prefix *
                        <span class="font-normal opacity-60">(used for auto-generating SKUs)</span>
                    </label>
                    <input type="text" x-model="newCat.sku_prefix" maxlength="8" class="input-crystal uppercase"
                           placeholder="e.g. DIN" style="text-transform:uppercase;">
                    <p class="text-xs mt-1" style="color:var(--text-muted)">Example SKU: <strong x-text="(newCat.sku_prefix||'XXX')+'-0001'"></strong></p>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Color</label>
                    <div class="flex gap-2 flex-wrap">
                        @foreach(['purple','blue','emerald','amber','rose','cyan','indigo','orange'] as $color)
                        <button type="button"
                                @click="newCat.color='{{ $color }}'"
                                :class="newCat.color==='{{ $color }}' ? 'ring-2 ring-offset-2 ring-crystal-500' : ''"
                                class="w-8 h-8 rounded-lg flex-shrink-0"
                                style="background:{{ match($color){ 'purple'=>'#7c3aed','blue'=>'#2563eb','emerald'=>'#059669','amber'=>'#d97706','rose'=>'#e11d48','cyan'=>'#0891b2','indigo'=>'#4338ca','orange'=>'#ea580c' } }}">
                        </button>
                        @endforeach
                    </div>
                </div>
                <div x-show="catError" class="text-xs text-rose-500" x-text="catError"></div>
            </div>
            <div class="modal-footer">
                <button @click="showCatModal=false" class="btn-outline">Cancel</button>
                <button @click="saveCategory()" :disabled="catSaving"
                        class="btn-crystal flex items-center gap-2">
                    <i class="ph ph-plus-circle" style="font-size:16px;"></i>
                    <span x-text="catSaving ? 'Saving…' : 'Add Category'"></span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function productForm() {
    return {
        type: '{{ $isServiceDefault ? 'service' : 'product' }}',
        selectedCategory: '{{ old('category_id', '') }}',
        sku: '{{ old('sku', '') }}',
        imagePreview: null,
        showCatModal: false,
        newCategories: [],
        newCat: { name: '', sku_prefix: '', color: 'purple' },
        catError: '',
        catSaving: false,

        init() {
            if (this.selectedCategory) this.fetchSku();
        },

        autoPrefix() {
            const words = this.newCat.name.replace(/[^a-zA-Z\s]/g,'').trim().split(/\s+/);
            if (words.length === 1) {
                this.newCat.sku_prefix = words[0].substring(0, 4).toUpperCase();
            } else {
                this.newCat.sku_prefix = words.map(w => w[0]).join('').substring(0,4).toUpperCase();
            }
        },

        async fetchSku() {
            if (!this.selectedCategory) return;
            try {
                const res = await fetch(`/categories/${this.selectedCategory}/generate-sku`, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
                });
                const data = await res.json();
                if (data.sku) this.sku = data.sku;
            } catch(e) {}
        },

        async saveCategory() {
            this.catError = '';
            if (!this.newCat.name || !this.newCat.sku_prefix) {
                this.catError = 'Name and SKU prefix are required.';
                return;
            }
            this.catSaving = true;
            try {
                const res = await fetch('{{ route('categories.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ name: this.newCat.name, sku_prefix: this.newCat.sku_prefix.toUpperCase(), color: this.newCat.color }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.catError = data.message || Object.values(data.errors||{})[0]?.[0] || 'Error saving category.';
                } else {
                    this.newCategories.push(data.category);
                    this.selectedCategory = String(data.category.id);
                    this.showCatModal = false;
                    this.newCat = { name: '', sku_prefix: '', color: 'purple' };
                    await this.fetchSku();
                }
            } catch(e) {
                this.catError = 'Network error. Please try again.';
            }
            this.catSaving = false;
        },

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
