<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    @foreach($clusters as $cluster)
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
            <div class="flex justify-between items-center">
                <div>
                    <div class="font-semibold text-white">{{ $cluster->name }}</div>
                    <div class="text-xs text-slate-400">PVE v{{ $cluster->version }} &middot; Quorum: {{ $cluster->quorum_status }}</div>
                </div>
                <span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $cluster->status }}</span>
            </div>
            <div class="space-y-1.5 text-xs">
                @foreach($cluster->nodes as $node)
                    <div class="flex justify-between bg-slate-950 p-2.5 rounded border border-slate-800">
                        <span class="text-slate-200 font-medium">{{ $node->name }} ({{ $node->ip_address }})</span>
                        <span class="text-slate-400">CPU {{ $node->cpu_usage_percent }}% &middot; RAM {{ $node->memory_used_gb }}/{{ $node->memory_total_gb }}GB</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
