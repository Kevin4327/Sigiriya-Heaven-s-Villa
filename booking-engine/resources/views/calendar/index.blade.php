<x-layouts.app title="Tape Chart / Calendar · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Room &amp; Cabana Tape Chart</h1>
            <p class="text-sm text-slate-500">Visual allocation matrix across all suites, cabanas, rooms &amp; villas</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('calendar.index', ['start' => $start->copy()->subDays(7)->toDateString(), 'days' => $daysCount]) }}" class="btn-secondary btn-sm">&larr; Prev 7d</a>
            <a href="{{ route('calendar.index', ['days' => $daysCount]) }}" class="btn-secondary btn-sm">Today</a>
            <a href="{{ route('calendar.index', ['start' => $start->copy()->addDays(7)->toDateString(), 'days' => $daysCount]) }}" class="btn-secondary btn-sm">Next 7d &rarr;</a>

            <div class="ml-2 inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-xs">
                @foreach ([14, 21, 30] as $d)
                    <a href="{{ route('calendar.index', ['start' => $start->toDateString(), 'days' => $d]) }}"
                       class="rounded-md px-2.5 py-1 font-medium {{ $daysCount === $d ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                        {{ $d }}d
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Filters & Legend --}}
    <form method="GET" action="{{ route('calendar.index') }}" class="mb-4 flex flex-wrap items-center gap-2 text-xs">
        <input type="hidden" name="start" value="{{ $start->toDateString() }}">
        <input type="hidden" name="days" value="{{ $daysCount }}">
        <select name="suite_type_id" onchange="this.form.submit()" class="input py-1 text-xs w-auto">
            <option value="">All Suite Categories</option>
            @foreach ($allSuiteTypes as $st)
                <option value="{{ $st->id }}" @selected(request('suite_type_id') == $st->id)>{{ $st->name }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" class="input py-1 text-xs w-auto">
            <option value="">All Active Statuses</option>
            @foreach (['pending','confirmed','checked_in','checked_out'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_',' ',$st)) }}</option>
            @endforeach
        </select>
        <select name="source" onchange="this.form.submit()" class="input py-1 text-xs w-auto">
            <option value="">All Sources</option>
            @foreach ($sources as $k => $v)
                <option value="{{ $k }}" @selected(request('source') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        @if (request()->hasAny(['suite_type_id','status','source']))
            <a href="{{ route('calendar.index', ['start' => $start->toDateString(), 'days' => $daysCount]) }}" class="btn-secondary btn-sm">Clear</a>
        @endif
    </form>

    <div class="mb-4 flex flex-wrap items-center gap-4 text-xs text-slate-600">
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-400"></span> Pending</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-brand-600"></span> Confirmed</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-600"></span> Checked In</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-slate-400"></span> Checked Out</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-sky-600"></span> OTA iCal Sync</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-rose-600"></span> Maintenance Block</span>
        <span class="ml-auto text-slate-500">Click any empty cell to create a booking for that unit &amp; date</span>
    </div>

    {{-- Unallocated Queue Banner --}}
    @if ($unallocated->isNotEmpty())
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50/70 p-3">
            <div class="mb-2 text-xs font-semibold text-amber-900">Unallocated Bookings in this Window ({{ $unallocated->count() }}) — Click to assign a specific unit:</div>
            <div class="flex flex-wrap gap-2">
                @foreach ($unallocated as $ub)
                    <a href="{{ route('bookings.show', $ub) }}" class="inline-flex items-center gap-2 rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-800 hover:border-brand-500">
                        <span class="font-semibold">{{ $ub->guest->full_name }}</span>
                        <span class="text-slate-500">{{ $ub->suiteType->name }}</span>
                        <span class="text-amber-700">{{ $ub->check_in->format('M j') }}–{{ $ub->check_out->format('M j') }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Tape Chart Matrix --}}
    <div class="card overflow-x-auto">
        <table class="w-full border-collapse text-xs">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50">
                    <th class="sticky left-0 z-10 min-w-[180px] border-r border-slate-200 bg-slate-50 px-3 py-2.5 text-left font-semibold text-slate-700">
                        Unit / Cabana
                    </th>
                    @foreach ($dates as $dt)
                        @php $isToday = $dt->isToday(); @endphp
                        <th class="min-w-[68px] border-r border-slate-200 px-1.5 py-2 text-center font-medium {{ $isToday ? 'bg-brand-50 text-brand-700' : 'text-slate-600' }}">
                            <div class="text-[10px] uppercase">{{ $dt->format('D') }}</div>
                            <div class="text-xs font-semibold">{{ $dt->format('j M') }}</div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($suiteTypes as $suite)
                    <tr class="border-b border-slate-200 bg-slate-100/80">
                        <td colspan="{{ count($dates) + 1 }}" class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                            {{ $suite->name }} ({{ $suite->category }}) · {{ $property->formatMoney($suite->base_rate) }}/night
                        </td>
                    </tr>
                    @foreach ($suite->rooms as $room)
                        @php $roomBookings = $byRoom->get($room->id, collect()); @endphp
                        <tr class="border-b border-slate-200 hover:bg-slate-50/60">
                            <td class="sticky left-0 z-10 border-r border-slate-200 bg-white px-3 py-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <div class="font-semibold text-slate-900">{{ $room->room_number }}</div>
                                        <div class="text-[11px] text-slate-500 truncate max-w-[130px]">{{ $room->name }}</div>
                                    </div>
                                    <x-status-badge :status="$room->housekeeping_status" />
                                </div>
                            </td>

                            @php $skip = 0; @endphp
                            @foreach ($dates as $idx => $dt)
                                @if ($skip > 0)
                                    @php $skip--; continue; @endphp
                                @endif

                                @php
                                    $dayStr = $dt->toDateString();
                                    $match = $roomBookings->first(function ($b) use ($dayStr) {
                                        return $b->check_in->toDateString() <= $dayStr && $b->check_out->toDateString() > $dayStr;
                                    });
                                    $blockMatch = ! $match ? $blocks->get($room->id, collect())->first(function ($bl) use ($dayStr) {
                                        return $bl->start_date->toDateString() <= $dayStr && $bl->end_date->toDateString() > $dayStr;
                                    }) : null;
                                @endphp

                                @if ($match)
                                    @php
                                        $bEnd = $match->check_out->copy()->startOfDay();
                                        $windowEnd = $end->copy()->startOfDay();
                                        $effectiveEnd = $bEnd->lt($windowEnd) ? $bEnd : $windowEnd;
                                        $span = max(1, (int) $dt->diffInDays($effectiveEnd));
                                        $skip = $span - 1;

                                        $barCls = match($match->status) {
                                            'pending' => 'bg-amber-500 text-white',
                                            'confirmed' => 'bg-brand-600 text-white',
                                            'checked_in' => 'bg-emerald-600 text-white',
                                            default => 'bg-slate-500 text-white',
                                        };
                                    @endphp
                                    <td colspan="{{ $span }}" class="border-r border-slate-200 p-1">
                                        <a href="{{ route('bookings.show', $match) }}"
                                           title="{{ $match->guest->full_name }} ({{ $match->reference }}) · {{ $match->check_in->format('M j') }}–{{ $match->check_out->format('M j') }}"
                                           class="flex items-center justify-between gap-1.5 rounded-md px-2 py-1.5 text-[11px] font-medium shadow-xs transition hover:opacity-90 {{ $barCls }}">
                                            <span class="truncate">{{ $match->guest->full_name }}</span>
                                            <span class="shrink-0 opacity-80">{{ $match->nights }}n</span>
                                        </a>
                                    </td>
                                @elseif ($blockMatch)
                                    @php
                                        $blEnd = $blockMatch->end_date->copy()->startOfDay();
                                        $windowEnd = $end->copy()->startOfDay();
                                        $effectiveEnd = $blEnd->lt($windowEnd) ? $blEnd : $windowEnd;
                                        $span = max(1, (int) $dt->diffInDays($effectiveEnd));
                                        $skip = $span - 1;
                                        $isIcal = $blockMatch->ical_feed_id !== null;
                                    @endphp
                                    <td colspan="{{ $span }}" class="border-r border-slate-200 p-1">
                                        <div title="{{ $blockMatch->reason }}"
                                             class="flex items-center justify-between gap-1 rounded-md {{ $isIcal ? 'bg-sky-600' : 'bg-rose-600' }} px-2 py-1.5 text-[11px] font-medium text-white">
                                            <span class="truncate">{{ $isIcal ? $blockMatch->reason : 'Blocked: ' . $blockMatch->reason }}</span>
                                        </div>
                                    </td>
                                @else
                                    <td class="border-r border-slate-200 p-1 text-center {{ $dt->isToday() ? 'bg-brand-50/40' : '' }}">
                                        <a href="{{ route('bookings.create', ['room_id' => $room->id, 'suite_type_id' => $suite->id, 'check_in' => $dayStr, 'check_out' => $dt->copy()->addDay()->toDateString()]) }}"
                                           class="block h-7 w-full rounded hover:bg-brand-50" title="Book {{ $room->room_number }} on {{ $dt->format('M j') }}"></a>
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
