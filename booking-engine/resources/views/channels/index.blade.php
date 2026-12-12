<x-layouts.app title="Booking.com & Airbnb iCal Sync · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Booking.com &amp; Airbnb iCal Two-Way Sync</h1>
            <p class="text-sm text-slate-500">Sync availability calendars between Nexa Booking, Airbnb, Booking.com &amp; Agoda via `.ics` feeds</p>
        </div>
        @if ($feeds->isNotEmpty())
            <form method="POST" action="{{ route('channels.sync-all') }}">
                @csrf
                <button type="submit" class="btn-primary btn-sm">Sync All Feeds Now</button>
            </form>
        @endif
    </div>

    <div class="mb-6 rounded-xl border border-brand-200 bg-brand-50/60 p-4 text-xs text-slate-700 space-y-1">
        <div class="font-semibold text-brand-700">How Two-Way iCal Sync Works</div>
        <div>1. <strong>Outbound (Nexa &rarr; Airbnb / Booking.com):</strong> Copy each unit's <code>.ics</code> Export URL below and paste it into Airbnb (<em>Pricing &amp; Availability &rarr; Calendar Sync &rarr; Import Calendar</em>) or Booking.com (<em>Rates &amp; Availability &rarr; Sync Calendars</em>).</div>
        <div>2. <strong>Inbound (Airbnb / Booking.com &rarr; Nexa):</strong> Paste the OTA's export <code>.ics</code> URL in the form on the right. Nexa polls every 15 minutes (via <code>php artisan ical:sync</code>) and blocks booked dates on your Tape Chart.</div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            {{-- Inbound Feeds --}}
            <div class="card overflow-x-auto">
                <div class="card-title">Connected Inbound OTA Feeds ({{ $feeds->count() }})</div>
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50">
                            <th class="th">Unit</th>
                            <th class="th">Channel</th>
                            <th class="th">Last Sync</th>
                            <th class="th">Events</th>
                            <th class="th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($feeds as $f)
                            <tr>
                                <td class="td text-xs">
                                    <div class="font-semibold text-slate-900">{{ $f->room->room_number }}</div>
                                    <div class="text-slate-500">{{ $f->label ?: $f->room->name }}</div>
                                </td>
                                <td class="td">
                                    <span class="badge bg-slate-100 text-slate-800 capitalize">{{ str_replace('_', '.', $f->channel) }}</span>
                                </td>
                                <td class="td text-xs">
                                    @if ($f->last_synced_at)
                                        <span class="badge {{ $f->last_status === 'success' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                            {{ $f->last_status }}
                                        </span>
                                        <div class="mt-0.5 text-slate-500">{{ $f->last_synced_at->diffForHumans() }}</div>
                                        @if ($f->last_message)
                                            <div class="text-[11px] text-slate-500 truncate max-w-[180px]" title="{{ $f->last_message }}">{{ $f->last_message }}</div>
                                        @endif
                                    @else
                                        <span class="text-slate-400">Never</span>
                                    @endif
                                </td>
                                <td class="td text-sm font-semibold">{{ $f->events_imported }}</td>
                                <td class="td text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <form method="POST" action="{{ route('channels.sync', $f) }}">
                                            @csrf
                                            <button type="submit" class="btn-secondary btn-sm">Sync Now</button>
                                        </form>
                                        <form method="POST" action="{{ route('channels.destroy', $f) }}" onsubmit="return confirm('Remove this iCal feed and clear its imported blocks?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-600 hover:underline">Remove</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6 text-center text-sm text-slate-500">No inbound OTA iCal feeds connected yet. Add one on the right.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Outbound Export URLs --}}
            <div class="card overflow-x-auto">
                <div class="card-title">Outbound `.ics` Export Links (Paste into Booking.com &amp; Airbnb)</div>
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50">
                            <th class="th">Unit / Cabana</th>
                            <th class="th">Outbound iCal Feed URL</th>
                            <th class="th text-right">Copy</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($rooms as $r)
                            @php $exportUrl = route('ical.room', $r->ical_token); @endphp
                            <tr x-data="{ copied: false }">
                                <td class="td text-xs">
                                    <div class="font-semibold text-slate-900">{{ $r->room_number }}</div>
                                    <div class="text-slate-500">{{ $r->suiteType->name }}</div>
                                </td>
                                <td class="td font-mono text-[11px] text-slate-600 break-all">{{ $exportUrl }}</td>
                                <td class="td text-right">
                                    <button type="button"
                                            @click="navigator.clipboard.writeText(@js($exportUrl)); copied = true; setTimeout(() => copied = false, 1800)"
                                            class="btn-secondary btn-sm">
                                        <span x-text="copied ? 'Copied!' : 'Copy URL'"></span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Connect New Inbound Feed --}}
        <div>
            <div class="card p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-900">+ Connect OTA iCal Feed</h2>
                <form method="POST" action="{{ route('channels.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="label">Room / Cabana</label>
                        <select name="room_id" required class="input">
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->room_number }} · {{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">OTA Channel</label>
                        <select name="channel" required class="input">
                            <option value="booking_com">Booking.com</option>
                            <option value="airbnb">Airbnb</option>
                            <option value="agoda">Agoda</option>
                            <option value="other">Other iCal</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Label (optional)</label>
                        <input type="text" name="label" placeholder="e.g. Airbnb Cabana 01" class="input">
                    </div>
                    <div>
                        <label class="label">OTA Export `.ics` URL *</label>
                        <input type="url" name="import_url" required placeholder="https://www.airbnb.com/calendar/ical/..." class="input">
                    </div>
                    <button type="submit" class="btn-primary w-full">Connect &amp; Sync Feed</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
