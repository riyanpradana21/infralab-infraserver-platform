<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr>
                <th class="px-4 py-3">Router</th>
                <th class="px-4 py-3">Interface</th>
                <th class="px-4 py-3">MAC / MTU</th>
                <th class="px-4 py-3">Traffic (RX / TX)</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($interfaces as $iface)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $iface->router?->identity }}</td>
                    <td class="px-4 py-3 font-medium text-white">{{ $iface->name }} <span class="text-xs text-slate-500">({{ $iface->type }})</span></td>
                    <td class="px-4 py-3 text-xs text-slate-400 font-mono">{{ $iface->mac_address }} &middot; {{ $iface->mtu }}</td>
                    <td class="px-4 py-3 text-xs text-cyan-300">{{ $iface->rx_mbps }} / {{ $iface->tx_mbps }} Mbps</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs {{ $iface->enabled ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300' }}">{{ $iface->enabled ? 'enabled' : 'disabled' }}</span></td>
                    <td class="px-4 py-3 text-right">
                        <button wire:click="toggle({{ $iface->id }})" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200">{{ $iface->enabled ? 'Disable' : 'Enable' }}</button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
