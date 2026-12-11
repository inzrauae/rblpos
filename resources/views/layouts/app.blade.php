<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="appShell()"
      x-init="init()"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $settings['shop_name'] ?? 'My Shop' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/rbl-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/rbl-icon.png') }}">
    <script>
        // Dark is the default theme; apply it before first paint so there is no light flash.
        try { if (localStorage.getItem('posTheme') !== 'light') document.documentElement.classList.add('dark'); }
        catch (e) { document.documentElement.classList.add('dark'); }

        // Brand colours for <canvas> charts, which cannot read CSS variables directly.
        window.themeColor = function (name, alpha = 1) {
            const rgb = getComputedStyle(document.documentElement).getPropertyValue('--' + name).trim().split(/\s+/).join(',');
            return `rgba(${rgb},${alpha})`;
        };
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/bold/style.css">
    <style>
        #app-root { display:flex; min-height:100vh; background:var(--bg-page); }
        .sidebar { width:260px; min-height:100vh; flex-shrink:0; transition:width .3s; }
        .sidebar.collapsed { width:72px; }
        .sidebar.collapsed .nav-label,
        .sidebar.collapsed .nav-section-label,
        .sidebar.collapsed .sidebar-logo-text,
        .sidebar.collapsed .sidebar-user-info { display:none; }
        .sidebar.collapsed .nav-item { justify-content:center; padding:10px; }
        .main-area { flex:1; overflow-x:hidden; }
        @media (max-width:768px) {
            .sidebar { position:fixed; z-index:50; transform:translateX(-100%); }
            .sidebar.mobile-open { transform:translateX(0); }
        }
        .nav-icon { font-size:18px; flex-shrink:0; line-height:1; color:rgba(255,255,255,0.7); }
        .nav-item.active .nav-icon,
        .nav-item:hover .nav-icon { color:#fff; }
    </style>
</head>
<body>
<div id="app-root">

    {{-- ════════════════════════════════════ SIDEBAR ════════════════════════════════════ --}}
    <aside class="sidebar sidebar-bg relative overflow-hidden"
           :class="{ 'collapsed': sidebarCollapsed, 'mobile-open': mobileSidebarOpen }">

        {{-- Crystal orb decorations --}}
        <div style="position:absolute;top:-60px;left:-40px;width:200px;height:200px;background:rgba(255,255,255,0.07);border-radius:50%;pointer-events:none;"></div>
        <div style="position:absolute;bottom:80px;right:-60px;width:180px;height:180px;background:rgb(var(--info) / 0.08);border-radius:50%;pointer-events:none;"></div>

        <div class="flex flex-col h-full relative z-10">

            {{-- Logo --}}
            <div class="px-5 py-4 border-b border-white/10" style="border-bottom-color:var(--sidebar-accent);border-bottom-width:2px;">
                {{-- Full wordmark when expanded --}}
                <div class="sidebar-logo-text text-center">
                    <img src="{{ asset('images/rbl-logo.svg') }}" alt="{{ $settings['shop_name'] ?? 'RBL Marketing Agency' }}"
                         class="mx-auto" style="height:84px;width:auto;">
                    <div class="text-[10px] font-bold uppercase tracking-[0.2em] mt-1" style="color:var(--sidebar-accent);">Point of Sale</div>
                </div>
                {{-- Icon only when collapsed --}}
                <img x-show="sidebarCollapsed" x-cloak src="{{ asset('images/rbl-icon.png') }}" alt="RBL"
                     class="w-10 h-10 rounded-xl object-cover mx-auto" style="box-shadow:0 0 0 1px rgba(255,255,255,0.15);">
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">

                <p class="nav-section-label px-4 mb-2 text-white/40 text-[10px] font-bold uppercase tracking-widest">Main</p>

                <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="ph ph-squares-four nav-icon"></i>
                    <span class="nav-label">Dashboard</span>
                </a>
                <a href="{{ route('pos.index') }}" class="nav-item {{ request()->routeIs('pos.*') ? 'active' : '' }}">
                    <i class="ph ph-storefront nav-icon"></i>
                    <span class="nav-label">POS Terminal</span>
                </a>
                <a href="{{ route('orders.index') }}" class="nav-item {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                    <i class="ph ph-receipt nav-icon"></i>
                    <span class="nav-label">Orders &amp; Invoices</span>
                </a>

                <p class="nav-section-label px-4 mt-5 mb-2 text-white/40 text-[10px] font-bold uppercase tracking-widest">Catalogue</p>

@if(auth()->user()?->isManager())
                <a href="{{ route('products.index', ['type' => 'product']) }}" class="nav-item {{ request()->routeIs('products.*') && request('type') !== 'service' ? 'active' : '' }}">
                    <i class="ph ph-cube nav-icon"></i>
                    <span class="nav-label">Products</span>
                </a>
                <a href="{{ route('products.index', ['type' => 'service']) }}" class="nav-item {{ request()->routeIs('products.*') && request('type') === 'service' ? 'active' : '' }}">
                    <i class="ph ph-hand-heart nav-icon"></i>
                    <span class="nav-label">Services</span>
                </a>
                <a href="{{ route('services.dashboard') }}" class="nav-item {{ request()->routeIs('services.dashboard') ? 'active' : '' }}">
                    <i class="ph ph-chart-line-up nav-icon"></i>
                    <span class="nav-label">Services Dashboard</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="nav-item {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                    <i class="ph ph-warehouse nav-icon"></i>
                    <span class="nav-label">Inventory</span>
                </a>
                @endif

                <p class="nav-section-label px-4 mt-5 mb-2 text-white/40 text-[10px] font-bold uppercase tracking-widest">Operations</p>

                <a href="{{ route('returns.index') }}" class="nav-item {{ request()->routeIs('returns.*') ? 'active' : '' }}">
                    <i class="ph ph-arrow-counter-clockwise nav-icon"></i>
                    <span class="nav-label">Returns</span>
                </a>
                @if(auth()->user()?->isManager())
                <a href="{{ route('damage.index') }}" class="nav-item {{ request()->routeIs('damage.*') ? 'active' : '' }}">
                    <i class="ph ph-warning nav-icon"></i>
                    <span class="nav-label">Damage Stock</span>
                </a>
                @endif
                <a href="{{ route('customers.index') }}" class="nav-item {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                    <i class="ph ph-users nav-icon"></i>
                    <span class="nav-label">Customers</span>
                </a>
                @if(auth()->user()?->isManager())

                <p class="nav-section-label px-4 mt-5 mb-2 text-white/40 text-[10px] font-bold uppercase tracking-widest">Purchasing</p>

                <a href="{{ route('suppliers.index') }}" class="nav-item {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                    <i class="ph ph-factory nav-icon"></i>
                    <span class="nav-label">Suppliers</span>
                </a>
                <a href="{{ route('purchase-orders.index') }}" class="nav-item {{ request()->routeIs('purchase-orders.*') ? 'active' : '' }}">
                    <i class="ph ph-clipboard-text nav-icon"></i>
                    <span class="nav-label">Purchase Orders</span>
                </a>
                <a href="{{ route('grn.index') }}" class="nav-item {{ request()->routeIs('grn.*') ? 'active' : '' }}">
                    <i class="ph ph-package nav-icon"></i>
                    <span class="nav-label">GRN</span>
                </a>
                <a href="{{ route('purchase-returns.index') }}" class="nav-item {{ request()->routeIs('purchase-returns.*') ? 'active' : '' }}">
                    <i class="ph ph-arrow-u-up-left nav-icon"></i>
                    <span class="nav-label">Supplier Returns</span>
                </a>
                <a href="{{ route('promotions.index') }}" class="nav-item {{ request()->routeIs('promotions.*') ? 'active' : '' }}">
                    <i class="ph ph-tag nav-icon"></i>
                    <span class="nav-label">Promotions</span>
                </a>

                <p class="nav-section-label px-4 mt-5 mb-2 text-white/40 text-[10px] font-bold uppercase tracking-widest">Insights</p>

                <a href="{{ route('analytics.index') }}" class="nav-item {{ request()->routeIs('analytics.*') ? 'active' : '' }}">
                    <i class="ph ph-chart-line-up nav-icon"></i>
                    <span class="nav-label">Analytics</span>
                </a>
                @endif
                @if(auth()->user()?->isAdmin())
                <a href="{{ route('settings.index') }}" class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i class="ph ph-gear nav-icon"></i>
                    <span class="nav-label">Settings</span>
                </a>
                <a href="{{ route('users.index') }}" class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <i class="ph ph-user-gear nav-icon"></i>
                    <span class="nav-label">Users</span>
                </a>
                @endif
            </nav>

            {{-- User info + Logout --}}
            <div class="px-3 py-3 border-t border-white/10">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0 text-base"
                         style="background:rgba(255,255,255,0.15)">
                        @php $role = auth()->user()?->role; @endphp
                        @if($role==='admin') <i class="ph ph-crown" style="font-size:16px;color:#fff;"></i>
                        @elseif($role==='manager') <i class="ph ph-briefcase" style="font-size:16px;color:#fff;"></i>
                        @else <i class="ph ph-user" style="font-size:16px;color:#fff;"></i> @endif
                    </div>
                    <div class="sidebar-user-info min-w-0">
                        <div class="text-white text-xs font-semibold truncate">{{ auth()->user()?->name ?? 'Guest' }}</div>
                        <div class="text-white/50 text-[10px]">{{ ucfirst(auth()->user()?->role ?? '') }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="sidebar-user-info">
                    @csrf
                    <button class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-white/70 hover:text-white hover:bg-white/10 transition-all text-xs font-medium">
                        <i class="ph ph-sign-out" style="font-size:15px;"></i><span>Sign Out</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Mobile overlay --}}
    <div x-show="mobileSidebarOpen"
         @click="mobileSidebarOpen=false"
         class="fixed inset-0 z-40 bg-black/50 md:hidden"
         x-transition:enter="transition ease-out duration-200"
         x-transition:leave="transition ease-in duration-150"></div>

    {{-- ════════════════════════════════════ MAIN AREA ════════════════════════════════════ --}}
    <div class="main-area flex flex-col">

        {{-- Top Header --}}
        <header class="glass-card sticky top-0 z-30 mx-4 mt-3 mb-0 rounded-2xl px-5 py-3 flex items-center justify-between gap-4"
                style="border-radius:16px;">

            {{-- Left: Hamburger + Page Title --}}
            <div class="flex items-center gap-3">
                <button @click="mobileSidebarOpen=true" class="md:hidden p-2 rounded-lg hover:bg-crystal-100 dark:hover:bg-crystal-900/30 transition-colors">
                    <i class="ph ph-list" style="font-size:22px;"></i>
                </button>
                <button @click="sidebarCollapsed=!sidebarCollapsed" class="hidden md:flex p-2 rounded-lg hover:bg-crystal-100 dark:hover:bg-crystal-900/30 transition-colors">
                    <span style="font-size:18px;" x-text="sidebarCollapsed ? '⏩' : '⏪'"></span>
                </button>
                <div>
                    <h1 class="font-bold text-base" style="color:var(--text-primary)">@yield('page_title', 'Dashboard')</h1>
                    <p class="text-xs" style="color:var(--text-muted)">@yield('page_subtitle', '')</p>
                </div>
            </div>

            {{-- Center: Search (optional per page) --}}
            <div class="flex-1 max-w-xs hidden md:block">
                @yield('header_search')
            </div>

            {{-- Right: Actions --}}
            <div class="flex items-center gap-2">
                @yield('header_actions')

                {{-- Dark mode toggle --}}
                <button @click="toggleDark()"
                        class="w-10 h-10 rounded-xl flex items-center justify-center transition-all duration-200 hover:scale-110"
                        style="background:rgb(var(--brand-500) / 0.1);"
                        :title="darkMode ? 'Light Mode' : 'Dark Mode'">
                    <i :class="darkMode ? 'ph ph-sun' : 'ph ph-moon'" style="font-size:18px;"></i>
                </button>

                {{-- Clock --}}
                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-xs font-bold" style="color:var(--text-primary)" x-text="currentTime"></span>
                    <span class="text-[10px]" style="color:var(--text-muted)">{{ now()->format('d M Y') }}</span>
                </div>
            </div>
        </header>

        {{-- Flash Messages --}}
        @if(session('success'))
        <div class="mx-4 mt-3"
             x-data="{ show: true }" x-show="show" x-transition
             x-init="setTimeout(() => show=false, 4000)">
            <div class="flex items-center gap-3 px-5 py-3 rounded-xl text-sm font-medium"
                 style="background:rgb(var(--success) / 0.12);border:1px solid rgb(var(--success) / 0.3);color:rgb(var(--success));">
                <span>{{ session('success') }}</span>
                <button @click="show=false" class="ml-auto opacity-60 hover:opacity-100">✕</button>
            </div>
        </div>
        @endif
        @if(session('error'))
        <div class="mx-4 mt-3"
             x-data="{ show: true }" x-show="show" x-transition
             x-init="setTimeout(() => show=false, 5000)">
            <div class="flex items-center gap-3 px-5 py-3 rounded-xl text-sm font-medium"
                 style="background:rgb(var(--danger) / 0.10);border:1px solid rgb(var(--danger) / 0.3);color:rgb(var(--danger));">
                <span>{{ session('error') }}</span>
                <button @click="show=false" class="ml-auto opacity-60 hover:opacity-100">✕</button>
            </div>
        </div>
        @endif
        @if(session('info'))
        <div class="mx-4 mt-3"
             x-data="{ show: true }" x-show="show" x-transition
             x-init="setTimeout(() => show=false, 4000)">
            <div class="flex items-center gap-3 px-5 py-3 rounded-xl text-sm font-medium"
                 style="background:rgba(59,130,246,0.10);border:1px solid rgba(59,130,246,0.3);color:#2563eb;">
                <span>{{ session('info') }}</span>
                <button @click="show=false" class="ml-auto opacity-60 hover:opacity-100">✕</button>
            </div>
        </div>
        @endif

        {{-- Page Content --}}
        <main class="flex-1 p-4">
            @yield('content')
        </main>

        {{-- Footer --}}
        <footer class="px-5 py-3 text-center text-xs" style="color:var(--text-muted)">
            {{ $settings['shop_name'] ?? 'My Shop' }} POS &copy; {{ date('Y') }}
        </footer>
    </div>
</div>

<script>
function appShell() {
    return {
        darkMode: (() => { try { return localStorage.getItem('posTheme') !== 'light'; } catch (e) { return true; } })(),
        sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true',
        mobileSidebarOpen: false,
        currentTime: '',

        init() {
            this.applyTheme();
            this.startClock();
            this.$watch('darkMode', () => {
                this.applyTheme();
                try { localStorage.setItem('posTheme', this.darkMode ? 'dark' : 'light'); } catch (e) {}
                if (typeof window.applyChartTheme === 'function') window.applyChartTheme();
            });
            this.$watch('sidebarCollapsed', v => localStorage.setItem('sidebarCollapsed', v));
        },

        applyTheme() {
            if (this.darkMode) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        },

        toggleDark() { this.darkMode = !this.darkMode; },

        startClock() {
            const tick = () => {
                const now = new Date();
                this.currentTime = now.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
            };
            tick();
            setInterval(tick, 1000);
        },
    };
}
</script>

@stack('scripts')
</body>
</html>
