<div class="space-y-4">
    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs">{{ $flashMessage }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($routers as $router)
            <div class="bg-slate-900 border {{ $selectedRouterId === $router->id ? 'border-indigo-500' : 'border-slate-800' }} rounded-xl p-5 space-y-3">
                <div class="flex justify-between items-start">
                    <div>
                        <button wire:click="$set('selectedRouterId', {{ $router->id }})" class="font-semibold text-white hover:text-indigo-300">{{ $router->identity }}</button>
                        <div class="text-xs text-slate-400">{{ $router->model }} &middot; RouterOS {{ $router->routeros_version }} &middot; {{ $router->management_ip }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded text-xs bg-emerald-500/15 text-emerald-300">{{ $router->status }}</span>
                </div>
                <div class="flex justify-between text-xs text-slate-300">
                    <span>CPU: {{ $router->cpu_usage_percent }}%</span>
                    <span>RAM: {{ $router->ram_used_mb }}/{{ $router->ram_total_mb }} MB</span>
                </div>
                <div class="flex gap-2 pt-1">
                    <button wire:click="reboot({{ $router->id }})" class="px-2.5 py-1 rounded bg-amber-600/20 text-amber-300 text-xs">Reboot</button>
                    <button wire:click="export({{ $router->id }})" class="px-2.5 py-1 rounded bg-indigo-600/20 text-indigo-300 text-xs">Export Config</button>
                </div>
            </div>
        @endforeach
    </div>

    @if($selected)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
                <h3 class="text-sm font-semibold text-white">IP Addresses ({{ $selected->identity }})</h3>
                <div class="flex gap-2">
                    <input type="text" wire:model="newIpAddress" placeholder="10.99.0.1/24" class="flex-1 px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
                    <input type="text" wire:model="newIpInterface" placeholder="ether1-wan" class="w-32 px-3 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
                    <button wire:click="addIp" class="px-3 py-1.5 rounded bg-indigo-600 text-xs text-white">Add IP</button>
                </div>
                <div class="space-y-1.5 text-xs">
                    @foreach($selected->ipAddresses as $ip)
                        <div class="flex justify-between bg-slate-950 px-3 py-2 rounded border border-slate-800">
                            <span class="font-mono text-white">{{ $ip->address }}</span>
                            <span class="text-slate-400">{{ $ip->interface_name }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
                <h3 class="text-sm font-semibold text-white">Firewall &amp; NAT Rules</h3>
                <div class="flex gap-2">
                    <select wire:model="fwChain" class="px-2 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
                        <option value="input">input</option><option value="forward">forward</option><option value="srcnat">srcnat</option>
                    </select>
                    <select wire:model="fwAction" class="px-2 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
                        <option value="accept">accept</option><option value="drop">drop</option><option value="masquerade">masquerade</option>
                    </select>
                    <input type="text" wire:model="fwPort" placeholder="Port" class="w-20 px-2 py-1.5 rounded bg-slate-950 border border-slate-700 text-xs text-white">
                    <button wire:click="addFirewallRule" class="px-3 py-1.5 rounded bg-indigo-600 text-xs text-white">Add Rule</button>
                </div>
                <div class="space-y-1.5 text-xs">
                    @foreach($selected->firewallRules as $rule)
                        <div class="flex justify-between bg-slate-950 px-3 py-2 rounded border border-slate-800">
                            <span class="text-white">{{ $rule->rule_type }} / {{ $rule->chain }} &rarr; {{ $rule->action }}</span>
                            <span class="text-slate-400">{{ $rule->dst_port ?? 'any' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if($exportedConfig)
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-4">
            <div class="flex justify-between items-center mb-2">
                <span class="text-xs font-semibold text-slate-300">Simulated RouterOS Export</span>
                <button wire:click="$set('exportedConfig', '')" class="text-xs text-slate-400">Close</button>
            </div>
            <pre class="text-xs font-mono text-emerald-300 overflow-x-auto">{{ $exportedConfig }}</pre>
        </div>
    @endif
</div>
