<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $booking->reference }} · Reservation Summary</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white p-8 font-sans text-slate-900">
<div class="mx-auto max-w-2xl space-y-6 border border-slate-200 p-6 rounded-xl">
    <div class="flex items-start justify-between border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-xl font-bold">{{ $booking->property->name }}</h1>
            <p class="text-xs text-slate-500">{{ $booking->property->address }} · {{ $booking->property->phone }}</p>
        </div>
        <div class="text-right">
            <div class="font-mono text-sm font-bold">{{ $booking->reference }}</div>
            <div class="text-xs uppercase text-slate-500">{{ str_replace('_', ' ', $booking->status) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 text-sm">
        <div><span class="text-xs text-slate-500 block">Guest</span><strong>{{ $booking->guest->full_name }}</strong><br>{{ $booking->guest->phone }}</div>
        <div><span class="text-xs text-slate-500 block">Accommodation</span><strong>{{ $booking->suiteType->name }}</strong><br>Unit: {{ $booking->room?->room_number ?? 'Unallocated' }}</div>
        <div><span class="text-xs text-slate-500 block">Check-in</span><strong>{{ $booking->check_in->format('D, M j, Y') }}</strong> ({{ $booking->property->check_in_time }})</div>
        <div><span class="text-xs text-slate-500 block">Check-out</span><strong>{{ $booking->check_out->format('D, M j, Y') }}</strong> ({{ $booking->property->check_out_time }})</div>
    </div>

    <div class="border-t border-slate-200 pt-4 space-y-1.5 text-sm">
        <div class="flex justify-between"><span>{{ $booking->nights }} nights &times; {{ $booking->property->formatMoney($booking->nightly_rate) }}</span><span>{{ $booking->property->formatMoney($booking->nights * $booking->nightly_rate) }}</span></div>
        <div class="flex justify-between"><span>Tax ({{ $booking->property->tax_percent }}%)</span><span>{{ $booking->property->formatMoney($booking->tax_amount) }}</span></div>
        <div class="flex justify-between font-bold border-t border-slate-200 pt-2"><span>Total</span><span>{{ $booking->property->formatMoney($booking->total_amount) }}</span></div>
        <div class="flex justify-between text-emerald-700"><span>Paid</span><span>{{ $booking->property->formatMoney($booking->paid_amount) }}</span></div>
        <div class="flex justify-between font-bold"><span>Balance Due</span><span>{{ $booking->property->formatMoney($booking->balanceDue()) }}</span></div>
    </div>

    <div class="print:hidden pt-4 flex gap-2">
        <button onclick="window.print()" class="btn-primary btn-sm">Print Summary</button>
        <a href="{{ route('bookings.show', $booking) }}" class="btn-secondary btn-sm">Back</a>
    </div>
</div>
</body>
</html>
