<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">Source</th><th class="px-4 py-3">Alert</th><th class="px-4 py-3">Severity</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($alerts as $a)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $a->source_name }}</td>
                    <td class="px-4 py-3">
                        <div class="text-xs font-semibold text-white">{{ $a->title }}</div>
                        <div class="text-xs text-slate-400">{{ $a->message }}</div>
                    </td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs uppercase {{ $a->severity === 'critical' ? 'bg-rose-500/20 text-rose-300' : 'bg-amber-500/20 text-amber-300' }}">{{ $a->severity }}</span></td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $a->status }}</td>
                    <td class="px-4 py-3 text-right space-x-1 text-xs">
                        @if($a->status === 'active')
                            <button wire:click="acknowledge({{ $a->id }})" class="px-2 py-1 rounded bg-amber-600/20 text-amber-300">Acknowledge</button>
                        @endif
                        @if($a->status !== 'resolved')
                            <button wire:click="resolve({{ $a->id }})" class="px-2 py-1 rounded bg-emerald-600/20 text-emerald-300">Resolve</button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
