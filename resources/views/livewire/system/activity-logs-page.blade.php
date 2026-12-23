<div class="space-y-4">
    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Filter activity logs..." class="px-3.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white w-64">
    <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
                <tr><th class="px-4 py-3">Time</th><th class="px-4 py-3">User</th><th class="px-4 py-3">Module / Action</th><th class="px-4 py-3">Description</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach($logs as $log)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-400">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-3 text-xs text-slate-300">{{ $log->user?->email ?? 'system' }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-indigo-300">{{ $log->module }} / {{ $log->action }}</td>
                        <td class="px-4 py-3 text-xs text-white">{{ $log->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
