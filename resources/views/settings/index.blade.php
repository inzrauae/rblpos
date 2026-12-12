@extends('layouts.app')
@section('title','Settings')
@section('page_title','Settings')
@section('page_subtitle','Shop configuration, POS & receipt management')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-4 gap-5" x-data="{ tab: new URLSearchParams(location.search).get('tab') || 'general' }">

    {{-- Tab Sidebar --}}
    <div class="glass-card p-3 h-fit space-y-1 lg:col-span-1">
        @php
        $tabs = [
            ['general',   'ph-storefront',      'Shop Info'],
            ['logo',      'ph-image',           'Logo & Branding'],
            ['pos',       'ph-keyboard',        'POS Settings'],
            ['tax',       'ph-currency-dollar', 'Tax & Currency'],
            ['receipt',   'ph-receipt',         'Receipt'],
            ['loyalty',   'ph-gift',            'Loyalty Program'],
            ['categories','ph-folders',         'Categories'],
        ];
        @endphp
        @foreach($tabs as [$t, $icon, $label])
        <button @click="tab='{{ $t }}'"
                :class="tab==='{{ $t }}' ? 'btn-crystal w-full justify-start gap-3' : 'btn-outline w-full justify-start gap-3'">
            <i class="ph {{ $icon }}" style="font-size:15px;"></i> {{ $label }}
        </button>
        @endforeach
    </div>

    {{-- Settings Panels --}}
    <div class="lg:col-span-3 space-y-4">

        {{-- SHOP INFO --}}
        <div x-show="tab==='general'" x-transition>
            <form method="POST" action="{{ route('settings.update') }}" class="glass-card p-6 space-y-4">
                @csrf @method('PUT')
                <input type="hidden" name="group" value="general">
                <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                    <i class="ph ph-storefront" style="font-size:18px;color:rgb(var(--brand-600));"></i> Shop Information
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Shop Name *</label>
                        <input type="text" name="settings[shop_name]" value="{{ $settings['shop_name'] ?? '' }}" required class="input-crystal" placeholder="My Shop">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Address</label>
                        <textarea name="settings[shop_address]" rows="2" class="input-crystal" placeholder="123 Main Street, Colombo 03">{{ $settings['shop_address'] ?? '' }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Phone</label>
                        <input type="tel" name="settings[shop_phone]" value="{{ $settings['shop_phone'] ?? '' }}" class="input-crystal" placeholder="+94 11 234 5678">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Email</label>
                        <input type="email" name="settings[shop_email]" value="{{ $settings['shop_email'] ?? '' }}" class="input-crystal" placeholder="info@shop.lk">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Website</label>
                        <input type="url" name="settings[shop_website]" value="{{ $settings['shop_website'] ?? '' }}" class="input-crystal" placeholder="https://shop.lk">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Tax / Business Reg. No. <span class="font-normal opacity-60">(shown on invoices)</span></label>
                        <input type="text" name="settings[tax_number]" value="{{ $settings['tax_number'] ?? '' }}" class="input-crystal" placeholder="e.g. VAT 123456789">
                    </div>
                </div>
                <button type="submit" class="btn-crystal flex items-center gap-2">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> Save Shop Info
                </button>
            </form>
        </div>

        {{-- LOGO --}}
        <div x-show="tab==='logo'" x-transition x-data="logoUpload()">
            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="glass-card p-6 space-y-5">
                @csrf @method('PUT')
                <input type="hidden" name="group" value="logo">
                <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                    <i class="ph ph-image" style="font-size:18px;color:rgb(var(--brand-600));"></i> Logo & Branding
                </h3>
                <div class="flex items-start gap-6">
                    <div class="flex-shrink-0">
                        <p class="text-xs font-semibold mb-2" style="color:var(--text-muted)">Current Logo</p>
                        <div class="w-32 h-32 rounded-2xl flex items-center justify-center border-2 border-dashed overflow-hidden" style="border-color:var(--border);">
                            @if(!empty($settings['logo_path']))
                            <img src="{{ asset('storage/'.$settings['logo_path']) }}" class="w-full h-full object-contain p-2">
                            @else
                            <div class="text-center"><i class="ph ph-image" style="font-size:32px;color:var(--text-muted);"></i><p class="text-xs mt-1" style="color:var(--text-muted)">No logo</p></div>
                            @endif
                        </div>
                    </div>
                    <div class="flex-1 space-y-3">
                        <p class="text-xs font-semibold" style="color:var(--text-muted)">Upload New Logo</p>
                        <div class="border-2 border-dashed rounded-xl p-5 text-center cursor-pointer hover:border-crystal-400 transition-colors" style="border-color:var(--border);" @click="$refs.logoInput.click()">
                            <template x-if="!preview">
                                <div><i class="ph ph-upload-simple" style="font-size:28px;color:var(--text-muted);"></i><p class="text-xs mt-1" style="color:var(--text-muted)">JPG, PNG, SVG — max 2MB</p></div>
                            </template>
                            <template x-if="preview">
                                <img :src="preview" class="h-20 mx-auto object-contain rounded">
                            </template>
                        </div>
                        <input type="file" name="logo" accept="image/*" x-ref="logoInput" class="hidden" @change="previewLogo($event)">
                    </div>
                </div>
                <button type="submit" class="btn-crystal flex items-center gap-2">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> Upload Logo
                </button>
            </form>
        </div>

        {{-- POS SETTINGS --}}
        <div x-show="tab==='pos'" x-transition>
            <form method="POST" action="{{ route('settings.update') }}" class="glass-card p-6 space-y-5">
                @csrf @method('PUT')
                <input type="hidden" name="group" value="pos">
                <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                    <i class="ph ph-keyboard" style="font-size:18px;color:rgb(var(--brand-600));"></i> POS Terminal Settings
                </h3>
                <div>
                    <p class="text-xs font-semibold mb-3" style="color:var(--text-muted)">POS View Mode</p>
                    <div class="grid grid-cols-2 gap-3" x-data="{ posMode: '{{ $settings['pos_view_mode'] ?? 'visual' }}' }">
                        <input type="hidden" name="settings[pos_view_mode]" :value="posMode">
                        <div class="cursor-pointer" @click="posMode='visual'">
                            <div class="p-4 rounded-xl border-2 transition-all"
                                 :class="posMode==='visual' ? 'border-crystal-500 bg-crystal-50 dark:bg-crystal-900/20' : ''"
                                 :style="posMode!=='visual' ? 'border-color:var(--border)' : ''">
                                <div class="flex items-center gap-3 mb-2">
                                    <i class="ph ph-grid-four" style="font-size:22px;color:rgb(var(--brand-600));"></i>
                                    <span class="font-semibold text-sm" style="color:var(--text-primary)">Visual Grid</span>
                                    <i x-show="posMode==='visual'" class="ph ph-check-circle ml-auto" style="font-size:18px;color:rgb(var(--brand-600));"></i>
                                </div>
                                <p class="text-xs" style="color:var(--text-muted)">Product cards with images. Click to add to cart.</p>
                            </div>
                        </div>
                        <div class="cursor-pointer" @click="posMode='keyboard'">
                            <div class="p-4 rounded-xl border-2 transition-all"
                                 :class="posMode==='keyboard' ? 'border-crystal-500 bg-crystal-50 dark:bg-crystal-900/20' : ''"
                                 :style="posMode!=='keyboard' ? 'border-color:var(--border)' : ''">
                                <div class="flex items-center gap-3 mb-2">
                                    <i class="ph ph-keyboard" style="font-size:22px;color:rgb(var(--brand-600));"></i>
                                    <span class="font-semibold text-sm" style="color:var(--text-primary)">Traditional / Scanner</span>
                                    <i x-show="posMode==='keyboard'" class="ph ph-check-circle ml-auto" style="font-size:18px;color:rgb(var(--brand-600));"></i>
                                </div>
                                <p class="text-xs" style="color:var(--text-muted)">No product grid. Scan barcode or type SKU / name. Large cart table. Best for barcode scanners.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Grid Columns (Visual mode)</label>
                        <select name="settings[pos_items_per_row]" class="input-crystal">
                            @foreach([3=>'3 per row',4=>'4 per row',5=>'5 per row',6=>'6 per row'] as $v=>$l)
                            <option value="{{ $v }}" @selected(($settings['pos_items_per_row'] ?? 4)==$v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-2 pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="settings[pos_show_sku]" value="1" @checked(($settings['pos_show_sku'] ?? '1')==='1') class="w-4 h-4 accent-crystal-600">
                            <span class="text-sm" style="color:var(--text-primary)">Show SKU on product card</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="settings[pos_show_stock]" value="1" @checked(($settings['pos_show_stock'] ?? '1')==='1') class="w-4 h-4 accent-crystal-600">
                            <span class="text-sm" style="color:var(--text-primary)">Show stock count on card</span>
                        </label>
                    </div>
                </div>
                <div class="p-4 rounded-xl" style="background:rgba(59,130,246,0.06);border:1px solid rgba(59,130,246,0.2);">
                    <p class="text-xs font-semibold mb-2" style="color:#2563eb;"><i class="ph ph-keyboard"></i> Keyboard Mode Shortcuts</p>
                    <div class="grid grid-cols-3 gap-x-4 gap-y-1 text-xs" style="color:var(--text-muted)">
                        <div><kbd class="px-1.5 py-0.5 rounded font-mono border text-[10px]" style="border-color:var(--border)">F1</kbd> Open payment</div>
                        <div><kbd class="px-1.5 py-0.5 rounded font-mono border text-[10px]" style="border-color:var(--border)">F2</kbd> Clear cart</div>
                        <div><kbd class="px-1.5 py-0.5 rounded font-mono border text-[10px]" style="border-color:var(--border)">F3</kbd> Focus scanner</div>
                        <div><kbd class="px-1.5 py-0.5 rounded font-mono border text-[10px]" style="border-color:var(--border)">Enter</kbd> Add scanned item</div>
                        <div><kbd class="px-1.5 py-0.5 rounded font-mono border text-[10px]" style="border-color:var(--border)">Esc</kbd> Close modal</div>
                        <div><kbd class="px-1.5 py-0.5 rounded font-mono border text-[10px]" style="border-color:var(--border)">Tab</kbd> Navigate</div>
                    </div>
                </div>
                <button type="submit" class="btn-crystal flex items-center gap-2">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> Save POS Settings
                </button>
            </form>
        </div>

        {{-- TAX & CURRENCY --}}
        <div x-show="tab==='tax'" x-transition>
            <form method="POST" action="{{ route('settings.update') }}" class="glass-card p-6 space-y-4">
                @csrf @method('PUT')
                <input type="hidden" name="group" value="tax">
                <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                    <i class="ph ph-currency-dollar" style="font-size:18px;color:rgb(var(--brand-600));"></i> Tax & Currency
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Currency Symbol</label>
                        <input type="text" name="settings[currency_symbol]" value="{{ $settings['currency_symbol'] ?? 'Rs.' }}" class="input-crystal" placeholder="Rs.">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Currency Code</label>
                        <input type="text" name="settings[currency_code]" value="{{ $settings['currency_code'] ?? 'LKR' }}" class="input-crystal" placeholder="LKR">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Tax Rate (%)</label>
                        <input type="number" name="settings[tax_rate]" value="{{ $settings['tax_rate'] ?? '0' }}" step="0.01" min="0" max="100" class="input-crystal">
                    </div>
                    <div class="flex items-center gap-2 pt-5">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="settings[tax_enabled]" value="1" @checked(($settings['tax_enabled'] ?? '0') === '1') class="w-4 h-4 accent-crystal-600">
                            <span class="text-sm" style="color:var(--text-primary)">Enable Tax</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Tax Label</label>
                        <input type="text" name="settings[tax_label]" value="{{ $settings['tax_label'] ?? 'VAT' }}" class="input-crystal" placeholder="VAT">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Default Low Stock Alert</label>
                        <input type="number" name="settings[low_stock_default]" value="{{ $settings['low_stock_default'] ?? '5' }}" min="0" class="input-crystal">
                    </div>
                </div>
                <button type="submit" class="btn-crystal flex items-center gap-2">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> Save Tax & Currency
                </button>
            </form>
        </div>

        {{-- RECEIPT --}}
        <div x-show="tab==='receipt'" x-transition>
            <form method="POST" action="{{ route('settings.update') }}" class="glass-card p-6 space-y-4">
                @csrf @method('PUT')
                <input type="hidden" name="group" value="receipt">
                <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                    <i class="ph ph-receipt" style="font-size:18px;color:rgb(var(--brand-600));"></i> Receipt Settings
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Paper Size</label>
                        <select name="settings[receipt_paper_size]" class="input-crystal">
                            @foreach(['58mm'=>'58mm (Narrow)','80mm'=>'80mm (Standard)','A4'=>'A4 (Full Page)'] as $v=>$l)
                            <option value="{{ $v }}" @selected(($settings['receipt_paper_size'] ?? '80mm')===$v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Print Copies</label>
                        <input type="number" name="settings[receipt_copies]" value="{{ $settings['receipt_copies'] ?? '1' }}" min="1" max="5" class="input-crystal">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Receipt Header</label>
                        <textarea name="settings[receipt_header]" rows="2" class="input-crystal" placeholder="Text printed at the top of receipt">{{ $settings['receipt_header'] ?? '' }}</textarea>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Receipt Footer</label>
                        <textarea name="settings[receipt_footer]" rows="2" class="input-crystal" placeholder="Thank you for your purchase!">{{ $settings['receipt_footer'] ?? '' }}</textarea>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Invoice Terms / Notes <span class="font-normal opacity-60">(printed at the bottom of A4 invoices)</span></label>
                        <textarea name="settings[invoice_terms]" rows="3" class="input-crystal" placeholder="e.g. Payment due on receipt. Goods sold are not returnable after 7 days.">{{ $settings['invoice_terms'] ?? '' }}</textarea>
                    </div>
                    <div class="col-span-2 space-y-2">
                        <p class="text-xs font-semibold" style="color:var(--text-muted)">Options</p>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="settings[receipt_show_logo]" value="1" @checked(($settings['receipt_show_logo'] ?? '1') === '1') class="w-4 h-4 accent-crystal-600">
                            <span class="text-sm" style="color:var(--text-primary)">Show shop logo on receipt</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="settings[receipt_show_tax]" value="1" @checked(($settings['receipt_show_tax'] ?? '1') === '1') class="w-4 h-4 accent-crystal-600">
                            <span class="text-sm" style="color:var(--text-primary)">Show tax breakdown on receipt</span>
                        </label>
                    </div>
                </div>
                {{-- Receipt Preview --}}
                <div class="rounded-xl p-5 font-mono text-xs leading-relaxed" style="background:rgba(0,0,0,0.04);border:1px solid var(--border);">
                    <div class="text-center space-y-1 border-b pb-2 mb-2" style="border-color:var(--border);">
                        @if(!empty($settings['logo_path']))<img src="{{ asset('storage/'.$settings['logo_path']) }}" class="h-10 mx-auto object-contain mb-1">@endif
                        <p class="font-bold" style="color:var(--text-primary)">{{ $settings['shop_name'] ?? 'Shop Name' }}</p>
                        <p style="color:var(--text-muted)">{{ $settings['shop_address'] ?? '123 Main St' }}</p>
                        @if(!empty($settings['receipt_header']))<p class="italic" style="color:var(--text-muted)">{{ $settings['receipt_header'] }}</p>@endif
                    </div>
                    <div class="space-y-0.5" style="color:var(--text-primary);">
                        <div class="flex justify-between"><span>Bone China Plate x2</span><span>Rs. 500.00</span></div>
                        <div class="flex justify-between"><span>Vase Set x1</span><span>Rs. 250.00</span></div>
                    </div>
                    <div class="border-t mt-2 pt-2" style="border-color:var(--border);">
                        <div class="flex justify-between font-bold" style="color:var(--text-primary)"><span>TOTAL</span><span>Rs. 750.00</span></div>
                    </div>
                    <div class="text-center mt-2 italic" style="color:var(--text-muted);">{{ $settings['receipt_footer'] ?? 'Thank you for your purchase!' }}</div>
                </div>
                <button type="submit" class="btn-crystal flex items-center gap-2">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> Save Receipt Settings
                </button>
            </form>
        </div>

        {{-- LOYALTY --}}
        <div x-show="tab==='loyalty'" x-transition>
            <form method="POST" action="{{ route('settings.update') }}" class="glass-card p-6 space-y-4">
                @csrf @method('PUT')
                <input type="hidden" name="group" value="loyalty">
                <h3 class="font-bold text-base flex items-center gap-2" style="color:var(--text-primary)">
                    <i class="ph ph-gift" style="font-size:18px;color:rgb(var(--brand-600));"></i> Loyalty Program
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Points per Currency Unit</label>
                        <input type="number" name="settings[loyalty_points_rate]" value="{{ $settings['loyalty_points_rate'] ?? '1' }}" step="0.1" min="0" class="input-crystal">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Points Redemption Rate</label>
                        <input type="number" name="settings[loyalty_redemption_rate]" value="{{ $settings['loyalty_redemption_rate'] ?? '0.01' }}" step="0.001" min="0" class="input-crystal">
                    </div>
                    <div class="col-span-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="settings[loyalty_enabled]" value="1" @checked(($settings['loyalty_enabled'] ?? '1') === '1') class="w-4 h-4 accent-crystal-600">
                            <span class="text-sm" style="color:var(--text-primary)">Enable Loyalty Program</span>
                        </label>
                    </div>
                </div>
                <div class="p-4 rounded-xl" style="background:rgb(var(--brand-500) / 0.05);border:1px solid rgb(var(--brand-500) / 0.1);">
                    <p class="text-xs font-semibold mb-3" style="color:var(--text-muted)">Customer Tier Thresholds (Total Spent)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @foreach([['silver_threshold','Silver','#6b7280'],['gold_threshold','Gold','#d97706'],['platinum_threshold','Platinum','#7c3aed']] as [$k,$l,$c])
                        <div>
                            <label class="block text-xs mb-1 font-semibold" style="color:{{ $c }}">{{ $l }}</label>
                            <input type="number" name="settings[{{ $k }}]" value="{{ $settings[$k] ?? '' }}" class="input-crystal py-2" placeholder="0.00">
                        </div>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="btn-crystal flex items-center gap-2">
                    <i class="ph ph-floppy-disk" style="font-size:15px;"></i> Save Loyalty Settings
                </button>
            </form>
        </div>

        {{-- CATEGORIES --}}
        <div x-show="tab==='categories'" x-transition x-data="categoryManager()">
            <div class="glass-card overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color:var(--border)">
                    <h3 class="font-bold text-sm flex items-center gap-2" style="color:var(--text-primary)">
                        <i class="ph ph-folders" style="font-size:16px;color:rgb(var(--brand-600));"></i> Product Categories
                    </h3>
                    <button @click="showAddForm=!showAddForm" class="btn-crystal btn-sm flex items-center gap-1.5">
                        <i class="ph ph-plus" style="font-size:13px;"></i> Add Category
                    </button>
                </div>
                <div x-show="showAddForm" x-transition class="p-5 border-b" style="border-color:var(--border);background:rgb(var(--brand-500) / 0.03);">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Category Name *</label>
                            <input type="text" x-model="newCat.name" @input="autoPrefix()" class="input-crystal py-2" placeholder="e.g. Dinnerware">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">SKU Prefix * <span class="font-normal opacity-60">(max 8)</span></label>
                            <input type="text" x-model="newCat.sku_prefix" maxlength="8" class="input-crystal py-2 uppercase" placeholder="e.g. DIN" style="text-transform:uppercase;">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-muted)">Color</label>
                            <div class="flex gap-1.5">
                                @foreach(['#7c3aed','#2563eb','#059669','#d97706','#e11d48','#0891b2'] as $color)
                                <button type="button" @click="newCat.color='{{ $color }}'" :class="newCat.color==='{{ $color }}' ? 'ring-2 ring-offset-1 ring-crystal-500' : ''" class="w-7 h-7 rounded-lg" style="background:{{ $color }}"></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <p class="text-xs mt-2" style="color:var(--text-muted)">Example SKU: <strong x-text="(newCat.sku_prefix||'CAT').toUpperCase()+'-0001'"></strong></p>
                    <div x-show="addError" class="text-xs text-rose-500 mt-1" x-text="addError"></div>
                    <div class="flex gap-2 mt-3">
                        <button @click="saveCategory()" :disabled="saving" class="btn-crystal btn-sm flex items-center gap-1.5">
                            <i class="ph ph-plus-circle" style="font-size:13px;"></i>
                            <span x-text="saving ? 'Saving…' : 'Add Category'"></span>
                        </button>
                        <button @click="showAddForm=false" class="btn-outline btn-sm">Cancel</button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead><tr><th>Name</th><th>SKU Prefix</th><th class="text-center">Products</th><th class="text-center">Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach($categories as $cat)
                            <tr x-data="{ editing: false, name: '{{ addslashes($cat->name) }}', prefix: '{{ $cat->sku_prefix }}' }">
                                <td>
                                    <span x-show="!editing" class="font-semibold" style="color:var(--text-primary)">{{ $cat->name }}</span>
                                    <input x-show="editing" type="text" x-model="name" class="input-crystal py-1 text-sm w-36">
                                </td>
                                <td>
                                    <span x-show="!editing" class="font-mono text-sm px-2 py-0.5 rounded" style="background:rgb(var(--brand-600) / 0.1);color:rgb(var(--brand-600));">{{ $cat->sku_prefix ?? '—' }}</span>
                                    <input x-show="editing" type="text" x-model="prefix" maxlength="8" class="input-crystal py-1 text-sm uppercase w-24" style="text-transform:uppercase;">
                                </td>
                                <td class="text-center text-sm" style="color:var(--text-muted)">{{ $cat->products_count }}</td>
                                <td class="text-center">{!! $cat->is_active ? '<span class="badge badge-success" style="font-size:10px;">Active</span>' : '<span class="badge badge-gray" style="font-size:10px;">Inactive</span>' !!}</td>
                                <td class="flex items-center gap-2">
                                    <button x-show="!editing" @click="editing=true" class="btn-outline btn-sm"><i class="ph ph-pencil" style="font-size:13px;"></i></button>
                                    <button x-show="editing" @click="updateCat({{ $cat->id }}, '{{ route('categories.update', $cat) }}')" class="btn-crystal btn-sm"><i class="ph ph-check" style="font-size:13px;"></i></button>
                                    <button x-show="editing" @click="editing=false" class="btn-outline btn-sm"><i class="ph ph-x" style="font-size:13px;"></i></button>
                                    @if($cat->products_count > 0)
                                    <button type="button" @click="alert('This category has {{ $cat->products_count }} products. Reassign them first.')" class="btn-danger btn-sm opacity-50 cursor-not-allowed"><i class="ph ph-trash" style="font-size:13px;"></i></button>
                                    @else
                                    <button type="button" @click="deleteCat({{ $cat->id }}, '{{ route('categories.destroy', $cat) }}')" class="btn-danger btn-sm"><i class="ph ph-trash" style="font-size:13px;"></i></button>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function logoUpload() {
    return {
        preview: null,
        previewLogo(event) {
            const file = event.target.files[0];
            if (file) { const reader = new FileReader(); reader.onload = e => this.preview = e.target.result; reader.readAsDataURL(file); }
        },
    };
}
function categoryManager() {
    return {
        showAddForm: false, saving: false, addError: '',
        newCat: { name: '', sku_prefix: '', color: '#7c3aed' },
        autoPrefix() {
            const words = this.newCat.name.replace(/[^a-zA-Z\s]/g,'').trim().split(/\s+/);
            this.newCat.sku_prefix = (words.length === 1 ? words[0].substring(0,4) : words.map(w=>w[0]).join('').substring(0,4)).toUpperCase();
        },
        async saveCategory() {
            this.addError = '';
            if (!this.newCat.name || !this.newCat.sku_prefix) { this.addError = 'Name and SKU prefix required.'; return; }
            this.saving = true;
            const res = await fetch('{{ route('categories.store') }}', { method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}, body:JSON.stringify({name:this.newCat.name,sku_prefix:this.newCat.sku_prefix.toUpperCase(),color:this.newCat.color}) });
            const data = await res.json();
            if (!res.ok) { this.addError = data.message || Object.values(data.errors||{})[0]?.[0] || 'Error'; } else { window.location.reload(); }
            this.saving = false;
        },
        async updateCat(id, url) {
            const row = this.$el.closest('tr');
            const name = row.querySelector('[x-model="name"]').value;
            const prefix = row.querySelector('[x-model="prefix"]').value;
            const res = await fetch(url, { method:'PUT', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}, body:JSON.stringify({name, sku_prefix:prefix, color:'rgb(var(--brand-600))', is_active:true}) });
            const data = await res.json();
            if (data.success) window.location.reload(); else alert(data.message||'Error updating.');
        },
        async deleteCat(id, url) {
            if (!confirm('Delete this category?')) return;
            const res = await fetch(url, { method:'DELETE', headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content} });
            const data = await res.json();
            if (data.success) window.location.reload(); else alert(data.error||'Error deleting.');
        },
    };
}
</script>
@endpush
