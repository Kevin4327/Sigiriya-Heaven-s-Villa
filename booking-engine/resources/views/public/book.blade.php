<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Your Stay · {{ $property->name }}</title>
    <link rel="icon" href="/logo.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#f8fafc] font-sans text-slate-800 antialiased" x-data="{ selectedSuite: null, selectedSuiteName: '' }">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <div>
                <div class="text-lg font-bold tracking-tight text-slate-900">{{ $property->name }}</div>
                <div class="text-xs text-slate-500">{{ $property->address }} · Check-in {{ $property->check_in_time }} / Check-out {{ $property->check_out_time }}</div>
            </div>
            <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm">Manager Portal &rarr;</a>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8 space-y-8">
        {{-- Search Bar --}}
        <form method="GET" action="{{ route('public.book', $property->slug) }}" class="card p-4 grid gap-3 sm:grid-cols-4 items-end">
            <div>
                <label class="label">Check-in</label>
                <input type="date" name="check_in" value="{{ $checkIn }}" min="{{ now()->toDateString() }}" class="input">
            </div>
            <div>
                <label class="label">Check-out</label>
                <input type="date" name="check_out" value="{{ $checkOut }}" class="input">
            </div>
            <div>
                <label class="label">Adults</label>
                <input type="number" name="adults" value="{{ $adults }}" min="1" max="10" class="input">
            </div>
            <button type="submit" class="btn-primary w-full">Check Availability</button>
        </form>

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Available Suites --}}
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($suites as $s)
                @php
                    $subtotal = $s->base_rate * $nights;
                    $tax = round($subtotal * ($property->tax_percent / 100), 2);
                    $total = $subtotal + $tax;
                @endphp
                <div class="card overflow-hidden flex flex-col justify-between">
                    <div>
                        @if ($s->imageUrl())
                            <img src="{{ $s->imageUrl() }}" alt="{{ $s->name }}" class="h-48 w-full object-cover border-b border-slate-200">
                        @endif
                        <div class="p-5 space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="badge bg-brand-50 text-brand-700">{{ $s->category }}</span>
                                <h2 class="mt-1.5 text-lg font-semibold text-slate-900">{{ $s->name }}</h2>
                            </div>
                            <div class="text-right">
                                @if ($s->original_rate && $s->original_rate > $s->base_rate)
                                    <div class="text-xs text-slate-400 line-through">{{ $property->formatMoney($s->original_rate) }}</div>
                                @endif
                                <div class="text-lg font-bold text-slate-900">{{ $property->formatMoney($s->base_rate) }}</div>
                                <div class="text-xs text-slate-500">
                                    LKR {{ number_format($s->effectiveLkrRate($property)) }} / night
                                    @if ($s->discountPercent())
                                        <span class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">-{{ $s->discountPercent() }}%</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">{{ $s->description }}</p>
                        <div class="mt-3 flex flex-wrap gap-1.5 text-xs text-slate-600">
                            <span class="rounded bg-slate-100 px-2 py-0.5">{{ $s->bed_config }}</span>
                            <span class="rounded bg-slate-100 px-2 py-0.5">Up to {{ $s->max_adults }} Adults</span>
                            @if ($s->size_sqm)
                                <span class="rounded bg-slate-100 px-2 py-0.5">{{ $s->size_sqm }} m&sup2;</span>
                            @endif
                        </div>
                    </div>
                    </div>

                    <div class="border-t border-slate-200 px-5 py-3 flex items-center justify-between">
                        <div class="text-xs">
                            <div class="font-semibold text-slate-900">{{ $nights }} nights total: {{ $property->formatMoney($total) }}</div>
                            @if ($s->available_count > 0)
                                <div class="text-emerald-700 font-medium">{{ $s->available_count }} unit(s) available</div>
                            @else
                                <div class="text-red-600 font-medium">Sold out for these dates</div>
                            @endif
                        </div>

                        @if ($s->available_count > 0)
                            <button type="button"
                                    @click="selectedSuite = {{ $s->id }}; selectedSuiteName = @js($s->name); $nextTick(() => document.getElementById('booking-form').scrollIntoView({behavior: 'smooth'}))"
                                    class="btn-primary btn-sm">
                                Select &amp; Book
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Guest Checkout Form --}}
        <div id="booking-form" x-show="selectedSuite !== null" class="card p-6 space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Complete Reservation: <span class="text-brand-600" x-text="selectedSuiteName"></span></h2>
            <p class="text-xs text-slate-500">{{ $checkIn }} to {{ $checkOut }} ({{ $nights }} nights) · {{ $adults }} Adults</p>

            <form method="POST" action="{{ route('public.book.store', $property->slug) }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="suite_type_id" :value="selectedSuite">
                <input type="hidden" name="check_in" value="{{ $checkIn }}">
                <input type="hidden" name="check_out" value="{{ $checkOut }}">
                <input type="hidden" name="adults" value="{{ $adults }}">

                <div class="sm:col-span-2 rounded-lg border border-brand-200 bg-brand-50/50 p-3">
                    <label class="flex items-start gap-2.5 cursor-pointer text-sm">
                        <input type="hidden" name="include_breakfast" value="0">
                        <input type="checkbox" name="include_breakfast" value="1" checked class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>
                            <strong class="text-slate-900">Include Daily Breakfast (+$3 USD / night)</strong>
                            <span class="block text-xs text-slate-600">Default rate includes breakfast ($45/night). Uncheck for room only ($42/night).</span>
                        </span>
                    </label>
                </div>

                <div>
                    <label class="label">Full Name *</label>
                    <input type="text" name="full_name" required class="input" placeholder="Your full name">
                </div>
                <div>
                    <label class="label">Email *</label>
                    <input type="email" name="email" required class="input" placeholder="you@example.com">
                </div>
                <div>
                    <label class="label">Phone *</label>
                    <input type="text" name="phone" required class="input" placeholder="+94 77 ...">
                </div>
                <div>
                    <label class="label">WhatsApp (if different)</label>
                    <input type="text" name="whatsapp" class="input" placeholder="+94 77 ...">
                </div>
                <div>
                    <label class="label">City</label>
                    <input type="text" name="city" class="input" placeholder="Colombo">
                </div>
                <div>
                    <label class="label">Country</label>
                    <input type="text" name="country" class="input" placeholder="Sri Lanka">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Address</label>
                    <input type="text" name="address" class="input" placeholder="Street address">
                </div>
                <div>
                    <label class="label">ID / Passport Type</label>
                    <select name="id_type" class="input">
                        <option value="">-- Optional --</option>
                        <option value="passport">Passport</option>
                        <option value="national_id">National ID</option>
                        <option value="driving_license">Driving License</option>
                    </select>
                </div>
                <div>
                    <label class="label">ID / Passport Number</label>
                    <input type="text" name="id_number" class="input" placeholder="For faster check-in">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Preferences / Dietary Notes</label>
                    <input type="text" name="preferences" class="input" placeholder="Vegan breakfast, quiet room, baby cot...">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Special Requests</label>
                    <textarea name="special_requests" rows="2" class="input" placeholder="Arrival time, airport pickup, dietary preferences..."></textarea>
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="btn-primary">Submit Booking Request</button>
                </div>
            </form>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-400">
        Sigiri Heaven Villa · Direct Reservations · sigiriheavenvilla.com
    </footer>
</body>
</html>
