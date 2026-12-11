<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — {{ $settings['shop_name'] ?? 'My Shop' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/rbl-icon.png') }}">
    <script>
        // Same theme preference as the app; dark is the default.
        try { if (localStorage.getItem('posTheme') !== 'light') document.documentElement.classList.add('dark'); }
        catch (e) { document.documentElement.classList.add('dark'); }
    </script>
    @vite(['resources/css/app.css','resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.1/src/bold/style.css">
    <style>
        body {
            min-height: 100vh;
            background: var(--bg-page);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-bg {
            position: fixed; inset: 0; z-index: 0;
            background: linear-gradient(135deg, #0b1e4d 0%, #1e3a8a 45%, #1d4ed8 75%, #0b1e4d 100%);
        }
        .dark .login-bg {
            background: radial-gradient(circle at 20% 10%, #2a0507 0%, #000 45%), linear-gradient(135deg, #000 0%, #0d0d0d 60%, #1a0405 100%);
        }
        .login-input { background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); backdrop-filter:blur(8px); }
        .login-input:focus { border-color: rgb(var(--accent)); box-shadow: 0 0 0 3px rgb(var(--accent) / 0.25); }
        .login-label { color: rgba(255,255,255,0.78); }
        .login-btn { background: linear-gradient(135deg, rgb(var(--brand-600)), rgb(var(--brand-700))); box-shadow: 0 4px 20px rgb(var(--brand-600) / 0.45); }
        .dark .login-btn { box-shadow: 0 4px 20px rgb(var(--brand-600) / 0.45), inset 0 -3px 0 rgb(var(--accent)); }
        .login-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.25;
            pointer-events: none;
        }
    </style>
</head>
<body class="relative overflow-hidden">

    <div class="login-bg"></div>
    <div class="login-orb w-96 h-96 bg-crystal-600 top-[-100px] left-[-100px]"></div>
    <div class="login-orb w-80 h-80 bg-accent bottom-[-80px] right-[-80px]"></div>

    <div class="relative z-10 w-full max-w-sm px-4">

        {{-- Logo / Brand --}}
        <div class="text-center mb-8">
            <img src="{{ asset('images/rbl-logo.svg') }}" alt="{{ $settings['shop_name'] ?? 'RBL Marketing Agency' }}"
                 class="mx-auto mb-3" style="height:150px;width:auto;filter:drop-shadow(0 8px 24px rgba(0,0,0,0.5));">
            <p class="text-sm font-semibold uppercase tracking-[0.25em]" style="color:rgb(var(--accent-soft))">Point of Sale</p>
            <p class="text-white/60 text-sm mt-1">Sign in to your account</p>
        </div>

        {{-- Card --}}
        <div style="background: rgba(255,255,255,0.08); backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.15);"
             class="rounded-2xl p-8 shadow-2xl">

            @if($errors->any())
            <div class="mb-4 p-3 rounded-lg text-sm text-red-300" style="background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.3);">
                {{ $errors->first() }}
            </div>
            @endif

            @if(session('success'))
            <div class="mb-4 p-3 rounded-lg text-sm text-green-300" style="background:rgba(34,197,94,0.15); border:1px solid rgba(34,197,94,0.3);">
                {{ session('success') }}
            </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-medium login-label mb-1.5"><i class="ph ph-envelope-simple" style="font-size:14px;"></i> Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="login-input w-full px-4 py-3 rounded-xl text-white text-sm outline-none transition-all duration-200"
                           placeholder="you@example.com">
                </div>

                <div>
                    <label class="block text-sm font-medium login-label mb-1.5"><i class="ph ph-lock" style="font-size:14px;"></i> Password</label>
                    <div class="relative" x-data="{ show: false }">
                        <input :type="show ? 'text' : 'password'" name="password" required
                               class="login-input w-full px-4 py-3 pr-12 rounded-xl text-white text-sm outline-none transition-all duration-200"
                               placeholder="••••••••">
                        <button type="button" @click="show=!show"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-white/60 hover:text-white transition-colors">
                            <i :class="show ? 'ph ph-eye-slash' : 'ph ph-eye'" style="font-size:16px;"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded accent-crystal-600">
                        <span class="text-sm login-label">Remember me</span>
                    </label>
                </div>

                <button type="submit"
                        class="login-btn w-full py-3 rounded-xl font-semibold text-white text-sm transition-all duration-200 hover:scale-[1.02] active:scale-[0.98] flex items-center justify-center gap-2"
                        >
                    <i class="ph ph-sign-in" style="font-size:16px;"></i> Sign In
                </button>
            </form>
        </div>

        <p class="text-center text-white/40 text-xs mt-6">
            {{ $settings['shop_name'] ?? 'My Shop' }} POS &copy; {{ date('Y') }}
        </p>
    </div>

</body>
</html>
