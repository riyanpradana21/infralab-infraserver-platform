<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    @foreach($nodes as $node)
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
            <div class="flex justify-between items-start">
                <div>
                    <div class="font-semibold text-white">{{ $node->name }}</div>
                    <div class="text-xs text-slate-400">{{ $node->ip_address }} &middot; {{ $node->pve_version }}</div>
                </div>
                <span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $node->status }}</span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-xs">
                <div class="bg-slate-950 p-2 rounded border border-slate-800"><span class="text-slate-400 block">CPU</span><span class="text-white font-semibold">{{ $node->cpu_usage_percent }}% ({{ $node->cpu_cores }}c)</span></div>
                <div class="bg-slate-950 p-2 rounded border border-slate-800"><span class="text-slate-400 block">Memory</span><span class="text-white font-semibold">{{ $node->memory_used_gb }}/{{ $node->memory_total_gb }}GB</span></div>
                <div class="bg-slate-950 p-2 rounded border border-slate-800"><span class="text-slate-400 block">VMs / LXC</span><span class="text-white font-semibold">{{ $node->virtual_machines_count }} / {{ $node->lxc_containers_count }}</span></div>
            </div>
            <div class="space-y-1 text-xs">
                <div class="text-slate-400 font-medium">Storage Pools</div>
                @foreach($node->storages as $st)
                    <div class="flex justify-between bg-slate-950 px-2.5 py-1.5 rounded border border-slate-800">
                        <span class="text-slate-200">{{ $st->name }} ({{ $st->type }})</span>
                        <span class="text-slate-400">{{ $st->used_gb }} / {{ $st->total_gb }} GB</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
