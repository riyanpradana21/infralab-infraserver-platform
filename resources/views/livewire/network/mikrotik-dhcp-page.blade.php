<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">Router</th><th class="px-4 py-3">IP Address</th><th class="px-4 py-3">MAC Address</th><th class="px-4 py-3">Hostname</th><th class="px-4 py-3">Status</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($leases as $lease)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $lease->router?->identity }}</td>
                    <td class="px-4 py-3 font-mono text-white text-xs">{{ $lease->ip_address }}</td>
                    <td class="px-4 py-3 font-mono text-slate-400 text-xs">{{ $lease->mac_address }}</td>
                    <td class="px-4 py-3 text-xs text-slate-200">{{ $lease->host_name }}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $lease->status }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
