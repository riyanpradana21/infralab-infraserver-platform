<div class="space-y-4">
    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs">{{ $flashMessage }}</div>
    @endif

    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 flex flex-wrap gap-2 items-center">
        <select wire:model="ponPortId" class="px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
            @foreach($ponPorts as $p)<option value="{{ $p->id }}">{{ $p->olt?->name }} - {{ $p->port_name }}</option>@endforeach
        </select>
        <input type="text" wire:model="serialNumber" placeholder="SN (e.g. HWTC48579901)" class="px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
        <input type="text" wire:model="customerName" placeholder="Customer Name" class="px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
        <button wire:click="registerOnu" class="px-3.5 py-1.5 rounded bg-indigo-600 text-xs text-white font-medium">+ Register ONU</button>
    </div>

    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search ONU serial or customer..." class="px-3.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white w-64">

    <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
                <tr>
                    <th class="px-4 py-3">Serial / Customer</th>
                    <th class="px-4 py-3">OLT / PON</th>
                    <th class="px-4 py-3">RX / TX Power</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Simulation Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach($onus as $onu)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-mono font-semibold text-white text-xs">{{ $onu->serial_number }}</div>
                            <div class="text-xs text-slate-400">{{ $onu->customer_name }} &middot; {{ $onu->model }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-300">{{ $onu->olt?->name }} ({{ $onu->ponPort?->port_name }})</td>
                        <td class="px-4 py-3 text-xs">
                            <span class="{{ $onu->rx_power_dbm < -28 ? 'text-rose-400' : 'text-emerald-300' }}">{{ $onu->rx_power_dbm }} dBm</span> / <span class="text-slate-400">{{ $onu->tx_power_dbm }} dBm</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs uppercase {{ $onu->status === 'online' ? 'bg-emerald-500/15 text-emerald-300' : ($onu->status === 'los' ? 'bg-rose-500/20 text-rose-300' : 'bg-slate-700 text-slate-300') }}">{{ $onu->status }}</span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1 text-xs">
                            <button wire:click="onuAction({{ $onu->id }}, 'enable')" class="px-2 py-1 rounded bg-emerald-600/20 text-emerald-300">Enable</button>
                            <button wire:click="onuAction({{ $onu->id }}, 'disable')" class="px-2 py-1 rounded bg-slate-700 text-slate-300">Disable</button>
                            <button wire:click="onuAction({{ $onu->id }}, 'simulate_los')" class="px-2 py-1 rounded bg-rose-600/20 text-rose-300">Sim LOS</button>
                            <button wire:click="onuAction({{ $onu->id }}, 'simulate_recovery')" class="px-2 py-1 rounded bg-cyan-600/20 text-cyan-300">Recover</button>
                            <button wire:click="onuAction({{ $onu->id }}, 'remove')" wire:confirm="Remove ONU?" class="px-2 py-1 rounded bg-rose-900/40 text-rose-300">Remove</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $onus->links() }}
</div>
