<div class="space-y-4">
    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs">{{ $flashMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="p-3 rounded-lg bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs">{{ $errorMessage }}</div>
    @endif

    @if($nas)
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-wrap justify-between items-center gap-4">
            <div>
                <div class="font-semibold text-white">{{ $nas->name }} ({{ $nas->model }})</div>
                <div class="text-xs text-slate-400">Health: <span class="font-semibold {{ $nas->health_status === 'healthy' ? 'text-emerald-400' : 'text-amber-400' }}">{{ strtoupper($nas->health_status) }}</span> &middot; Temp: {{ $nas->temperature_c }}°C</div>
            </div>
            <div class="flex gap-2">
                <button wire:click="simulateFailure" class="px-3 py-1.5 rounded bg-rose-600/20 text-rose-300 text-xs">Simulate Disk Failure</button>
                <button wire:click="simulateRecovery" class="px-3 py-1.5 rounded bg-emerald-600/20 text-emerald-300 text-xs">Simulate Recovery</button>
            </div>
        </div>
    @endif

    <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 flex flex-wrap gap-3 items-center">
        <input type="text" wire:model.live="currentPath" placeholder="Folder path" class="px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
        <input type="text" wire:model="newFolderName" placeholder="New subfolder" class="px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
        <button wire:click="createFolder" class="px-3 py-1.5 rounded bg-slate-800 text-xs text-white">Create Folder</button>
        <input type="file" wire:model="uploadFile" class="text-xs text-slate-300">
        <button wire:click="upload" class="px-3.5 py-1.5 rounded bg-indigo-600 text-xs text-white font-medium">Upload to NAS</button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
            <h3 class="text-sm font-semibold text-white">NAS File Browser (/{{ $currentPath }})</h3>
            @forelse($items as $item)
                <div class="flex justify-between items-center bg-slate-950 px-3 py-2 rounded border border-slate-800 text-xs">
                    <span class="text-slate-200 font-mono">{{ $item['type'] === 'directory' ? '[DIR] ' : '' }}{{ $item['name'] }} ({{ $item['size'] }} B)</span>
                    <div class="space-x-2">
                        @if($item['type'] === 'file')
                            <button wire:click="download('{{ $item['path'] }}')" class="text-indigo-400 hover:underline">Download</button>
                        @endif
                        <button wire:click="deleteFile('{{ $item['path'] }}')" class="text-rose-400 hover:underline">Delete</button>
                    </div>
                </div>
            @empty
                <div class="text-xs text-slate-500 py-4 text-center">No files in this directory.</div>
            @endforelse
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2">
            <h3 class="text-sm font-semibold text-white">File Activity History</h3>
            @foreach($activities as $act)
                <div class="flex justify-between bg-slate-950 px-3 py-2 rounded border border-slate-800 text-xs">
                    <span class="text-slate-200">{{ $act->action }}: <code class="text-indigo-300">{{ $act->file_path }}</code></span>
                    <span class="text-slate-400">{{ $act->username }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
