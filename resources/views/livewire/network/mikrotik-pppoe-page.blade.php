<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">Username</th><th class="px-4 py-3">Router</th><th class="px-4 py-3">IP Address</th><th class="px-4 py-3">Profile</th><th class="px-4 py-3">RX / TX</th><th class="px-4 py-3">Status</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($sessions as $s)
                <tr>
                    <td class="px-4 py-3 font-medium text-white text-xs">{{ $s->username }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $s->router?->identity }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-slate-300">{{ $s->ip_address }}</td>
                    <td class="px-4 py-3 text-xs text-indigo-300">{{ $s->profile }}</td>
                    <td class="px-4 py-3 text-xs text-cyan-300">{{ $s->rx_mbps }} / {{ $s->tx_mbps }} Mbps</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $s->status }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
