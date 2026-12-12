<x-layouts.app title="{{ $guest->full_name }} · Contact Profile">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">{{ $guest->full_name }} @if($guest->is_vip)<span class="ml-2 badge bg-brand-100 text-brand-700">VIP</span>@endif</h1>
            <p class="text-sm text-slate-500">{{ $guest->phone ?? 'No phone' }} · {{ $guest->email ?? 'No email' }} · {{ collect([$guest->city, $guest->country])->filter()->implode(', ') ?: '—' }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($wa = $guest->whatsappUrl("Hi {$guest->full_name}, greetings from {$property->name}!"))
                <a href="{{ $wa }}" target="_blank" class="btn-secondary btn-sm text-emerald-700">WhatsApp</a>
            @endif
            <form method="POST" action="{{ route('guests.vip', $guest) }}">
                @csrf
                <button type="submit" class="btn-secondary btn-sm">{{ $guest->is_vip ? 'Remove VIP' : 'Mark VIP' }}</button>
            </form>
            <a href="{{ route('guests.index') }}" class="btn-secondary btn-sm">&larr; All Contacts</a>
        </div>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card p-4"><div class="text-xs text-slate-500">Total Reservations</div><div class="mt-1 text-2xl font-semibold tabular-nums">{{ $guest->bookings->count() }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Lifetime Spend</div><div class="mt-1 text-2xl font-semibold tabular-nums text-emerald-600">{{ $property->formatMoney($totalSpent) }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Cancellations</div><div class="mt-1 text-2xl font-semibold tabular-nums text-rose-600">{{ $cancellations }}</div></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 card overflow-x-auto">
            <div class="card-title">Stay History</div>
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50">
                        <th class="th">Ref</th>
                        <th class="th">Suite / Unit</th>
                        <th class="th">Dates</th>
                        <th class="th">Status</th>
                        <th class="th">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($guest->bookings as $b)
                        <tr>
                            <td class="td font-mono text-xs"><a href="{{ route('bookings.show', $b) }}" class="text-brand-600 hover:underline">{{ $b->reference }}</a></td>
                            <td class="td text-xs">{{ $b->suiteType->name }} ({{ $b->room?->room_number ?? 'Unallocated' }})</td>
                            <td class="td text-xs">{{ $b->check_in->format('M j') }} – {{ $b->check_out->format('M j, Y') }}</td>
                            <td class="td"><x-status-badge :status="$b->status" /></td>
                            <td class="td font-semibold tabular-nums">{{ $property->formatMoney($b->total_amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-xs text-slate-500">No reservations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card p-5">
            <h2 class="mb-4 text-sm font-semibold text-slate-900">Contact Details</h2>
            <form method="POST" action="{{ route('guests.update', $guest) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div><label class="label">Full Name *</label><input type="text" name="full_name" value="{{ old('full_name', $guest->full_name) }}" required class="input"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">Phone</label><input type="text" name="phone" value="{{ old('phone', $guest->phone) }}" class="input"></div>
                    <div><label class="label">WhatsApp</label><input type="text" name="whatsapp" value="{{ old('whatsapp', $guest->whatsapp) }}" class="input"></div>
                </div>
                <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $guest->email) }}" class="input"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">City</label><input type="text" name="city" value="{{ old('city', $guest->city) }}" class="input"></div>
                    <div><label class="label">Country</label><input type="text" name="country" value="{{ old('country', $guest->country) }}" class="input"></div>
                </div>
                <div><label class="label">Address</label><input type="text" name="address" value="{{ old('address', $guest->address) }}" class="input"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="label">ID Type</label>
                        <select name="id_type" class="input">
                            <option value="">-- Select --</option>
                            @foreach (['passport' => 'Passport', 'national_id' => 'National ID', 'driving_license' => 'Driving License', 'other' => 'Other'] as $k => $v)
                                <option value="{{ $k }}" @selected($guest->id_type === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="label">ID Number</label><input type="text" name="id_number" value="{{ old('id_number', $guest->id_number) }}" class="input"></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">Date of Birth</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth', $guest->date_of_birth?->toDateString()) }}" class="input"></div>
                    <div><label class="label">Company</label><input type="text" name="company_name" value="{{ old('company_name', $guest->company_name) }}" class="input"></div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">Emergency Name</label><input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $guest->emergency_contact_name) }}" class="input"></div>
                    <div><label class="label">Emergency Phone</label><input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $guest->emergency_contact_phone) }}" class="input"></div>
                </div>
                <div><label class="label">Preferences</label><input type="text" name="preferences" value="{{ old('preferences', $guest->preferences) }}" class="input"></div>
                <div><label class="label">Notes</label><textarea name="notes" rows="2" class="input">{{ old('notes', $guest->notes) }}</textarea></div>
                <button type="submit" class="btn-primary w-full">Save Contact</button>
            </form>
        </div>
    </div>
</x-layouts.app>
