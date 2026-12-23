<div class="space-y-4">
    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs">{{ $flashMessage }}</div>
    @endif

    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 flex flex-wrap gap-3 items-center">
        <select wire:model="selectedRole" class="px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
            @foreach($roles as $role)<option value="{{ $role->name }}">{{ $role->name }} (TTL {{ $role->max_session_ttl }})</option>@endforeach
        </select>
        <input type="text" wire:model="reason" placeholder="Access reason" class="flex-1 min-w-[200px] px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach($nodes as $node)
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
                <div class="flex justify-between items-center">
                    <span class="font-semibold text-white text-sm">{{ $node->hostname }}</span>
                    <span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $node->node_type }}</span>
                </div>
                <div class="text-xs text-slate-400">{{ $node->cluster_name }} &middot; {{ $node->ip_address }}</div>
                <button wire:click="connect({{ $node->id }})" class="w-full py-1.5 rounded bg-indigo-600 hover:bg-indigo-500 text-xs text-white font-medium">Start Simulated Session</button>
            </div>
        @endforeach
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
        <h3 class="text-sm font-semibold text-white">Teleport Audit Sessions</h3>
        @foreach($sessions as $s)
            <div class="flex justify-between items-center bg-slate-950 px-3 py-2 rounded border border-slate-800 text-xs">
                <div>
                    <span class="text-white font-medium">{{ $s->node?->hostname }}</span>
                    <span class="text-slate-400"> &middot; {{ $s->teleport_user }} ({{ $s->role_name }}) &middot; {{ $s->access_reason }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded {{ $s->status === 'active' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-800 text-slate-400' }}">{{ $s->status }}</span>
                    @if($s->status === 'active')
                        <button wire:click="closeSession({{ $s->id }})" class="text-rose-400 hover:underline">Terminate</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
