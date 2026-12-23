<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
        <h3 class="text-sm font-semibold text-white">Terminal Sessions</h3>
        @foreach($terminalSessions as $s)
            <div class="flex justify-between bg-slate-950 px-3 py-2 rounded border border-slate-800 text-xs">
                <div>
                    <div class="text-white font-medium">{{ $s->target_type }}: {{ $s->target_name }}</div>
                    <div class="text-slate-400">{{ $s->commands_count }} commands &middot; {{ $s->created_at->diffForHumans() }}</div>
                </div>
                <span class="px-2 py-0.5 rounded h-fit {{ $s->status === 'active' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-800 text-slate-400' }}">{{ $s->status }}</span>
            </div>
        @endforeach
    </div>
    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
        <h3 class="text-sm font-semibold text-white">Teleport Sessions</h3>
        @foreach($teleportSessions as $s)
            <div class="flex justify-between bg-slate-950 px-3 py-2 rounded border border-slate-800 text-xs">
                <div>
                    <div class="text-white font-medium">{{ $s->node?->hostname }}</div>
                    <div class="text-slate-400">{{ $s->teleport_user }} &middot; {{ $s->role_name }}</div>
                </div>
                <span class="px-2 py-0.5 rounded h-fit {{ $s->status === 'active' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-800 text-slate-400' }}">{{ $s->status }}</span>
            </div>
        @endforeach
    </div>
</div>
