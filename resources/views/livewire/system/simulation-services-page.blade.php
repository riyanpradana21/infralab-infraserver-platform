<div class="space-y-4">
    @if($flashMessage)
        <div class="p-3 rounded-lg bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-xs">{{ $flashMessage }}</div>
    @endif
    <div class="flex justify-end">
        <button wire:click="checkHealth" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-xs font-medium text-white">Probe All Health Endpoints</button>
    </div>
    <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
                <tr><th class="px-4 py-3">Service</th><th class="px-4 py-3">Endpoint</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Uptime / Version</th><th class="px-4 py-3">Last Error</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach($services as $svc)
                    <tr>
                        <td class="px-4 py-3 font-medium text-white text-xs">{{ $svc->name }} <span class="text-slate-500">({{ $svc->service_key }})</span></td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-400">{{ $svc->endpoint }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs font-semibold {{ $svc->status === 'RUNNING' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300' }}">{{ $svc->status }}</span></td>
                        <td class="px-4 py-3 text-xs text-slate-300">{{ $svc->uptime_seconds }}s &middot; {{ $svc->version }}</td>
                        <td class="px-4 py-3 text-xs text-rose-300">{{ $svc->last_error ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
