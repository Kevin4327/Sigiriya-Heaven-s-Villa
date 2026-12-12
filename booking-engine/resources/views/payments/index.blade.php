<x-layouts.app title="Payments & Ledger · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Payments &amp; Ledger</h1>
            <p class="text-sm text-slate-500">Track property-collected payments, deposits, OTA payouts, refunds &amp; balances</p>
        </div>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card p-4">
            <div class="text-xs font-medium text-slate-500">Collected by Property</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $property->formatMoney($totalCollected) }}</div>
            <div class="text-xs text-slate-500">Cash, Card &amp; Bank Transfers</div>
        </div>
        <div class="card p-4">
            <div class="text-xs font-medium text-slate-500">OTA Virtual Card / Expected</div>
            <div class="mt-1 text-2xl font-bold text-brand-600">{{ $property->formatMoney($totalOtaCollected) }}</div>
            <div class="text-xs text-slate-500">Channel-collected settlements</div>
        </div>
        <div class="card p-4">
            <div class="text-xs font-medium text-slate-500">Refunds Issued</div>
            <div class="mt-1 text-2xl font-bold text-rose-600">{{ $property->formatMoney($totalRefunds) }}</div>
            <div class="text-xs text-slate-500">Reversal ledger entries</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 card overflow-x-auto">
            <div class="card-title">Transaction History</div>
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50">
                        <th class="th">Date</th>
                        <th class="th">Booking / Guest</th>
                        <th class="th">Type</th>
                        <th class="th">Method</th>
                        <th class="th">Amount</th>
                        <th class="th">Received By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($payments as $p)
                        <tr class="hover:bg-slate-50">
                            <td class="td text-xs text-slate-600">{{ $p->payment_date->format('M j, Y') }}</td>
                            <td class="td text-xs">
                                <a href="{{ route('bookings.show', $p->booking) }}" class="font-mono font-semibold text-brand-600 hover:underline">{{ $p->booking->reference }}</a>
                                <div class="text-slate-600">{{ $p->booking->guest->full_name }}</div>
                            </td>
                            <td class="td">
                                <span class="badge {{ $p->type === 'refund' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-800' }} capitalize">{{ str_replace('_', ' ', $p->type) }}</span>
                            </td>
                            <td class="td text-xs capitalize text-slate-700">
                                {{ str_replace('_', ' ', $p->method) }}
                                @if ($p->is_ota_collected)
                                    <span class="ml-1 badge bg-brand-50 text-brand-700">OTA</span>
                                @endif
                            </td>
                            <td class="td font-semibold {{ $p->type === 'refund' ? 'text-rose-600' : 'text-slate-900' }}">
                                {{ $p->type === 'refund' ? '-' : '' }}{{ $p->currency }} {{ number_format((float) $p->amount, 0) }}
                            </td>
                            <td class="td text-xs text-slate-500">{{ $p->receivedBy?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-sm text-slate-500">No payment transactions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $payments->links() }}</div>
        </div>

        <div class="card p-5 space-y-4">
            <h2 class="text-sm font-semibold text-slate-900">+ Record Payment / Refund</h2>
            <form method="POST" action="{{ route('payments.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="label">Reservation</label>
                    <select name="booking_id" required class="input">
                        <option value="">-- Select Booking with Balance --</option>
                        @foreach ($outstandingBookings as $ob)
                            <option value="{{ $ob->id }}">{{ $ob->reference }} · {{ $ob->guest->full_name }} (Due: {{ $property->formatMoney($ob->balanceDue()) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Entry Type</label>
                        <select name="type" class="input">
                            <option value="partial">Partial Payment</option>
                            <option value="deposit">Deposit</option>
                            <option value="full">Full Payment</option>
                            <option value="additional_charge">Additional Charge</option>
                            <option value="refund">Refund</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Method</label>
                        <select name="method" class="input">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="online">Online Payment</option>
                            <option value="ota_virtual_card">OTA Virtual Card</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label">Amount ({{ $property->currency }})</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required class="input">
                </div>
                <div>
                    <label class="label">Transaction Ref (optional)</label>
                    <input type="text" name="transaction_ref" placeholder="Receipt / Bank ref" class="input">
                </div>
                <div>
                    <label class="label">Notes</label>
                    <input type="text" name="notes" class="input">
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="is_ota_collected" value="1"> Collected by OTA (e.g. Booking.com virtual card)
                </label>
                <button type="submit" class="btn-primary w-full">Save Ledger Entry</button>
            </form>
        </div>
    </div>
</x-layouts.app>
