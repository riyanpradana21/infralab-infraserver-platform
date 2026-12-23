<div class="space-y-5">
    @php
        $environmentNames = [
            'linux' => 'Linux server',
            'proxmox' => 'Proxmox VE',
            'mikrotik' => 'MikroTik RouterOS',
            'olt' => 'Optical network CLI',
            'nas' => 'NAS storage shell',
        ];
    @endphp

    <section class="infra-overview-glow relative overflow-hidden rounded-2xl border border-indigo-300/10 px-5 py-5 sm:px-6">
        <div class="relative flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
            <div class="flex items-start gap-4">
                <span class="infra-metric-icon flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-400/10 text-indigo-200">
                    <i data-lucide="terminal-square" class="h-5 w-5"></i>
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-semibold text-white">Interactive terminal</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300/10 bg-emerald-300/[0.06] px-2 py-1 text-[9px] font-semibold uppercase tracking-wider text-emerald-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                            Isolated simulation
                        </span>
                    </div>
                    <p class="mt-1 text-xs leading-5 text-slate-400">Explore live application data using a growing set of safe, read-only CLI commands.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label for="terminal-target" class="text-[11px] font-medium text-slate-400">Environment</label>
                <select id="terminal-target" wire:model="targetType" wire:change="startSession"
                        class="rounded-xl border border-white/[0.09] bg-slate-950/75 px-3 py-2 text-xs text-slate-200 focus:border-indigo-400 focus:outline-none">
                    <option value="linux">Linux Server</option>
                    <option value="proxmox">Proxmox VE Node</option>
                    <option value="mikrotik">MikroTik RouterOS</option>
                    <option value="olt">OLT Optical CLI</option>
                    <option value="nas">NAS Storage Shell</option>
                </select>
                <button wire:click="startSession" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-white/[0.08] bg-white/[0.04] px-3 py-2 text-xs font-medium text-slate-300 transition hover:bg-white/[0.08] hover:text-white disabled:opacity-50">
                    <i data-lucide="rotate-cw" class="h-3.5 w-3.5"></i>
                    New session
                </button>
                <button wire:click="closeSession" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-300/10 bg-rose-300/[0.05] px-3 py-2 text-xs font-medium text-rose-200/80 transition hover:bg-rose-300/10 hover:text-rose-100 disabled:opacity-50">
                    <i data-lucide="square" class="h-3 w-3"></i>
                    Close
                </button>
            </div>
        </div>
        <div class="relative mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-white/[0.07] pt-3 text-[10px] text-slate-500">
            <span class="inline-flex items-center gap-1.5"><i data-lucide="cpu" class="h-3.5 w-3.5"></i>{{ $environmentNames[$session?->target_type ?? $targetType] ?? 'Simulation' }}</span>
            <span class="inline-flex items-center gap-1.5"><i data-lucide="server" class="h-3.5 w-3.5"></i><span class="font-mono text-slate-300">{{ $session?->target_name ?? 'Disconnected' }}</span></span>
            <span class="inline-flex items-center gap-1.5"><i data-lucide="database" class="h-3.5 w-3.5"></i>Connected to application data</span>
            @if($session?->status === 'active')
                <span class="ml-auto inline-flex items-center gap-1.5 text-emerald-300"><span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>Session active</span>
            @else
                <span class="ml-auto inline-flex items-center gap-1.5 text-slate-500"><span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>Session closed</span>
            @endif
        </div>
    </section>

    @error('targetType')
        <div role="alert" class="rounded-xl border border-rose-300/15 bg-rose-400/[0.07] px-4 py-3 text-xs text-rose-200">{{ $message }}</div>
    @enderror
    @error('commandInput')
        <div role="alert" class="rounded-xl border border-rose-300/15 bg-rose-400/[0.07] px-4 py-3 text-xs text-rose-200">{{ $message }}</div>
    @enderror

    <section class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_17rem]">
        <div class="min-w-0 overflow-hidden rounded-2xl border border-white/[0.08] bg-[#080b12] shadow-xl shadow-black/20">
            <div class="flex items-center justify-between border-b border-white/[0.07] bg-white/[0.025] px-4 py-3">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-rose-400/80"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-amber-300/80"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-300/80"></span>
                    <span class="ml-2 text-[10px] font-medium tracking-wide text-slate-500">{{ $session?->target_name ?? 'terminal' }}</span>
                </div>
                <span class="font-mono text-[9px] text-slate-600">read-only · simulated</span>
            </div>

            <div class="flex min-h-[26rem] flex-col">
                <div class="infra-scrollbar max-h-[34rem] min-h-[22rem] flex-1 space-y-4 overflow-y-auto p-4 font-mono text-[11px] leading-5 sm:p-5 sm:text-xs">
                    <div class="text-slate-500">
                        <span class="text-indigo-300">InfraLab</span> terminal ready.
                        Type <span class="text-amber-200">help</span> for commands, or choose a shortcut.
                    </div>

                    @if($session)
                        @foreach($session->commands as $cmd)
                            @if($cmd->command !== '')
                                <div wire:key="terminal-command-{{ $cmd->id }}" class="min-w-0">
                                    <div class="break-all">
                                        <span class="text-emerald-300">sim@{{ $session->target_name }}:{{ $session->current_directory }}$</span>
                                        <span class="ml-1 text-slate-100">{{ $cmd->command }}</span>
                                    </div>
                                    @if($cmd->output !== '')
                                        <pre class="infra-scrollbar mt-1 max-w-full overflow-x-auto whitespace-pre-wrap break-words text-slate-400">{{ $cmd->output }}</pre>
                                    @endif
                                    @if($cmd->exit_code !== 0)
                                        <div class="mt-1 text-[10px] text-amber-300/80">exit code {{ $cmd->exit_code }}</div>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    @else
                        <div class="rounded-xl border border-dashed border-white/10 px-4 py-10 text-center text-xs text-slate-500">
                            No active terminal session.
                            <button wire:click="startSession" class="ml-1 text-indigo-300 hover:text-indigo-200">Start a session</button>
                        </div>
                    @endif
                </div>

                <form wire:submit="runCommand" class="flex items-center gap-2 border-t border-white/[0.07] bg-white/[0.02] px-4 py-3 sm:px-5">
                    <span class="hidden shrink-0 font-mono text-[11px] text-emerald-300 sm:inline">sim@{{ $session?->target_name ?? 'disconnected' }}:{{ $session?->current_directory ?? '/root' }}$</span>
                    <input type="text" wire:model="commandInput" maxlength="255" autocomplete="off" autocapitalize="off" spellcheck="false"
                           placeholder="Enter a command, e.g. ls -la or db:tables"
                           class="min-w-0 flex-1 border-0 bg-transparent px-1 py-1 font-mono text-xs text-white placeholder:text-slate-600 focus:outline-none focus:ring-0">
                    <button type="submit" wire:loading.attr="disabled" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-indigo-500 px-3 py-2 text-[11px] font-semibold text-white transition hover:bg-indigo-400 disabled:cursor-wait disabled:opacity-50">
                        <i data-lucide="arrow-up" class="h-3.5 w-3.5"></i>
                        <span>Run</span>
                    </button>
                </form>
            </div>
        </div>

        <aside class="space-y-4">
            <section class="rounded-2xl border border-white/[0.07] bg-slate-900 p-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-semibold text-slate-200">Quick commands</h3>
                    <span class="text-[9px] uppercase tracking-wider text-slate-600">{{ count($suggestions) }} available</span>
                </div>
                <p class="mt-1.5 text-[10px] leading-4 text-slate-500">Select a command to place it in the prompt.</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach($suggestions as $suggestion)
                        <button wire:key="terminal-suggestion-{{ $loop->index }}" wire:click="useSuggestion('{{ $suggestion }}')"
                                class="max-w-full truncate rounded-lg border border-white/[0.065] bg-slate-950/70 px-2.5 py-1.5 text-left font-mono text-[10px] text-slate-300 transition hover:border-indigo-300/20 hover:bg-indigo-400/[0.08] hover:text-indigo-100">
                            {{ $suggestion }}
                        </button>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl border border-white/[0.07] bg-slate-900 p-4">
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-200">
                    <i data-lucide="database" class="h-3.5 w-3.5 text-cyan-300"></i>
                    Database shortcuts
                </div>
                <div class="mt-3 space-y-2 font-mono text-[10px] text-slate-400">
                    <div class="rounded-lg bg-slate-950/70 px-2.5 py-2">db:status</div>
                    <div class="rounded-lg bg-slate-950/70 px-2.5 py-2">db:tables</div>
                    <div class="rounded-lg bg-slate-950/70 px-2.5 py-2">db:count users</div>
                </div>
            </section>

            <section class="rounded-2xl border border-amber-300/10 bg-amber-300/[0.035] p-4">
                <div class="flex items-center gap-2 text-xs font-semibold text-amber-100/90">
                    <i data-lucide="shield-check" class="h-3.5 w-3.5 text-amber-200"></i>
                    Safe by design
                </div>
                <p class="mt-2 text-[10px] leading-5 text-slate-400">Commands read simulated infrastructure and application data. This web terminal does not execute arbitrary host commands or connect to the Docker engine. Output and visible history are capped to keep resource use predictable.</p>
            </section>
        </aside>
    </section>
</div>
