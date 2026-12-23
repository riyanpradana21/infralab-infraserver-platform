<div class="space-y-4">
    <div class="flex justify-end">
        <button wire:click="sampleNow" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-xs font-medium text-white">Generate Telemetry Sample Now</button>
    </div>
    <div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
                <tr><th class="px-4 py-3">Source</th><th class="px-4 py-3">Metric</th><th class="px-4 py-3">Value</th><th class="px-4 py-3">Recorded At</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach($metrics as $m)
                    <tr>
                        <td class="px-4 py-3 text-xs text-white">{{ $m->source_name }} <span class="text-slate-500">({{ $m->source_type }})</span></td>
                        <td class="px-4 py-3 font-mono text-xs text-indigo-300">{{ $m->metric_name }}</td>
                        <td class="px-4 py-3 text-xs text-emerald-300 font-semibold">{{ $m->metric_value }}{{ $m->unit }}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">{{ $m->recorded_at->format('Y-m-d H:i:s') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
