<div class="space-y-4">
    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs">{{ $flashMessage }}</div>
    @endif

    <div class="flex flex-wrap gap-3 items-center justify-between">
        <div class="flex flex-wrap gap-2">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search hostname or model..." class="px-3.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white w-64">
            <select wire:model.live="manufacturerFilter" class="px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white">
                <option value="">All Manufacturers</option>
                <option value="Dell PowerEdge">Dell PowerEdge</option>
                <option value="HPE ProLiant">HPE ProLiant</option>
                <option value="Lenovo ThinkSystem">Lenovo ThinkSystem</option>
            </select>
        </div>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
                <tr>
                    <th class="px-4 py-3">Hostname / Hardware</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">CPU / RAM</th>
                    <th class="px-4 py-3">Temp / RAID</th>
                    <th class="px-4 py-3 text-right">Simulation Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach($servers as $srv)
                    <tr class="hover:bg-slate-800/40">
                        <td class="px-4 py-3">
                            <button wire:click="$set('selectedId', {{ $srv->id }})" class="font-semibold text-indigo-300 hover:underline">{{ $srv->hostname }}</button>
                            <div class="text-xs text-slate-400">{{ $srv->manufacturer }} {{ $srv->model }} &middot; {{ $srv->management_ip }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs font-medium {{ $srv->status === 'online' ? 'bg-emerald-500/15 text-emerald-300' : ($srv->status === 'warning' ? 'bg-amber-500/15 text-amber-300' : 'bg-slate-700 text-slate-300') }}">{{ $srv->status }}</span>
                            <div class="text-[11px] text-slate-500 mt-0.5">Agent: {{ $srv->agent_running ? 'running' : 'stopped' }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="text-white">CPU: {{ $srv->cpu_usage_percent }}%</div>
                            <div class="text-slate-400">RAM: {{ $srv->ram_used_gb }}/{{ $srv->ram_total_gb }} GB</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="text-white">{{ $srv->temperature_c }}°C &middot; PSU: {{ $srv->psu_status }}</div>
                            <div class="text-slate-400">{{ $srv->raid_status }}</div>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <button wire:click="performAction({{ $srv->id }}, 'start')" class="px-2 py-1 rounded bg-emerald-600/20 text-emerald-300 hover:bg-emerald-600/30 text-xs">Start</button>
                            <button wire:click="performAction({{ $srv->id }}, 'reboot')" class="px-2 py-1 rounded bg-indigo-600/20 text-indigo-300 hover:bg-indigo-600/30 text-xs">Reboot</button>
                            <button wire:click="performAction({{ $srv->id }}, 'shutdown')" class="px-2 py-1 rounded bg-rose-600/20 text-rose-300 hover:bg-rose-600/30 text-xs">Shutdown</button>
                            <button wire:click="performAction({{ $srv->id }}, 'restart_agent')" class="px-2 py-1 rounded bg-slate-800 text-slate-300 hover:bg-slate-700 text-xs">Restart Agent</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $servers->links() }}

    @if($selected)
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="text-base font-semibold text-white">{{ $selected->hostname }} — Hardware Details</h3>
                <button wire:click="$set('selectedId', null)" class="text-xs text-slate-400 hover:text-white">Close</button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div class="bg-slate-950 p-3 rounded-lg border border-slate-800 space-y-1">
                    <div class="font-semibold text-slate-300">CPUs &amp; Memory</div>
                    @foreach($selected->cpus as $cpu)
                        <div class="text-slate-400">{{ $cpu->model }} ({{ $cpu->cores }}C/{{ $cpu->threads }}T)</div>
                    @endforeach
                    @foreach($selected->memoryModules as $dimm)
                        <div class="text-slate-400">{{ $dimm->slot }}: {{ $dimm->capacity_gb }}GB {{ $dimm->type }}</div>
                    @endforeach
                </div>
                <div class="bg-slate-950 p-3 rounded-lg border border-slate-800 space-y-1">
                    <div class="font-semibold text-slate-300">Disks &amp; NICs</div>
                    @foreach($selected->disks as $d)
                        <div class="text-slate-400">{{ $d->device_name }} ({{ $d->capacity_gb }}GB {{ $d->interface_type }}) &middot; {{ $d->smart_status }}</div>
                    @endforeach
                    @foreach($selected->networkInterfaces as $nic)
                        <div class="text-slate-400">{{ $nic->name }}: {{ $nic->ip_address }} ({{ $nic->link_status }})</div>
                    @endforeach
                </div>
                <div class="bg-slate-950 p-3 rounded-lg border border-slate-800 space-y-1">
                    <div class="font-semibold text-slate-300">Event Logs</div>
                    @foreach($selected->logs ?? [] as $line)
                        <div class="text-slate-400 font-mono text-[11px]">{{ $line }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
