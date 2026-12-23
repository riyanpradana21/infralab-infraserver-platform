<div class="space-y-4">
    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs">{{ $flashMessage }}</div>
    @endif

    <div class="flex flex-wrap justify-between gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search VMs..." class="px-3.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white w-64">
        <button wire:click="$set('showCreateModal', true)" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-sm font-medium text-white">+ Create VM</button>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
                <tr>
                    <th class="px-4 py-3">VMID / Name</th>
                    <th class="px-4 py-3">Node</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Resources</th>
                    <th class="px-4 py-3">Snapshots</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach($vms as $vm)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-white">{{ $vm->vmid }} &middot; {{ $vm->name }}</div>
                            <div class="text-xs text-slate-400">{{ $vm->os_type }} &middot; {{ $vm->ip_address ?? 'DHCP' }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-300">{{ $vm->node?->name }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ $vm->status === 'running' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-700 text-slate-300' }}">{{ $vm->status }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-300">{{ $vm->cpu_cores }}C ({{ $vm->cpu_usage_percent }}%) &middot; {{ round($vm->memory_mb/1024, 1) }}GB &middot; {{ $vm->disk_gb }}GB</td>
                        <td class="px-4 py-3 text-xs">
                            @foreach($vm->snapshots as $snap)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-800 text-slate-300 mr-1">
                                    {{ $snap->name }}
                                    <button wire:click="deleteSnapshot({{ $snap->id }})" class="text-rose-400 hover:text-rose-300">&times;</button>
                                </span>
                            @endforeach
                            <button wire:click="$set('snapshotVmId', {{ $vm->id }})" class="text-indigo-400 hover:underline">+Snap</button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1 text-xs">
                            <button wire:click="vmAction({{ $vm->id }}, 'start')" class="px-2 py-1 rounded bg-emerald-600/20 text-emerald-300">Start</button>
                            <button wire:click="vmAction({{ $vm->id }}, 'reboot')" class="px-2 py-1 rounded bg-indigo-600/20 text-indigo-300">Reboot</button>
                            <button wire:click="vmAction({{ $vm->id }}, 'stop')" class="px-2 py-1 rounded bg-amber-600/20 text-amber-300">Stop</button>
                            <button wire:click="deleteVm({{ $vm->id }})" wire:confirm="Delete VM {{ $vm->vmid }}?" class="px-2 py-1 rounded bg-rose-600/20 text-rose-300">Delete</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $vms->links() }}

    @if($snapshotVmId)
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 flex items-center gap-3">
            <input type="text" wire:model="snapshotName" placeholder="Snapshot name (e.g. pre-patch)" class="px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-sm text-white">
            <button wire:click="createSnapshot" class="px-3 py-1.5 rounded bg-indigo-600 text-xs text-white">Take Snapshot</button>
            <button wire:click="$set('snapshotVmId', null)" class="text-xs text-slate-400">Cancel</button>
        </div>
    @endif

    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4">
        <h3 class="text-sm font-semibold text-white mb-2">Recent Proxmox Tasks</h3>
        <div class="space-y-1.5 text-xs">
            @foreach($tasks as $task)
                <div class="flex justify-between bg-slate-950 px-3 py-2 rounded border border-slate-800">
                    <span class="text-slate-300 font-mono">{{ $task->upid }}</span>
                    <span class="text-emerald-400">{{ $task->status }}</span>
                </div>
            @endforeach
        </div>
    </div>

    @if($showCreateModal)
        <div class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-6 w-full max-w-md space-y-3">
                <h3 class="text-base font-semibold text-white">Create Simulated VM</h3>
                <select wire:model="nodeId" class="w-full px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                    @foreach($nodes as $n)<option value="{{ $n->id }}">{{ $n->name }}</option>@endforeach
                </select>
                <input type="text" wire:model="name" placeholder="VM Name" class="w-full px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                <div class="grid grid-cols-3 gap-2">
                    <input type="number" wire:model="cpu_cores" placeholder="Cores" class="px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                    <input type="number" wire:model="memory_mb" placeholder="RAM MB" class="px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                    <input type="number" wire:model="disk_gb" placeholder="Disk GB" class="px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button wire:click="$set('showCreateModal', false)" class="px-3 py-1.5 rounded bg-slate-800 text-sm">Cancel</button>
                    <button wire:click="createVm" class="px-4 py-1.5 rounded bg-indigo-600 text-sm text-white">Create</button>
                </div>
            </div>
        </div>
    @endif
</div>
