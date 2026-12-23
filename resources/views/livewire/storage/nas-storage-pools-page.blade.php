<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    @foreach($pools as $pool)
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
            <div class="flex justify-between items-center">
                <div>
                    <div class="font-semibold text-white">{{ $pool->name }} ({{ $pool->raid_type }})</div>
                    <div class="text-xs text-slate-400">{{ $pool->nasDevice?->name }}</div>
                </div>
                <span class="px-2 py-0.5 rounded text-xs {{ $pool->status === 'healthy' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300' }}">{{ $pool->status }}</span>
            </div>
            <div class="text-xs text-slate-300">Used: {{ $pool->used_gb }} / {{ $pool->total_gb }} GB</div>
            <div class="space-y-1 text-xs">
                @foreach($pool->volumes as $vol)
                    <div class="flex justify-between bg-slate-950 px-3 py-2 rounded border border-slate-800">
                        <span class="text-white">{{ $vol->name }} ({{ $vol->filesystem }})</span>
                        <span class="text-slate-400">{{ $vol->used_gb }} / {{ $vol->capacity_gb }} GB</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
