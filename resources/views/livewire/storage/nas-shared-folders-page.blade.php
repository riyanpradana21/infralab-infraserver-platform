<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">Folder Name</th><th class="px-4 py-3">Path</th><th class="px-4 py-3">Volume / Pool</th><th class="px-4 py-3">Quota</th><th class="px-4 py-3">Access</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($folders as $folder)
                <tr>
                    <td class="px-4 py-3 font-medium text-white text-xs">{{ $folder->name }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-indigo-300">/{{ $folder->relative_path }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $folder->volume?->name }} ({{ $folder->volume?->pool?->name }})</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $folder->quota_gb }} GB</td>
                    <td class="px-4 py-3 text-xs text-emerald-300">{{ $folder->access_mode }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
