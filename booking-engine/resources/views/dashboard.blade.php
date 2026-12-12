<x-layouts.app title="Overview · Nexa Booking">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">{{ $property->name }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ now()->format('l, M j, Y') }} · Check-in {{ $property->check_in_time }} · Check-out {{ $property->check_out_time }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('public.book', $property->slug) }}" target="_blank" class="btn-secondary btn-sm">Public booking site &#8599;</a>
            @if (auth()->user()->hasAnyRole(['admin','manager','receptionist']))
                <a href="{{ route('bookings.create') }}" class="btn-primary btn-sm">+ New booking</a>
            @endif
        </div>
    </div>

    {{-- Clean 4-Stat KPI Strip (tabular-nums, quiet chrome, unslopped) --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5">
            <div class="text-xs text-slate-500">Occupancy today</div>
            <div class="mt-1.5 flex items-baseline gap-2 tabular-nums">
                <span class="text-2xl font-semibold text-slate-900">{{ $occupancyRate }}%</span>
                <span class="text-xs text-slate-500">{{ $occupiedToday }}/{{ $totalRooms }} units</span>
            </div>
        </div>
        <div class="card p-5">
            <div class="text-xs text-slate-500">Pending confirmations</div>
            <div class="mt-1.5 flex items-baseline gap-2 tabular-nums">
                <span class="text-2xl font-semibold {{ $pendingBookings->isNotEmpty() ? 'text-amber-600' : 'text-slate-900' }}">{{ $pendingBookings->count() }}</span>
                <span class="text-xs text-slate-500">awaiting review</span>
            </div>
        </div>
        <div class="card p-5">
            <div class="text-xs text-slate-500">Today's movement</div>
            <div class="mt-1.5 flex items-baseline gap-2 tabular-nums">
                <span class="text-2xl font-semibold text-slate-900">{{ $arrivalsToday->count() }} in</span>
                <span class="text-xs text-slate-500">· {{ $departuresToday->count() }} out ({{ $inHouseCount }} staying)</span>
            </div>
        </div>
        <div class="card p-5">
            <div class="text-xs text-slate-500">Booked revenue ({{ now()->format('M') }})</div>
            <div class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">{{ $property->formatMoney($monthlyRevenue) }}</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Main Operational Column --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Pending Confirmations --}}
            <div class="card">
                <div class="card-title flex items-center justify-between">
                    <span>Pending confirmations</span>
                    <a href="{{ route('bookings.index', ['status' => 'pending']) }}" class="text-xs font-medium text-brand-600 hover:underline">View all</a>
                </div>
                @if ($pendingBookings->isEmpty())
                    <div class="p-6 text-center text-xs text-slate-500">No pending booking requests</div>
                @else
                    <div class="divide-y divide-slate-200">
                        @foreach ($pendingBookings as $b)
                            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('bookings.show', $b) }}" class="text-sm font-medium text-slate-900 hover:text-brand-600">{{ $b->guest->full_name }}</a>
                                        <span class="font-mono text-[11px] text-slate-500">{{ $b->reference }}</span>
                                        <span class="badge bg-slate-100 text-slate-600">{{ str_replace('_', ' ', $b->source) }}</span>
                                    </div>
                                    <div class="mt-0.5 text-xs text-slate-500 tabular-nums">
                                        {{ $b->suiteType->name }} · {{ $b->check_in->format('M j') }}–{{ $b->check_out->format('M j') }} ({{ $b->nights }}n) · {{ $property->formatMoney($b->total_amount) }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($wa = $b->guest->whatsappUrl("Hi {$b->guest->full_name}, regarding your booking {$b->reference} at {$property->name} ({$b->check_in->format('M j')} - {$b->check_out->format('M j')})."))
                                        <a href="{{ $wa }}" target="_blank" class="btn-secondary btn-sm text-emerald-700">WhatsApp</a>
                                    @endif
                                    <form method="POST" action="{{ route('bookings.status', $b) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="confirmed">
                                        <button type="submit" class="btn-success btn-sm">Confirm</button>
                                    </form>
                                    <a href="{{ route('bookings.show', $b) }}" class="btn-secondary btn-sm">Open</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Today's Arrivals & Departures --}}
            <div class="card">
                <div class="card-title">Front desk today</div>
                <div class="grid divide-y sm:grid-cols-2 sm:divide-x sm:divide-y-0 divide-slate-200">
                    <div class="p-5 space-y-3">
                        <div class="text-xs font-medium text-slate-500">Arrivals ({{ $arrivalsToday->count() }})</div>
                        @forelse ($arrivalsToday as $a)
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3">
                                <div class="min-w-0">
                                    <a href="{{ route('bookings.show', $a) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-brand-600">{{ $a->guest->full_name }}</a>
                                    <div class="text-xs text-slate-500">{{ $a->suiteType->name }} · {{ $a->room?->room_number ?? 'Unallocated' }}</div>
                                </div>
                                <form method="POST" action="{{ route('bookings.status', $a) }}" class="shrink-0">
                                    @csrf
                                    <input type="hidden" name="status" value="checked_in">
                                    <button type="submit" class="btn-primary btn-sm">Check in</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">No arrivals scheduled today</p>
                        @endforelse
                    </div>

                    <div class="p-5 space-y-3">
                        <div class="text-xs font-medium text-slate-500">Departures ({{ $departuresToday->count() }})</div>
                        @forelse ($departuresToday as $d)
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3">
                                <div class="min-w-0">
                                    <a href="{{ route('bookings.show', $d) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-brand-600">{{ $d->guest->full_name }}</a>
                                    <div class="text-xs text-slate-500 tabular-nums">{{ $d->room?->room_number ?? '—' }} · Due {{ $property->formatMoney($d->balanceDue()) }}</div>
                                </div>
                                <form method="POST" action="{{ route('bookings.status', $d) }}" class="shrink-0">
                                    @csrf
                                    <input type="hidden" name="status" value="checked_out">
                                    <button type="submit" class="btn-secondary btn-sm">Check out</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">No departures scheduled today</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Rail: Unallocated & Housekeeping --}}
        <div class="space-y-6">
            <div class="card">
                <div class="card-title flex items-center justify-between">
                    <span>Unallocated units</span>
                    <span class="font-mono text-xs text-slate-500">{{ $unallocatedConfirmed->count() }}</span>
                </div>
                <div class="p-4 space-y-2.5">
                    @forelse ($unallocatedConfirmed as $u)
                        <a href="{{ route('bookings.show', $u) }}" class="block rounded-lg border border-slate-200 p-3 hover:border-brand-500">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-medium text-slate-900 truncate">{{ $u->guest->full_name }}</span>
                                <x-status-badge :status="$u->status" />
                            </div>
                            <div class="mt-1 text-xs text-slate-500">{{ $u->suiteType->name }} · {{ $u->check_in->format('M j') }}–{{ $u->check_out->format('M j') }}</div>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500">All upcoming stays have a unit assigned</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-title flex items-center justify-between">
                    <span>Housekeeping</span>
                    <a href="{{ route('rooms.index') }}" class="text-xs font-medium text-brand-600 hover:underline">All units</a>
                </div>
                <div class="p-4 space-y-2">
                    @forelse ($dirtyRooms as $r)
                        <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                            <div>
                                <div class="text-sm font-medium text-slate-900">{{ $r->room_number }}</div>
                                <div class="text-xs text-slate-500">{{ $r->suiteType->name }}</div>
                            </div>
                            <form method="POST" action="{{ route('rooms.housekeeping', $r) }}">
                                @csrf
                                <input type="hidden" name="housekeeping_status" value="clean">
                                <button type="submit" class="btn-secondary btn-sm">Mark clean</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">All units are clean and ready</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
