<div wire:poll.10s class="space-y-6 sm:space-y-7">
    <section class="infra-overview-glow relative overflow-hidden rounded-3xl border border-indigo-300/10 px-6 py-7 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-10 -top-16 h-64 w-64 rounded-full border border-indigo-200/[0.07]"></div>
        <div class="pointer-events-none absolute -right-1 top-[-2.5rem] h-48 w-48 rounded-full border border-indigo-200/[0.06]"></div>
        <div class="relative flex flex-col justify-between gap-8 xl:flex-row xl:items-end">
            <div class="max-w-2xl">
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-cyan-200/10 bg-cyan-300/[0.06] px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.17em] text-cyan-200">
                    <i data-lucide="scan-line" class="h-3.5 w-3.5"></i>
                    Operations center
                </div>
                <h2 class="text-2xl font-semibold tracking-tight text-white sm:text-3xl">Infrastructure, at a glance.</h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-slate-400">A live view of your simulated environment, from compute and networking to storage and service health.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('system.health') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-white/[0.045] px-4 py-2.5 text-xs font-medium text-slate-200 transition hover:bg-white/[0.09]">
                    <i data-lucide="heart-pulse" class="h-4 w-4 text-cyan-300"></i>
                    System health
                </a>
                <a href="{{ route('terminal.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-lg shadow-indigo-950/30 transition hover:bg-indigo-400">
                    <i data-lucide="terminal-square" class="h-4 w-4"></i>
                    Open terminal
                    <i data-lucide="arrow-up-right" class="h-3.5 w-3.5 opacity-70"></i>
                </a>
            </div>
        </div>
        <div class="relative mt-8 grid grid-cols-3 gap-3 border-t border-white/[0.08] pt-5 sm:max-w-xl sm:gap-8">
            <div>
                <div class="text-[10px] font-medium uppercase tracking-[0.12em] text-slate-500">Inventory</div>
                <div class="mt-1 text-xl font-semibold tracking-tight text-white">{{ $totalDevices }}<span class="ml-1.5 text-xs font-normal text-slate-500">devices</span></div>
            </div>
            <div>
                <div class="text-[10px] font-medium uppercase tracking-[0.12em] text-slate-500">Online now</div>
                <div class="mt-1 text-xl font-semibold tracking-tight text-emerald-300">{{ $runningDevices }}<span class="ml-1.5 text-xs font-normal text-slate-500">healthy</span></div>
            </div>
            <div>
                <div class="text-[10px] font-medium uppercase tracking-[0.12em] text-slate-500">Needs attention</div>
                <div class="mt-1 text-xl font-semibold tracking-tight {{ $criticalAlerts > 0 ? 'text-rose-300' : 'text-slate-200' }}">{{ $criticalAlerts }}<span class="ml-1.5 text-xs font-normal text-slate-500">critical</span></div>
            </div>
        </div>
    </section>

    <section aria-label="Device summary" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">Total devices</span>
                <span class="infra-metric-icon flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-400/10 text-indigo-300"><i data-lucide="server" class="h-[18px] w-[18px]"></i></span>
            </div>
            <div class="mt-4 text-2xl font-semibold tracking-tight text-white">{{ $totalDevices }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Across all platforms</div>
        </article>
        <article class="rounded-2xl border border-emerald-300/10 bg-slate-900 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">Running</span>
                <span class="infra-metric-icon flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-400/10 text-emerald-300"><i data-lucide="activity" class="h-[18px] w-[18px]"></i></span>
            </div>
            <div class="mt-4 text-2xl font-semibold tracking-tight text-emerald-300">{{ $runningDevices }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Healthy and online</div>
        </article>
        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">Offline</span>
                <span class="infra-metric-icon flex h-9 w-9 items-center justify-center rounded-xl bg-slate-400/10 text-slate-300"><i data-lucide="power" class="h-[18px] w-[18px]"></i></span>
            </div>
            <div class="mt-4 text-2xl font-semibold tracking-tight text-slate-200">{{ $offlineDevices }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Powered off or no signal</div>
        </article>
        <article class="rounded-2xl border border-amber-300/10 bg-slate-900 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">Warnings</span>
                <span class="infra-metric-icon flex h-9 w-9 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300"><i data-lucide="triangle-alert" class="h-[18px] w-[18px]"></i></span>
            </div>
            <div class="mt-4 text-2xl font-semibold tracking-tight text-amber-300">{{ $warningDevices }}</div>
            <div class="mt-1 text-[11px] text-slate-500">Thresholds elevated</div>
        </article>
        <article class="col-span-2 rounded-2xl border border-rose-300/10 bg-slate-900 p-4 sm:col-span-1 sm:p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-400">Critical alerts</span>
                <span class="infra-metric-icon flex h-9 w-9 items-center justify-center rounded-xl bg-rose-400/10 text-rose-300"><i data-lucide="shield-alert" class="h-[18px] w-[18px]"></i></span>
            </div>
            <div class="mt-4 text-2xl font-semibold tracking-tight text-rose-300">{{ $criticalAlerts }}</div>
            <div class="mt-1 text-[11px] text-slate-500">{{ $alerts->count() }} active in total</div>
        </article>
    </section>

    <section aria-label="Infrastructure capacity" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-5 sm:p-6">
            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">Compute</div>
                    <h3 class="mt-1 text-sm font-semibold text-white">Physical infrastructure</h3>
                </div>
                <a href="{{ route('servers') }}" class="inline-flex items-center gap-1 text-xs font-medium text-indigo-300 transition hover:text-indigo-200">Manage <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></a>
            </div>
            <div class="space-y-5">
                <div>
                    <div class="mb-2 flex items-center justify-between text-xs"><span class="text-slate-400">Average CPU</span><span class="font-medium text-slate-200">{{ $avgCpu }}%</span></div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-800"><div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-400" style="width: {{ min(100, $avgCpu) }}%"></div></div>
                </div>
                <div>
                    <div class="mb-2 flex items-center justify-between text-xs"><span class="text-slate-400">Memory</span><span class="font-medium text-slate-200">{{ $usedRam }} / {{ $totalRam }} GB <span class="ml-1 text-slate-500">({{ $ramPct }}%)</span></span></div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-800"><div class="h-full rounded-full bg-gradient-to-r from-cyan-500 to-sky-300" style="width: {{ min(100, $ramPct) }}%"></div></div>
                </div>
            </div>
        </article>

        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-5 sm:p-6">
            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">Virtualization</div>
                    <h3 class="mt-1 text-sm font-semibold text-white">Proxmox environment</h3>
                </div>
                <a href="{{ route('proxmox.vms') }}" aria-label="View virtual machines" class="rounded-lg p-2 text-slate-500 transition hover:bg-white/5 hover:text-indigo-300"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></a>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-white/[0.05] bg-slate-950/70 p-3">
                    <div class="text-[11px] text-slate-500">Clusters / Nodes</div>
                    <div class="mt-2 text-lg font-semibold text-white">{{ $proxmoxClusters }}<span class="mx-1.5 text-xs font-normal text-slate-600">/</span>{{ $proxmoxNodes }}</div>
                </div>
                <div class="rounded-xl border border-white/[0.05] bg-slate-950/70 p-3">
                    <div class="text-[11px] text-slate-500">Running VMs</div>
                    <div class="mt-2 text-lg font-semibold text-emerald-300">{{ $vmsRunning }}<span class="mx-1.5 text-xs font-normal text-slate-600">/</span><span class="text-slate-300">{{ $vmsTotal }}</span></div>
                </div>
                <div class="col-span-2 flex items-center justify-between rounded-xl border border-white/[0.05] bg-slate-950/70 p-3">
                    <div class="text-[11px] text-slate-500">LXC containers running</div>
                    <div class="text-sm font-semibold text-cyan-300">{{ $lxcsRunning }}<span class="mx-1 text-slate-600">/</span><span class="text-slate-300">{{ $lxcsTotal }}</span></div>
                </div>
            </div>
        </article>

        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-5 sm:p-6">
            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">Optical &amp; storage</div>
                    <h3 class="mt-1 text-sm font-semibold text-white">Access network</h3>
                </div>
                <a href="{{ route('olt.onus') }}" aria-label="View ONUs" class="rounded-lg p-2 text-slate-500 transition hover:bg-white/5 hover:text-indigo-300"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></a>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-white/[0.05] bg-slate-950/70 p-3">
                    <div class="text-[11px] text-slate-500">Online OLTs / PON</div>
                    <div class="mt-2 text-lg font-semibold text-white">{{ $oltsOnline }}<span class="mx-1.5 text-xs font-normal text-slate-600">/</span>{{ $ponPortsUp }}</div>
                </div>
                <div class="rounded-xl border border-white/[0.05] bg-slate-950/70 p-3">
                    <div class="text-[11px] text-slate-500">ONU online / offline</div>
                    <div class="mt-2 text-lg font-semibold"><span class="text-emerald-300">{{ $onusOnline }}</span><span class="mx-1.5 text-xs font-normal text-slate-600">/</span><span class="text-rose-300">{{ $onusOffline }}</span></div>
                </div>
                <div class="col-span-2 flex items-center justify-between gap-3 rounded-xl border border-white/[0.05] bg-slate-950/70 p-3">
                    <div class="min-w-0">
                        <div class="text-[11px] text-slate-500">NAS capacity</div>
                        <div class="mt-1 truncate text-sm font-semibold text-white">{{ $nasUsedGb }} / {{ $nasTotalGb }} GB <span class="ml-1 text-[11px] font-normal text-slate-500">used {{ $nasPct }}%</span></div>
                    </div>
                    <div class="shrink-0 text-right">
                        <div class="text-[10px] uppercase tracking-wider text-slate-500">SFTPGo</div>
                        <div class="mt-1 inline-flex items-center gap-1.5 text-[11px] font-semibold {{ $sftp?->status === 'online' ? 'text-emerald-300' : 'text-amber-300' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $sftp?->status === 'online' ? 'bg-emerald-300' : 'bg-amber-300' }}"></span>
                            {{ strtoupper($sftp?->status ?? 'OFFLINE') }}
                        </div>
                    </div>
                </div>
            </div>
        </article>
    </section>

    <section aria-label="Telemetry and network" class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-5 sm:p-6 xl:col-span-2" wire:ignore>
            <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">Telemetry</div>
                    <h3 class="mt-1 text-sm font-semibold text-white">Cluster CPU utilization</h3>
                </div>
                <span class="inline-flex items-center gap-2 rounded-lg border border-white/[0.06] bg-slate-950/60 px-2.5 py-1.5 text-[10px] text-slate-400">
                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-300"></span>
                    Recent samples
                </span>
            </div>
            <div class="h-56 sm:h-64">
                <canvas id="cpuTelemetryChart" aria-label="CPU utilization history" role="img"></canvas>
            </div>
        </article>

        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-5 sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">Network</div>
                    <h3 class="mt-1 text-sm font-semibold text-white">MikroTik routers</h3>
                </div>
                <a href="{{ route('mikrotik.routers') }}" class="inline-flex items-center gap-1 text-xs font-medium text-indigo-300 transition hover:text-indigo-200">View all <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></a>
            </div>
            <div class="space-y-2.5">
                @forelse($routers as $router)
                    <div class="rounded-xl border border-white/[0.055] bg-slate-950/55 p-3.5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="truncate text-xs font-semibold text-slate-100">{{ $router->identity }}</span>
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-emerald-400/10 px-2 py-1 text-[10px] font-medium text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>{{ $router->status }}
                            </span>
                        </div>
                        <div class="mt-1.5 truncate text-[10px] text-slate-500">{{ $router->model }} <span class="mx-1">·</span> v{{ $router->routeros_version }}</div>
                        <div class="mt-3 flex justify-between border-t border-white/[0.05] pt-2.5 text-[10px] text-slate-400">
                            <span>CPU <strong class="ml-1 font-medium text-slate-200">{{ $router->cpu_usage_percent }}%</strong></span>
                            <span>RX <strong class="ml-1 font-medium text-slate-200">{{ round($router->interfaces->sum('rx_mbps'), 1) }} Mbps</strong></span>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-white/10 px-4 py-8 text-center text-xs text-slate-500">No routers registered yet.</div>
                @endforelse
            </div>
        </article>
    </section>

    <section aria-label="Operations activity" class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-5 sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">Platform</div>
                    <h3 class="mt-1 text-sm font-semibold text-white">Simulation services</h3>
                </div>
                <a href="{{ route('system.services') }}" aria-label="View simulation services" class="rounded-lg p-2 text-slate-500 transition hover:bg-white/5 hover:text-indigo-300"><i data-lucide="arrow-up-right" class="h-4 w-4"></i></a>
            </div>
            <div class="space-y-2">
                @forelse($services as $svc)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-white/[0.045] bg-slate-950/50 px-3 py-2.5">
                        <span class="truncate text-xs font-medium text-slate-300">{{ $svc->name }}</span>
                        <span class="shrink-0 rounded-full px-2 py-1 text-[9px] font-semibold tracking-wide {{ $svc->status === 'RUNNING' ? 'bg-emerald-400/10 text-emerald-300' : ($svc->status === 'WARNING' ? 'bg-amber-400/10 text-amber-300' : 'bg-rose-400/10 text-rose-300') }}">
                            {{ $svc->status }}
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">No services registered yet.</div>
                @endforelse
            </div>
        </article>

        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-5 sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">Attention</div>
                    <h3 class="mt-1 text-sm font-semibold text-white">Active alerts</h3>
                </div>
                <a href="{{ route('monitoring.alerts') }}" class="inline-flex items-center gap-1 text-xs font-medium text-indigo-300 transition hover:text-indigo-200">All alerts <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></a>
            </div>
            <div class="space-y-2.5">
                @forelse($alerts as $alert)
                    <div class="rounded-xl border border-white/[0.045] bg-slate-950/50 p-3">
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-xs font-medium leading-5 text-slate-200">{{ $alert->title }}</span>
                            <span class="shrink-0 rounded-full px-2 py-1 text-[9px] font-semibold uppercase tracking-wide {{ $alert->severity === 'critical' ? 'bg-rose-400/10 text-rose-300' : 'bg-amber-400/10 text-amber-300' }}">{{ $alert->severity }}</span>
                        </div>
                        <div class="mt-1.5 text-[11px] leading-5 text-slate-500">{{ $alert->message }}</div>
                    </div>
                @empty
                    <div class="flex flex-col items-center py-8 text-center">
                        <span class="mb-2 flex h-9 w-9 items-center justify-center rounded-full bg-emerald-400/10 text-emerald-300"><i data-lucide="check" class="h-4 w-4"></i></span>
                        <span class="text-xs font-medium text-slate-300">All clear</span>
                        <span class="mt-1 text-[11px] text-slate-500">No active alerts right now.</span>
                    </div>
                @endforelse
            </div>
        </article>

        <article class="rounded-2xl border border-white/[0.07] bg-slate-900 p-5 sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">Audit trail</div>
                    <h3 class="mt-1 text-sm font-semibold text-white">Recent activity</h3>
                </div>
                <a href="{{ route('system.logs') }}" class="inline-flex items-center gap-1 text-xs font-medium text-indigo-300 transition hover:text-indigo-200">View logs <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></a>
            </div>
            <div class="space-y-3">
                @forelse($activities as $act)
                    <div class="flex gap-3">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-300/80"></span>
                        <div class="min-w-0">
                            <div class="text-xs leading-5 text-slate-300">{{ $act->description }}</div>
                            <div class="mt-1 text-[10px] text-slate-600">{{ $act->module }} <span class="mx-1">·</span> {{ $act->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">No activity recorded yet.</div>
                @endforelse
            </div>
        </article>
    </section>

    <script>
        const initCpuTelemetryChart = () => {
            const canvas = document.getElementById('cpuTelemetryChart');
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }

            const currentChart = Chart.getChart(canvas);
            if (currentChart) {
                currentChart.destroy();
            }

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: @json($cpuLabels),
                    datasets: [{
                        label: 'CPU utilization',
                        data: @json($cpuValues),
                        borderColor: '#818cf8',
                        backgroundColor: 'rgba(129, 140, 248, 0.1)',
                        pointBackgroundColor: '#a5b4fc',
                        pointBorderColor: '#111827',
                        pointBorderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        borderWidth: 2,
                        fill: true,
                        tension: 0.38
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    scales: {
                        y: {
                            min: 0,
                            max: 100,
                            border: { display: false },
                            grid: { color: 'rgba(148, 163, 184, 0.08)' },
                            ticks: { color: '#64748b', font: { size: 10 }, padding: 8, callback: value => `${value}%` }
                        },
                        x: {
                            border: { display: false },
                            grid: { display: false },
                            ticks: { color: '#64748b', maxTicksLimit: 8, font: { size: 10 } }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#111827',
                            borderColor: 'rgba(148, 163, 184, 0.16)',
                            borderWidth: 1,
                            titleColor: '#e2e8f0',
                            bodyColor: '#cbd5e1',
                            padding: 10,
                            displayColors: false,
                            callbacks: { label: context => ` ${context.parsed.y}% CPU` }
                        }
                    }
                }
            });
        };

        document.addEventListener('DOMContentLoaded', initCpuTelemetryChart);
        document.addEventListener('livewire:navigated', initCpuTelemetryChart);
    </script>
</div>
