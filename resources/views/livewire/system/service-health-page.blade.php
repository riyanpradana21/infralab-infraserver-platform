<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">Checked At</th><th class="px-4 py-3">Service</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Latency</th><th class="px-4 py-3">Details</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($checks as $c)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $c->checked_at->format('H:i:s') }}</td>
                    <td class="px-4 py-3 text-xs text-white">{{ $c->service?->name }}</td>
                    <td class="px-4 py-3 text-xs"><span class="px-2 py-0.5 rounded {{ $c->status === 'RUNNING' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300' }}">{{ $c->status }}</span></td>
                    <td class="px-4 py-3 text-xs text-cyan-300">{{ $c->response_time_ms }} ms</td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $c->details }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
