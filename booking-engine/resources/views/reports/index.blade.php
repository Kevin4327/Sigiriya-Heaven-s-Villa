<x-layouts.app title="Reports & Exports · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Operational &amp; Revenue Reports</h1>
            <p class="text-sm text-slate-500">Booked revenue, collected payments, OTA payouts &amp; occupancy in {{ $property->timezone }}</p>
        </div>
        <a href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}" class="btn-secondary btn-sm">Export CSV</a>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="card p-4 mb-6 flex flex-wrap items-end gap-3">
        <div>
            <label class="label">From</label>
            <input type="date" name="from" value="{{ $from }}" class="input">
        </div>
        <div>
            <label class="label">To</label>
            <input type="date" name="to" value="{{ $to }}" class="input">
        </div>
        <button type="submit" class="btn-primary btn-sm">Apply Range</button>
    </form>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="card p-4">
            <div class="text-xs text-slate-500">Occupancy Rate</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $occupancyRate }}%</div>
            <div class="text-xs text-slate-500">{{ $soldRoomNights }} / {{ $availableRoomNights }} room-nights</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-slate-500">Booked Revenue (Excl. Cancelled)</div>
            <div class="mt-1 text-2xl font-bold text-brand-600">{{ $property->formatMoney($bookedRevenue) }}</div>
            <div class="text-xs text-slate-500">Total reservation value</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-slate-500">Collected Payments</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $property->formatMoney($collectedPayments) }}</div>
            <div class="text-xs text-slate-500">Refunds: {{ $property->formatMoney($refundsTotal) }}</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-slate-500">Expected OTA Payouts</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $property->formatMoney($expectedOtaPayout) }}</div>
            <div class="text-xs text-slate-500">Manual external channels</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-slate-500">Outstanding / Cancellations</div>
            <div class="mt-1 text-xl font-bold text-amber-600">{{ $property->formatMoney($outstandingBalance) }}</div>
            <div class="text-xs text-slate-500">{{ $cancelledCount }} cancelled · {{ $noShowCount }} no-show</div>
        </div>
    </div>

    <div class="card overflow-x-auto">
        <div class="card-title">Performance by Booking Source</div>
        <table class="w-full text-left">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50">
                    <th class="th">Source</th>
                    <th class="th">Reservations</th>
                    <th class="th">Room Nights</th>
                    <th class="th">Booked Revenue</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($bySource as $row)
                    <tr>
                        <td class="td font-medium capitalize text-slate-900">{{ str_replace('_', ' ', $row['source']) }}</td>
                        <td class="td">{{ $row['count'] }}</td>
                        <td class="td">{{ $row['nights'] }}</td>
                        <td class="td font-semibold text-slate-900">{{ $property->formatMoney($row['booked_revenue']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-sm text-slate-500">No active reservations in this date range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
