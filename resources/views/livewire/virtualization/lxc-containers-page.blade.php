<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr>
                <th class="px-4 py-3">CTID / Hostname</th>
                <th class="px-4 py-3">Node</th>
                <th class="px-4 py-3">Template</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($containers as $ct)
                <tr>
                    <td class="px-4 py-3 font-medium text-white">{{ $ct->ctid }} &middot; {{ $ct->hostname }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $ct->node?->name }}</td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $ct->template }}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-xs {{ $ct->status === 'running' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-700 text-slate-300' }}">{{ $ct->status }}</span></td>
                    <td class="px-4 py-3 text-right">
                        <button wire:click="toggle({{ $ct->id }})" class="px-2.5 py-1 rounded bg-indigo-600/20 text-indigo-300 text-xs">
                            {{ $ct->status === 'running' ? 'Stop' : 'Start' }}
                        </button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
