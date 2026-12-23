<div class="space-y-6">
    <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
                <tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3 text-xs font-medium text-white">{{ $u->name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-300">{{ $u->email }}</td>
                        <td class="px-4 py-3 text-xs text-indigo-300">{{ $u->role?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs">{{ $u->is_active ? 'Active' : 'Disabled' }}</td>
                        <td class="px-4 py-3 text-right">
                            @if($u->email !== 'admin@infra.local')
                                <button wire:click="toggleActive({{ $u->id }})" class="px-2.5 py-1 rounded bg-slate-800 text-xs text-slate-200">{{ $u->is_active ? 'Disable' : 'Enable' }}</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($roles as $role)
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
                <div class="font-semibold text-white text-sm">{{ $role->name }}</div>
                <div class="text-xs text-slate-400">{{ $role->description }}</div>
                <div class="flex flex-wrap gap-1 pt-1">
                    @foreach($role->permissions as $p)
                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-[11px] text-indigo-300">{{ $p->slug }}</span>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
