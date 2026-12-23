<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search data centers..." class="px-3.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white w-64">
        <button wire:click="openCreate" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-sm font-medium text-white">+ Add Data Center</button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($datacenters as $dc)
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-base font-semibold text-white">{{ $dc->name }}</div>
                        <div class="text-xs text-slate-400">{{ $dc->code }} &middot; {{ $dc->location }} &middot; {{ $dc->tier }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-emerald-500/15 text-emerald-300">{{ $dc->status }}</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <div class="bg-slate-950 p-2.5 rounded-lg border border-slate-800"><span class="text-slate-400 block">Racks</span><span class="text-white font-semibold">{{ $dc->racks_count }}</span></div>
                    <div class="bg-slate-950 p-2.5 rounded-lg border border-slate-800"><span class="text-slate-400 block">Servers</span><span class="text-white font-semibold">{{ $dc->physical_servers_count }}</span></div>
                    <div class="bg-slate-950 p-2.5 rounded-lg border border-slate-800"><span class="text-slate-400 block">Temp / Power</span><span class="text-white font-semibold">{{ $dc->temperature_c }}°C / {{ $dc->power_usage_kw }}kW</span></div>
                </div>
                <div class="flex justify-end">
                    <button wire:click="delete({{ $dc->id }})" wire:confirm="Delete this data center?" class="text-xs text-rose-400 hover:underline">Delete</button>
                </div>
            </div>
        @endforeach
    </div>

    {{ $datacenters->links() }}

    @if($showModal)
        <div class="fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4">
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-6 w-full max-w-md space-y-4">
                <h3 class="text-base font-semibold text-white">Data Center</h3>
                <input type="text" wire:model="name" placeholder="Name" class="w-full px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                <input type="text" wire:model="code" placeholder="Code (e.g. JKT-DC03)" class="w-full px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                <input type="text" wire:model="location" placeholder="Location" class="w-full px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                <input type="text" wire:model="tier" placeholder="Tier" class="w-full px-3 py-2 rounded bg-slate-950 border border-slate-700 text-sm text-white">
                <div class="flex justify-end gap-2">
                    <button wire:click="$set('showModal', false)" class="px-3 py-1.5 rounded bg-slate-800 text-sm">Cancel</button>
                    <button wire:click="save" class="px-4 py-1.5 rounded bg-indigo-600 text-sm text-white">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>
