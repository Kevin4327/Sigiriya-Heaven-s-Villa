<x-layouts.app title="Rooms & Cabanas · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Rooms, Cabanas &amp; Housekeeping</h1>
            <p class="text-sm text-slate-500">Manage physical inventory units, occupancy &amp; housekeeping readiness</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="card overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50">
                            <th class="th">Unit</th>
                            <th class="th">Suite Category</th>
                            <th class="th">Zone / Floor</th>
                            <th class="th">Occupancy</th>
                            <th class="th">Housekeeping</th>
                            <th class="th text-right">Quick Update</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($rooms as $r)
                            @php $occ = $activeBookingsByRoom->get($r->id); @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="td">
                                    <div class="font-semibold text-slate-900">{{ $r->room_number }}</div>
                                    <div class="text-xs text-slate-500">{{ $r->name }}</div>
                                </td>
                                <td class="td text-xs text-slate-700">{{ $r->suiteType->name }}</td>
                                <td class="td text-xs text-slate-500">{{ $r->floor_or_zone ?? '—' }}</td>
                                <td class="td text-xs">
                                    @if ($occ)
                                        <a href="{{ route('bookings.show', $occ) }}" class="font-medium text-brand-600 hover:underline">{{ $occ->guest->full_name }}</a>
                                        <div class="text-slate-500">Out {{ $occ->check_out->format('M j') }}</div>
                                    @else
                                        <span class="text-emerald-700 font-medium">Vacant</span>
                                    @endif
                                </td>
                                <td class="td"><x-status-badge :status="$r->housekeeping_status" /></td>
                                <td class="td text-right">
                                    <form method="POST" action="{{ route('rooms.housekeeping', $r) }}" class="inline-flex items-center gap-1">
                                        @csrf
                                        <select name="housekeeping_status" onchange="this.form.submit()" class="input py-1 text-xs w-auto">
                                            @foreach (['clean', 'dirty', 'inspecting', 'maintenance'] as $st)
                                                <option value="{{ $st }}" @selected($r->housekeeping_status === $st)>{{ ucfirst($st) }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            @if (auth()->user()->hasAnyRole(['admin', 'manager']))
                <div class="card p-5">
                    <h2 class="mb-4 text-sm font-semibold text-slate-900">+ Add Physical Room / Cabana</h2>
                    <form method="POST" action="{{ route('rooms.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="label">Suite Category</label>
                            <select name="suite_type_id" required class="input">
                                @foreach ($suiteTypes as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->category }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Unit Code / Number</label>
                            <input type="text" name="room_number" required placeholder="e.g. CAB-05 or RM-104" class="input">
                        </div>
                        <div>
                            <label class="label">Display Name</label>
                            <input type="text" name="name" required placeholder="e.g. Cabana 05 · Sunset" class="input">
                        </div>
                        <div>
                            <label class="label">Floor / Zone</label>
                            <input type="text" name="floor_or_zone" placeholder="e.g. Beachfront / 2nd Floor" class="input">
                        </div>
                        <button type="submit" class="btn-primary w-full">Add Unit</button>
                    </form>
                </div>

                <div class="card p-5 space-y-4">
                    <h2 class="text-sm font-semibold text-slate-900">Maintenance / Out-of-Service Blocks</h2>
                    <form method="POST" action="{{ route('rooms.blocks.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="label">Room / Cabana</label>
                            <select name="room_id" required class="input">
                                @foreach ($rooms as $r)
                                    <option value="{{ $r->id }}">{{ $r->room_number }} · {{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label">From</label>
                                <input type="date" name="start_date" value="{{ now()->toDateString() }}" required class="input">
                            </div>
                            <div>
                                <label class="label">To (exclusive)</label>
                                <input type="date" name="end_date" value="{{ now()->addDays(2)->toDateString() }}" required class="input">
                            </div>
                        </div>
                        <div>
                            <label class="label">Reason</label>
                            <input type="text" name="reason" required placeholder="e.g. Plumbing / Painting" class="input">
                        </div>
                        <button type="submit" class="btn-danger btn-sm w-full">Block Unit Dates</button>
                    </form>

                    @if ($roomBlocks->isNotEmpty())
                        <div class="border-t border-slate-200 pt-3 space-y-2">
                            @foreach ($roomBlocks as $bl)
                                <div class="flex items-center justify-between gap-2 rounded-lg border border-rose-200 bg-rose-50/60 px-3 py-2 text-xs">
                                    <div>
                                        <div class="font-semibold text-slate-900">{{ $bl->room->room_number }} · {{ $bl->reason }}</div>
                                        <div class="text-slate-600">{{ $bl->start_date->format('M j') }} – {{ $bl->end_date->format('M j') }}</div>
                                    </div>
                                    <form method="POST" action="{{ route('rooms.blocks.destroy', $bl) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-700 hover:underline">Remove</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
