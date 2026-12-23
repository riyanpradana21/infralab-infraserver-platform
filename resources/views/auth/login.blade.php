<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#080d18">
    <title>Sign in — InfraLab Simulation Platform</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center px-4 py-10 text-slate-100">
    <main class="grid w-full max-w-5xl overflow-hidden rounded-3xl border border-white/[0.08] bg-slate-900 shadow-2xl shadow-black/30 lg:grid-cols-[1.05fr_0.95fr]">
        <section class="infra-overview-glow relative hidden flex-col justify-between overflow-hidden p-10 lg:flex">
            <div class="pointer-events-none absolute -right-20 top-1/4 h-80 w-80 rounded-full border border-indigo-100/[0.08]"></div>
            <div class="pointer-events-none absolute -right-8 top-[30%] h-56 w-56 rounded-full border border-cyan-100/[0.06]"></div>
            <div class="relative flex items-center gap-3">
                <span class="infra-brand-mark flex h-11 w-11 items-center justify-center rounded-xl text-white"><i data-lucide="boxes" class="h-5 w-5"></i></span>
                <span>
                    <span class="block text-sm font-semibold text-white">InfraLab</span>
                    <span class="mt-0.5 block text-[10px] uppercase tracking-[0.17em] text-slate-500">Infrastructure studio</span>
                </span>
            </div>
            <div class="relative max-w-md py-14">
                <span class="inline-flex items-center gap-2 rounded-full border border-cyan-200/10 bg-cyan-300/[0.06] px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.15em] text-cyan-200">
                    <i data-lucide="radio" class="h-3.5 w-3.5"></i>
                    Simulation environment
                </span>
                <h1 class="mt-6 text-4xl font-semibold leading-tight tracking-tight text-white">Your infrastructure, one clear view.</h1>
                <p class="mt-4 text-sm leading-6 text-slate-400">Sign in to monitor systems, explore your network, and manage your simulation workspace.</p>
            </div>
            <div class="relative flex items-center gap-2 text-[11px] text-slate-500">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                Local simulation platform
                <span class="ml-auto">InfraLab</span>
            </div>
        </section>

        <section class="p-6 sm:p-9 lg:p-10">
            <div class="mb-8 flex items-center justify-between lg:hidden">
                <div class="flex items-center gap-3">
                    <span class="infra-brand-mark flex h-10 w-10 items-center justify-center rounded-xl text-white"><i data-lucide="boxes" class="h-5 w-5"></i></span>
                    <span class="text-sm font-semibold text-white">InfraLab</span>
                </div>
                <span class="rounded-full border border-amber-300/15 bg-amber-300/[0.07] px-2.5 py-1 text-[9px] font-semibold uppercase tracking-wider text-amber-200">Simulation</span>
            </div>

            <div class="mb-7">
                <div class="text-[10px] font-semibold uppercase tracking-[0.16em] text-indigo-300">Welcome back</div>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-white">Sign in to your workspace</h2>
                <p class="mt-2 text-sm text-slate-400">Use your InfraLab account to continue.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 flex items-start gap-2.5 rounded-xl border border-rose-300/15 bg-rose-400/[0.07] p-3.5 text-sm text-rose-200">
                    <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-xs font-medium text-slate-300">Email address</label>
                    <div class="relative">
                        <i data-lucide="mail" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500"></i>
                        <input id="email" type="email" name="email" value="{{ old('email', 'admin@infra.local') }}" required autofocus autocomplete="username"
                               class="w-full rounded-xl border border-white/[0.08] bg-slate-950/70 py-3 pl-10 pr-3.5 text-sm text-white placeholder:text-slate-600 focus:border-indigo-400 focus:outline-none"
                               placeholder="name@example.com">
                    </div>
                </div>
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label for="password" class="text-xs font-medium text-slate-300">Password</label>
                    </div>
                    <div class="relative">
                        <i data-lucide="key-round" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500"></i>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               class="w-full rounded-xl border border-white/[0.08] bg-slate-950/70 py-3 pl-10 pr-3.5 text-sm text-white placeholder:text-slate-600 focus:border-indigo-400 focus:outline-none"
                               placeholder="Enter your password">
                    </div>
                </div>
                <label class="flex cursor-pointer items-center gap-2.5 text-xs text-slate-400">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-700 bg-slate-950 text-indigo-500 focus:ring-indigo-400/30">
                    Keep me signed in
                </label>
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-950/30 transition hover:bg-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-300/50 focus:ring-offset-2 focus:ring-offset-slate-900">
                    Sign in
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </button>
            </form>

            <div class="mt-7 rounded-xl border border-white/[0.06] bg-slate-950/40 p-4">
                <div class="mb-2 flex items-center gap-2 text-[11px] font-medium text-slate-300">
                    <i data-lucide="flask-conical" class="h-3.5 w-3.5 text-indigo-300"></i>
                    Seeded simulation accounts
                </div>
                <div class="space-y-1.5 text-[11px] text-slate-500">
                    <div>Admin <code class="ml-1 rounded bg-white/[0.05] px-1.5 py-0.5 text-indigo-200">admin@infra.local</code> <span class="mx-1">·</span> <code class="text-slate-300">Admin123!</code></div>
                    <div>DevOps <code class="ml-1 rounded bg-white/[0.05] px-1.5 py-0.5 text-indigo-200">devops@infra.local</code> <span class="mx-1">·</span> <code class="text-slate-300">DevOps123!</code></div>
                </div>
            </div>
        </section>
    </main>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>document.addEventListener('DOMContentLoaded', () => lucide.createIcons());</script>
</body>
</html>
        </div>
    </div>
</body>
</html>
