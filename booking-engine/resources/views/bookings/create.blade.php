<x-layouts.app title="New Booking · Nexa Booking">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Create New Booking</h1>
            <p class="text-sm text-slate-500">Walk-in, phone, WhatsApp, or OTA reservation with instant unit allocation</p>
        </div>
        <a href="{{ route('bookings.index') }}" class="btn-secondary btn-sm">&larr; Back</a>
    </div>

    <form method="POST" action="{{ route('bookings.store') }}" class="grid gap-6 lg:grid-cols-3" x-data="{ existingGuest: '' }">
        @csrf
        <div class="lg:col-span-2 space-y-6">
            <div class="card p-5 space-y-4">
                <h2 class="text-sm font-semibold text-slate-900">Stay &amp; Unit Selection</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Check-in Date</label>
                        <input type="date" name="check_in" value="{{ old('check_in', $prefill['check_in']) }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Check-out Date</label>
                        <input type="date" name="check_out" value="{{ old('check_out', $prefill['check_out']) }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Suite / Cabana Category</label>
                        <select name="suite_type_id" required class="input">
                            @foreach ($suiteTypes as $s)
                                <option value="{{ $s->id }}" @selected(old('suite_type_id', $prefill['suite_type_id']) == $s->id)>
                                    {{ $s->name }} ({{ $property->formatMoney($s->base_rate) }}/night)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Allocate Physical Unit (Optional)</label>
                        <select name="room_id" class="input">
                            <option value="">-- Leave Unallocated --</option>
                            @foreach ($suiteTypes as $s)
                                <optgroup label="{{ $s->name }}">
                                    @foreach ($s->rooms as $r)
                                        <option value="{{ $r->id }}" @selected(old('room_id', $prefill['room_id']) == $r->id)>
                                            {{ $r->room_number }} · {{ $r->name }} ({{ $r->housekeeping_status }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Adults</label>
                        <input type="number" name="adults" min="1" max="10" value="{{ old('adults', 2) }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Children</label>
                        <input type="number" name="children" min="0" max="10" value="{{ old('children', 0) }}" class="input">
                    </div>
                </div>
            </div>

            <div class="card p-5 space-y-4">
                <h2 class="text-sm font-semibold text-slate-900">Guest Details</h2>
                <div>
                    <label class="label">Select Existing Guest (or leave blank to create new)</label>
                    <select name="guest_id" x-model="existingGuest" class="input">
                        <option value="">+ Create New Guest Below</option>
                        @foreach ($guests as $g)
                            <option value="{{ $g->id }}">{{ $g->full_name }} ({{ $g->phone ?? $g->email }})</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="!existingGuest" class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Full Name *</label>
                        <input type="text" name="guest_name" value="{{ old('guest_name') }}" placeholder="e.g. Nimal Perera" class="input">
                    </div>
                    <div>
                        <label class="label">Phone / WhatsApp</label>
                        <input type="text" name="guest_phone" value="{{ old('guest_phone') }}" placeholder="+94 77 ..." class="input">
                    </div>
                    <div>
                        <label class="label">Email</label>
                        <input type="email" name="guest_email" value="{{ old('guest_email') }}" placeholder="guest@example.com" class="input">
                    </div>
                    <div>
                        <label class="label">Country</label>
                        <input type="text" name="guest_country" value="{{ old('guest_country', 'Sri Lanka') }}" class="input">
                    </div>
                </div>

                <div>
                    <label class="label">Special Requests / Notes</label>
                    <textarea name="special_requests" rows="2" class="input" placeholder="Early check-in, airport transfer, dietary notes...">{{ old('special_requests') }}</textarea>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-5 space-y-4" x-data="{ source: '{{ old('source', 'direct') }}' }">
                <h2 class="text-sm font-semibold text-slate-900">Booking Status, Channel &amp; Rates</h2>
                <div>
                    <label class="label">Booking Source</label>
                    <select name="source" x-model="source" class="input">
                        @foreach ($sources as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="['booking_com','airbnb','agoda','travel_agent'].includes(source)" x-cloak class="rounded-lg border border-amber-200 bg-amber-50/70 p-3 space-y-2.5">
                    <div class="text-[11px] font-semibold text-amber-900">Manual External Channel Entry (Not Auto-Synced)</div>
                    <div>
                        <label class="label">External Reference / OTA ID</label>
                        <input type="text" name="external_reference" value="{{ old('external_reference') }}" placeholder="e.g. BDC-4829103" class="input">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="label">Commission</label>
                            <input type="number" step="0.01" name="commission_amount" value="{{ old('commission_amount', 0) }}" class="input">
                        </div>
                        <div>
                            <label class="label">Expected Payout</label>
                            <input type="number" step="0.01" name="expected_payout" value="{{ old('expected_payout') }}" placeholder="Auto" class="input">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="label">Initial Status</label>
                    <select name="status" class="input">
                        <option value="confirmed">Confirmed</option>
                        <option value="pending">Pending Confirmation</option>
                        <option value="checked_in">Check In Immediately</option>
                    </select>
                </div>
                <div>
                    <label class="label">Custom Nightly Rate ({{ $property->currency }}, blank = default)</label>
                    <input type="number" step="0.01" name="nightly_rate" value="{{ old('nightly_rate') }}" placeholder="Use suite default" class="input">
                </div>
                <div>
                    <label class="label">Discount ({{ $property->currency }})</label>
                    <input type="number" step="0.01" name="discount_amount" value="{{ old('discount_amount', 0) }}" class="input">
                </div>
                <div>
                    <label class="label">Advance / Deposit Paid ({{ $property->currency }})</label>
                    <input type="number" step="0.01" name="paid_amount" value="{{ old('paid_amount', 0) }}" class="input">
                </div>

                <button type="submit" class="btn-primary w-full">Save Booking</button>
            </div>
        </div>
    </form>
</x-layouts.app>
