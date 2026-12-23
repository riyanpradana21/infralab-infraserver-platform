<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">OLT</th><th class="px-4 py-3">Port</th><th class="px-4 py-3">Tech</th><th class="px-4 py-3">TX Power</th><th class="px-4 py-3">Utilization</th><th class="px-4 py-3">ONUs</th><th class="px-4 py-3">Status</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($ports as $port)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $port->olt?->name }} ({{ $port->olt?->vendor }})</td>
                    <td class="px-4 py-3 font-mono text-xs text-white">{{ $port->port_name }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $port->technology }}</td>
                    <td class="px-4 py-3 text-xs text-cyan-300">{{ $port->tx_power_dbm }} dBm</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $port->utilization_percent }}%</td>
                    <td class="px-4 py-3 text-xs text-white">{{ $port->onus_count }} / {{ $port->max_onus }}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $port->status }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
