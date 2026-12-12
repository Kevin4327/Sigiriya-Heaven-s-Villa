<x-layouts.app title="Notifications & Alerts · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Notifications &amp; Operational Alerts</h1>
            <p class="text-sm text-slate-500">Live front-desk alerts, website booking requests, cancellations &amp; channel sync notices</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn-secondary btn-sm">Mark All Read</button>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Live Operational Alerts --}}
        <div class="space-y-4">
            <div class="card p-5 space-y-3">
                <h2 class="text-sm font-semibold text-slate-900">Live Operational Alerts ({{ count($alerts) }})</h2>
                @forelse ($alerts as $al)
                    <a href="{{ $al['url'] }}"
                       class="block rounded-lg border p-3 text-xs transition hover:opacity-90 {{ $al['severity'] === 'warning' ? 'border-amber-200 bg-amber-50/70 text-amber-900' : 'border-brand-200 bg-brand-50/60 text-brand-800' }}">
                        <div class="font-semibold">{{ $al['title'] }}</div>
                        <div class="mt-1 text-[11px] opacity-80">Open &rarr;</div>
                    </a>
                @empty
                    <p class="text-xs text-slate-500">No active operational alerts right now.</p>
                @endforelse
            </div>
        </div>

        {{-- Activity Notifications Feed --}}
        <div class="lg:col-span-2 card">
            <div class="card-title">Recent System Notifications</div>
            <div class="divide-y divide-slate-200">
                @forelse ($notifications as $n)
                    @php
                        $dotCls = match($n->severity) {
                            'danger' => 'bg-rose-500',
                            'warning' => 'bg-amber-500',
                            'success' => 'bg-emerald-500',
                            default => 'bg-brand-500',
                        };
                    @endphp
                    <div class="flex items-start justify-between gap-4 p-4 {{ $n->read_at ? 'opacity-70' : 'bg-brand-50/20' }}">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $dotCls }}"></span>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900">{{ $n->title }}</div>
                                @if ($n->message)
                                    <div class="mt-0.5 text-xs text-slate-600">{{ $n->message }}</div>
                                @endif
                                <div class="mt-1 text-[11px] text-slate-400">{{ $n->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                        <div class="shrink-0">
                            <form method="POST" action="{{ route('notifications.read', $n) }}">
                                @csrf
                                <button type="submit" class="btn-secondary btn-sm">
                                    {{ $n->link_url ? 'Open' : ($n->read_at ? 'Read' : 'Mark Read') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">No system notifications yet.</div>
                @endforelse
            </div>
            <div class="p-4">{{ $notifications->links() }}</div>
        </div>
    </div>
</x-layouts.app>
