<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    @foreach($olts as $olt)
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-2">
            <div class="flex justify-between items-start">
                <div>
                    <div class="font-semibold text-white">{{ $olt->name }}</div>
                    <div class="text-xs text-slate-400">{{ $olt->vendor }} {{ $olt->model }} &middot; {{ $olt->management_ip }}</div>
                </div>
                <span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $olt->status }}</span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-xs pt-2">
                <div class="bg-slate-950 p-2 rounded border border-slate-800"><span class="text-slate-400 block">PON Ports</span><span class="text-white font-semibold">{{ $olt->pon_ports_count }}</span></div>
                <div class="bg-slate-950 p-2 rounded border border-slate-800"><span class="text-slate-400 block">ONUs</span><span class="text-white font-semibold">{{ $olt->onus_count }}</span></div>
                <div class="bg-slate-950 p-2 rounded border border-slate-800"><span class="text-slate-400 block">Temp</span><span class="text-white font-semibold">{{ $olt->temperature_c }}°C</span></div>
            </div>
        </div>
    @endforeach
</div>
