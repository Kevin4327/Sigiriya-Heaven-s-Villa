<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking Received · {{ $property->name }}</title>
    <link rel="icon" href="/logo.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-[#f1f5f9] p-4 font-sans text-slate-800 antialiased">
    <div class="card w-full max-w-lg p-6 space-y-4">
        <div class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Booking Request Received</div>
        <h1 class="text-xl font-bold text-slate-900">Thank you, {{ $booking->guest->full_name }}!</h1>
        <p class="text-sm text-slate-600">Your reservation request at <strong>{{ $property->name }}</strong> has been sent to our front desk team for confirmation.</p>

        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-slate-500">Reference</span><span class="font-mono font-bold text-slate-900">{{ $booking->reference }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Suite / Cabana</span><span class="font-medium text-slate-900">{{ $booking->suiteType->name }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Check-in</span><span>{{ $booking->check_in->format('D, M j, Y') }} ({{ $property->check_in_time }})</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Check-out</span><span>{{ $booking->check_out->format('D, M j, Y') }} ({{ $property->check_out_time }})</span></div>
            <div class="flex justify-between border-t border-slate-200 pt-2 font-semibold"><span>Estimated Total</span><span>{{ $property->formatMoney($booking->total_amount) }}</span></div>
        </div>

        <div class="flex flex-wrap gap-2 pt-2">
            <a href="{{ route('public.book', $property->slug) }}" class="btn-secondary btn-sm">&larr; Back to Booking Site</a>
            <a href="{{ route('bookings.show', $booking) }}" class="btn-primary btn-sm">Open in Manager Portal &rarr;</a>
        </div>
    </div>
</body>
</html>
