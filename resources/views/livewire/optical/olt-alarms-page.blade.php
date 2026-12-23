<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">OLT / ONU</th><th class="px-4 py-3">Code</th><th class="px-4 py-3">Message</th><th class="px-4 py-3">Severity</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($alarms as $alarm)
                <tr>
                    <td class="px-4 py-3 text-xs text-white">{{ $alarm->olt?->name }} / {{ $alarm->onu?->serial_number ?? '-' }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-amber-300">{{ $alarm->alarm_code }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $alarm->message }}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs uppercase bg-rose-500/15 text-rose-300">{{ $alarm->severity }}</span></td>
                    <td class="px-4 py-3 text-xs">{{ $alarm->is_resolved ? 'Resolved' : 'Active' }}</td>
                    <td class="px-4 py-3 text-right">
                        @if(!$alarm->is_resolved)
                            <button wire:click="resolve({{ $alarm->id }})" class="px-2.5 py-1 rounded bg-emerald-600/20 text-emerald-300 text-xs">Resolve</button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
