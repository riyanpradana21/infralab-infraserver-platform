<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#080d18">
    <title>{{ $title ?? 'InfraLab' }} — Infra &amp; Server Terminal Platform</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    @livewireStyles
</head>
<body class="min-h-screen text-slate-100 antialiased" x-data="{ sidebarOpen: false }">
    <div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-40 bg-slate-950/75 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false"></div>

    <div class="min-h-screen lg:flex">
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="infra-sidebar fixed inset-y-0 left-0 z-50 flex w-[17rem] flex-col border-r border-slate-800/80 transition-transform duration-300 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:translate-x-0">
            <div class="flex h-[4.5rem] items-center justify-between border-b border-white/[0.06] px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3" aria-label="InfraLab dashboard">
                    <span class="infra-brand-mark flex h-10 w-10 items-center justify-center rounded-xl text-white">
                        <i data-lucide="boxes" class="h-5 w-5"></i>
                    </span>
                    <span>
                        <span class="block text-[15px] font-semibold tracking-tight text-white">InfraLab</span>
                        <span class="mt-0.5 block text-[10px] font-medium uppercase tracking-[0.18em] text-slate-500">Infrastructure studio</span>
                    </span>
                </a>
                <button @click="sidebarOpen = false" class="rounded-lg p-2 text-slate-400 transition hover:bg-white/5 hover:text-white lg:hidden" aria-label="Close navigation">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            <nav aria-label="Main navigation" class="infra-scrollbar flex-1 space-y-6 overflow-y-auto px-3 py-5">
                <div>
                    <a href="{{ route('dashboard') }}" @click="sidebarOpen = false"
                       class="infra-nav-link {{ request()->routeIs('dashboard') ? 'infra-nav-link-active' : '' }}">
                        <i data-lucide="layout-dashboard" class="h-[18px] w-[18px]"></i>
                        <span>Overview</span>
                        @if(request()->routeIs('dashboard'))
                            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-cyan-300"></span>
                        @endif
                    </a>
                </div>

                @php
                    $groups = [
                        'Infrastructure' => [
                            ['route' => 'datacenters', 'icon' => 'building-2', 'label' => 'Data Centers'],
                            ['route' => 'racks', 'icon' => 'layers-3', 'label' => 'Racks'],
                            ['route' => 'servers', 'icon' => 'server', 'label' => 'Physical Servers'],
                        ],
                        'Virtualization' => [
                            ['route' => 'proxmox.clusters', 'icon' => 'boxes', 'label' => 'Proxmox Clusters'],
                            ['route' => 'proxmox.nodes', 'icon' => 'hard-drive', 'label' => 'Nodes'],
                            ['route' => 'proxmox.vms', 'icon' => 'monitor', 'label' => 'Virtual Machines'],
                            ['route' => 'proxmox.lxc', 'icon' => 'container', 'label' => 'LXC Containers'],
                        ],
                        'Network' => [
                            ['route' => 'mikrotik.routers', 'icon' => 'router', 'label' => 'MikroTik'],
                            ['route' => 'mikrotik.interfaces', 'icon' => 'network', 'label' => 'Interfaces'],
                            ['route' => 'mikrotik.dhcp', 'icon' => 'list-tree', 'label' => 'DHCP'],
                            ['route' => 'mikrotik.pppoe', 'icon' => 'cable', 'label' => 'PPPoE'],
                        ],
                        'Optical network' => [
                            ['route' => 'olt.index', 'icon' => 'radio-tower', 'label' => 'OLT'],
                            ['route' => 'olt.pon-ports', 'icon' => 'git-branch', 'label' => 'PON Ports'],
                            ['route' => 'olt.onus', 'icon' => 'wifi', 'label' => 'ONU / ONT'],
                            ['route' => 'olt.alarms', 'icon' => 'siren', 'label' => 'Alarms'],
                        ],
                        'Storage' => [
                            ['route' => 'sftp.index', 'icon' => 'folder-lock', 'label' => 'SFTP'],
                            ['route' => 'nas.index', 'icon' => 'database', 'label' => 'NAS'],
                            ['route' => 'nas.folders', 'icon' => 'folder-open', 'label' => 'Shared Folders'],
                            ['route' => 'nas.pools', 'icon' => 'disc-3', 'label' => 'Storage Pools'],
                        ],
                        'Access management' => [
                            ['route' => 'teleport.index', 'icon' => 'shield-check', 'label' => 'Teleport'],
                            ['route' => 'terminal.index', 'icon' => 'terminal', 'label' => 'Terminal'],
                            ['route' => 'sessions.index', 'icon' => 'history', 'label' => 'Sessions'],
                        ],
                        'Monitoring' => [
                            ['route' => 'monitoring.metrics', 'icon' => 'activity', 'label' => 'Metrics'],
                            ['route' => 'monitoring.alerts', 'icon' => 'bell-ring', 'label' => 'Alerts'],
                            ['route' => 'monitoring.events', 'icon' => 'scroll-text', 'label' => 'Events'],
                        ],
                        'System' => [
                            ['route' => 'system.services', 'icon' => 'workflow', 'label' => 'Simulation Services'],
                            ['route' => 'system.health', 'icon' => 'heart-pulse', 'label' => 'Service Health'],
                            ['route' => 'system.logs', 'icon' => 'file-text', 'label' => 'Activity Logs'],
                            ['route' => 'system.settings', 'icon' => 'sliders-horizontal', 'label' => 'Settings'],
                            ['route' => 'system.users', 'icon' => 'users', 'label' => 'Users & Permissions'],
                        ],
                    ];
                @endphp

                @foreach($groups as $groupName => $items)
                    <section>
                        <h2 class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">{{ $groupName }}</h2>
                        <div class="space-y-1">
                            @foreach($items as $item)
                                <a href="{{ route($item['route']) }}" @click="sidebarOpen = false"
                                   class="infra-nav-link {{ request()->routeIs($item['route']) ? 'infra-nav-link-active' : '' }}">
                                    <i data-lucide="{{ $item['icon'] }}" class="h-[17px] w-[17px]"></i>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                    @if(request()->routeIs($item['route']))
                                        <span class="ml-auto h-1.5 w-1.5 rounded-full bg-cyan-300"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </nav>

            <div class="border-t border-white/[0.06] p-3">
                <div class="mb-3 flex items-center gap-3 rounded-xl bg-white/[0.035] p-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-400/15 text-xs font-semibold text-indigo-200">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'OP', 0, 2)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-xs font-semibold text-slate-200">{{ auth()->user()?->name }}</div>
                        <div class="mt-0.5 truncate text-[11px] text-slate-500">{{ auth()->user()?->role?->name ?? 'Operator' }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Sign out" aria-label="Sign out" class="rounded-lg p-2 text-slate-500 transition hover:bg-rose-400/10 hover:text-rose-300">
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                        </button>
                    </form>
                </div>
                <div class="flex items-center justify-between px-2 text-[10px] text-slate-600">
                    <span>InfraLab Simulation</span>
                    <span>v1.0</span>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="infra-topbar sticky top-0 z-30 flex h-[4.5rem] items-center justify-between border-b border-white/[0.06] px-4 sm:px-6 xl:px-9">
                <div class="flex min-w-0 items-center gap-3">
                    <button @click="sidebarOpen = true" aria-label="Open navigation" class="rounded-xl border border-white/[0.08] bg-white/[0.035] p-2.5 text-slate-300 transition hover:bg-white/[0.08] lg:hidden">
                        <i data-lucide="menu" class="h-4 w-4"></i>
                    </button>
                    <div class="min-w-0">
                        <div class="hidden items-center gap-2 text-[10px] font-medium uppercase tracking-[0.16em] text-slate-500 sm:flex">
                            <span>InfraLab</span><i data-lucide="chevron-right" class="h-3 w-3"></i><span>Workspace</span>
                        </div>
                        <h1 class="truncate text-base font-semibold tracking-tight text-white sm:mt-0.5 sm:text-lg">{{ $title ?? 'Overview' }}</h1>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-3">
                    <span class="infra-live-badge inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.1em] sm:text-[11px]">
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-300 opacity-60"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-amber-300"></span>
                        </span>
                        <span class="hidden sm:inline">SIMULATION MODE</span>
                        <span class="sm:hidden">SIMULATION</span>
                    </span>
                    <a href="{{ route('terminal.index') }}" class="infra-top-action inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-medium text-slate-300 transition hover:text-white">
                        <i data-lucide="terminal-square" class="h-4 w-4"></i>
                        <span class="hidden md:inline">Terminal</span>
                    </a>
                </div>
            </header>

            <main class="w-full flex-1 px-4 py-6 sm:px-6 sm:py-8 xl:px-9">
                <div class="mx-auto w-full max-w-[1600px]">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    @livewireScripts
    <script>
        const refreshInfraIcons = () => lucide.createIcons();
        document.addEventListener('livewire:navigated', refreshInfraIcons);
        document.addEventListener('DOMContentLoaded', refreshInfraIcons);
        if (window.Livewire) {
            Livewire.hook('morph.updated', refreshInfraIcons);
        }
    </script>
</body>
</html>
