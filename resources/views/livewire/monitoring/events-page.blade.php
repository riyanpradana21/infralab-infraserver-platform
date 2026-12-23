<div class="bg-slate-900 border border-slate-800 rounded-xl overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-950 text-slate-400 text-xs uppercase border-b border-slate-800">
            <tr><th class="px-4 py-3">Time</th><th class="px-4 py-3">Source</th><th class="px-4 py-3">Event</th><th class="px-4 py-3">Message</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach($events as $e)
                <tr>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $e->occurred_at->format('H:i:s') }}</td>
                    <td class="px-4 py-3 text-xs text-white">{{ $e->source_name }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-indigo-300">{{ $e->event_type }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $e->message }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
