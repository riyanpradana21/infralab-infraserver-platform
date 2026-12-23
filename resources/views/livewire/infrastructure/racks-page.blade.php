<div class="space-y-4">
    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search racks..." class="px-3.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white w-64">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach($racks as $rack)
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
                <div class="flex justify-between items-start">
                    <div>
                        <div class="font-semibold text-white">{{ $rack->name }}</div>
                        <div class="text-xs text-slate-400">{{ $rack->code }} &middot; {{ $rack->datacenter?->name }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $rack->status }}</span>
                </div>
                <div class="text-xs text-slate-300 flex justify-between">
                    <span>Units: {{ $rack->used_units }} / {{ $rack->total_units }}U</span>
                    <span>Power: {{ $rack->power_draw_kw }} / {{ $rack->power_limit_kw }} kW</span>
                </div>
                <div class="space-y-1.5 pt-2 border-t border-slate-800">
                    @forelse($rack->devices as $dev)
                        <div class="flex justify-between text-xs bg-slate-950 px-2.5 py-1.5 rounded border border-slate-800">
                            <span class="text-slate-200 truncate">{{ $dev->label }}</span>
                            <span class="text-slate-400">U{{ $dev->u_start }} ({{ $dev->u_height }}U)</span>
                        </div>
                    @empty
                        <div class="text-xs text-slate-500">No rack devices</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
    {{ $racks->links() }}
</div>
