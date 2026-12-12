<x-layouts.app title="Bookings & Confirmations · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Bookings &amp; Confirmations</h1>
            <p class="text-sm text-slate-500">Manage website requests, confirmations, room allocations &amp; check-ins</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="btn-primary btn-sm">+ New Booking</a>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @php $cur = request('status'); @endphp
        <a href="{{ route('bookings.index') }}" class="btn-sm rounded-lg border {{ !$cur ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700' }}">All ({{ $counts['all'] }})</a>
        <a href="{{ route('bookings.index', ['status' => 'pending']) }}" class="btn-sm rounded-lg border {{ $cur === 'pending' ? 'border-amber-500 bg-amber-500 text-white' : 'border-slate-200 bg-white text-slate-700' }}">Pending ({{ $counts['pending'] }})</a>
        <a href="{{ route('bookings.index', ['status' => 'confirmed']) }}" class="btn-sm rounded-lg border {{ $cur === 'confirmed' ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-700' }}">Confirmed ({{ $counts['confirmed'] }})</a>
        <a href="{{ route('bookings.index', ['status' => 'checked_in']) }}" class="btn-sm rounded-lg border {{ $cur === 'checked_in' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-200 bg-white text-slate-700' }}">Checked In ({{ $counts['checked_in'] }})</a>
        <a href="{{ route('bookings.index', ['status' => 'checked_out']) }}" class="btn-sm rounded-lg border {{ $cur === 'checked_out' ? 'border-slate-700 bg-slate-700 text-white' : 'border-slate-200 bg-white text-slate-700' }}">Checked Out</a>
        <a href="{{ route('bookings.index', ['status' => 'cancelled']) }}" class="btn-sm rounded-lg border {{ $cur === 'cancelled' ? 'border-red-600 bg-red-600 text-white' : 'border-slate-200 bg-white text-slate-700' }}">Cancelled</a>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50">
                    <th class="th">Ref</th>
                    <th class="th">Guest</th>
                    <th class="th">Suite / Allocated Unit</th>
                    <th class="th">Dates</th>
                    <th class="th">Source</th>
                    <th class="th">Status</th>
                    <th class="th">Total / Payment</th>
                    <th class="th text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($bookings as $b)
                    <tr class="hover:bg-slate-50">
                        <td class="td font-mono text-xs font-semibold">
                            <a href="{{ route('bookings.show', $b) }}" class="text-brand-600 hover:underline">{{ $b->reference }}</a>
                        </td>
                        <td class="td">
                            <div class="font-medium text-slate-900">{{ $b->guest->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $b->guest->phone ?? $b->guest->email }}</div>
                        </td>
                        <td class="td">
                            <div class="font-medium text-slate-800">{{ $b->suiteType->name }}</div>
                            @if ($b->room)
                                <span class="badge bg-slate-100 text-slate-700">{{ $b->room->room_number }}</span>
                            @else
                                <span class="badge bg-amber-100 text-amber-800">Unallocated</span>
                            @endif
                        </td>
                        <td class="td text-xs">
                            <div class="font-medium text-slate-900">{{ $b->check_in->format('M j') }} &rarr; {{ $b->check_out->format('M j, Y') }}</div>
                            <div class="text-slate-500">{{ $b->nights }} nights · {{ $b->adults }}A {{ $b->children }}C</div>
                        </td>
                        <td class="td"><span class="badge bg-slate-100 text-slate-700 capitalize">{{ str_replace('_', ' ', $b->source) }}</span></td>
                        <td class="td"><x-status-badge :status="$b->status" /></td>
                        <td class="td text-xs">
                            <div class="font-semibold text-slate-900">{{ $property->formatMoney($b->total_amount) }}</div>
                            <x-status-badge :status="$b->payment_status" class="mt-0.5" />
                        </td>
                        <td class="td text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if ($wa = $b->guest->whatsappUrl("Hi {$b->guest->full_name}, regarding your booking {$b->reference} at {$property->name}."))
                                    <a href="{{ $wa }}" target="_blank" class="btn-secondary btn-sm text-emerald-700">WhatsApp</a>
                                @endif
                                @if ($b->status === 'pending')
                                    <form method="POST" action="{{ route('bookings.status', $b) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="confirmed">
                                        <button type="submit" class="btn-success btn-sm">Confirm</button>
                                    </form>
                                @endif
                                <a href="{{ route('bookings.show', $b) }}" class="btn-secondary btn-sm">Manage</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-8 text-center text-sm text-slate-500">No bookings match your filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $bookings->links() }}</div>
</x-layouts.app>
