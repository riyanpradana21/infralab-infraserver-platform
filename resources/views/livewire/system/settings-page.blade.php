<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">Key</th><th class="px-4 py-3">Value</th><th class="px-4 py-3">Group</th><th class="px-4 py-3">Description</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($settings as $s)
                <tr>
                    <td class="px-4 py-3 font-mono text-xs text-indigo-300">{{ $s->key }}</td>
                    <td class="px-4 py-3 text-xs text-white">{{ $s->is_encrypted ? '********' : $s->value }}</td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $s->group }}</td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $s->description }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
