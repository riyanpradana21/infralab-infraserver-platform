<div class="space-y-4">
    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs">{{ $flashMessage }}</div>
    @endif

    @if($server)
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-wrap justify-between items-center gap-4">
            <div>
                <div class="font-semibold text-white">{{ $server->name }} (SFTPGo)</div>
                <div class="text-xs text-slate-400">External SFTP Client: <code class="text-indigo-300">sftp -P {{ $server->port }} infra_sftp@{{ $server->host }}</code></div>
            </div>
            <span class="px-2.5 py-1 rounded text-xs font-semibold {{ $server->status === 'online' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-amber-500/15 text-amber-300' }}">{{ strtoupper($server->status) }}</span>
        </div>
    @endif

    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 flex flex-wrap gap-3 items-center">
        <input type="text" wire:model.live="targetDir" placeholder="Directory (e.g. backups)" class="px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
        <input type="file" wire:model="uploadFile" class="text-xs text-slate-300">
        <button wire:click="upload" class="px-3.5 py-1.5 rounded bg-indigo-600 text-xs text-white font-medium">Upload to SFTP</button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
            <h3 class="text-sm font-semibold text-white">Files in /{{ $targetDir }}</h3>
            @forelse($files as $f)
                <div class="flex justify-between items-center bg-slate-950 px-3 py-2 rounded border border-slate-800 text-xs">
                    <span class="text-slate-200 font-mono">{{ $f['name'] }} ({{ $f['size'] }} B)</span>
                    @if($f['type'] === 'file')
                        <div class="space-x-2">
                            <button wire:click="download('{{ $f['path'] }}')" class="text-indigo-400 hover:underline">Download</button>
                            <button wire:click="deleteFile('{{ $f['path'] }}')" class="text-rose-400 hover:underline">Delete</button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="text-xs text-slate-500 py-4 text-center">Directory is empty.</div>
            @endforelse
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
            <h3 class="text-sm font-semibold text-white">Recent Transfers</h3>
            @foreach($transfers as $tr)
                <div class="flex justify-between bg-slate-950 px-3 py-2 rounded border border-slate-800 text-xs">
                    <span class="text-slate-200 font-mono">{{ $tr->direction }}: {{ $tr->file_path }}</span>
                    <span class="text-slate-400">{{ $tr->username }} &middot; {{ $tr->file_size_bytes }} B</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
