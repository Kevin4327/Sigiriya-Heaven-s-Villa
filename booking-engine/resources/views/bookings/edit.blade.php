<x-layouts.app title="Edit {{ $booking->reference }} · Nexa Booking">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Edit Reservation {{ $booking->reference }}</h1>
            <p class="text-sm text-slate-500">Availability is revalidated and pricing recalculated automatically before saving</p>
        </div>
        <a href="{{ route('bookings.show', $booking) }}" class="btn-secondary btn-sm">&larr; Back to Folio</a>
    </div>

    <form method="POST" action="{{ route('bookings.update', $booking) }}" class="card p-6 max-w-3xl space-y-5">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Check-in Date</label>
                <input type="date" name="check_in" value="{{ old('check_in', $booking->check_in->toDateString()) }}" required class="input">
            </div>
            <div>
                <label class="label">Check-out Date</label>
                <input type="date" name="check_out" value="{{ old('check_out', $booking->check_out->toDateString()) }}" required class="input">
            </div>
            <div>
                <label class="label">Suite / Cabana Category</label>
                <select name="suite_type_id" required class="input">
                    @foreach ($suiteTypes as $s)
                        <option value="{{ $s->id }}" @selected(old('suite_type_id', $booking->suite_type_id) == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Physical Unit</label>
                <select name="room_id" class="input">
                    <option value="">-- Unallocated --</option>
                    @foreach ($suiteTypes as $s)
                        <optgroup label="{{ $s->name }}">
                            @foreach ($s->rooms as $r)
                                <option value="{{ $r->id }}" @selected(old('room_id', $booking->room_id) == $r->id)>
                                    {{ $r->room_number }} · {{ $r->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Adults</label>
                <input type="number" name="adults" min="1" max="12" value="{{ old('adults', $booking->adults) }}" required class="input">
            </div>
            <div>
                <label class="label">Children</label>
                <input type="number" name="children" min="0" max="10" value="{{ old('children', $booking->children) }}" class="input">
            </div>
            <div>
                <label class="label">Nightly Rate ({{ $property->currency }})</label>
                <input type="number" step="0.01" name="nightly_rate" value="{{ old('nightly_rate', $booking->nightly_rate) }}" required class="input">
            </div>
            <div>
                <label class="label">Additional Charges ({{ $property->currency }})</label>
                <input type="number" step="0.01" name="extras_total" value="{{ old('extras_total', $booking->extras_total) }}" class="input">
            </div>
            <div>
                <label class="label">Discount ({{ $property->currency }})</label>
                <input type="number" step="0.01" name="discount_amount" value="{{ old('discount_amount', $booking->discount_amount) }}" class="input">
            </div>
            <div>
                <label class="label">External Reference (OTA ID)</label>
                <input type="text" name="external_reference" value="{{ old('external_reference', $booking->external_reference) }}" class="input">
            </div>
            <div class="sm:col-span-2">
                <label class="label">Special Requests</label>
                <textarea name="special_requests" rows="2" class="input">{{ old('special_requests', $booking->special_requests) }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="label">Internal Notes</label>
                <textarea name="internal_notes" rows="2" class="input">{{ old('internal_notes', $booking->internal_notes) }}</textarea>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary">Validate &amp; Save Changes</button>
            <a href="{{ route('bookings.show', $booking) }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</x-layouts.app>
