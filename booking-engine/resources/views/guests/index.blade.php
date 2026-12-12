<x-layouts.app title="Contacts & Guests · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Contacts &amp; Guests Database</h1>
            <p class="text-sm text-slate-500">All guest &amp; booking contacts, IDs, WhatsApp numbers, preferences &amp; stay history</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('guests.index') }}" class="flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, phone, ID..." class="input py-1.5 text-sm w-56">
                <button type="submit" class="btn-secondary btn-sm">Search</button>
            </form>
            <a href="{{ route('guests.export') }}" class="btn-secondary btn-sm">Export CSV</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="card overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50">
                            <th class="th">Contact</th>
                            <th class="th">Phone / Email</th>
                            <th class="th">Location / ID</th>
                            <th class="th">Stays</th>
                            <th class="th">Spend</th>
                            <th class="th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($guests as $g)
                            <tr class="hover:bg-slate-50">
                                <td class="td font-medium text-slate-900">
                                    <a href="{{ route('guests.show', $g) }}" class="hover:text-brand-600 hover:underline">{{ $g->full_name }}</a>
                                    @if ($g->is_vip)
                                        <span class="ml-1 badge bg-brand-100 text-brand-700">VIP</span>
                                    @endif
                                    @if ($g->company_name)
                                        <div class="text-[11px] font-normal text-slate-500">{{ $g->company_name }}</div>
                                    @endif
                                </td>
                                <td class="td text-xs text-slate-600">
                                    <div>{{ $g->phone ?? '—' }}</div>
                                    <div>{{ $g->email ?? '—' }}</div>
                                </td>
                                <td class="td text-xs text-slate-600">
                                    <div>{{ collect([$g->city, $g->country])->filter()->implode(', ') ?: '—' }}</div>
                                    @if ($g->id_number)
                                        <div class="font-mono text-[11px] text-slate-500">{{ strtoupper($g->id_type ?? 'ID') }}: {{ $g->id_number }}</div>
                                    @endif
                                </td>
                                <td class="td text-sm font-medium tabular-nums">{{ $g->bookings_count }}</td>
                                <td class="td text-sm font-semibold tabular-nums text-slate-900">{{ $property->formatMoney($g->total_spent ?? 0) }}</td>
                                <td class="td text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($wa = $g->whatsappUrl("Hi {$g->full_name}, greetings from {$property->name}!"))
                                            <a href="{{ $wa }}" target="_blank" class="btn-secondary btn-sm text-emerald-700">WhatsApp</a>
                                        @endif
                                        <a href="{{ route('guests.show', $g) }}" class="btn-secondary btn-sm">Profile</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $guests->links() }}</div>
        </div>

        <div>
            <div class="card p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-900">+ Add Contact</h2>
                <form method="POST" action="{{ route('guests.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="label">Full Name *</label>
                        <input type="text" name="full_name" required placeholder="Full name" class="input">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="label">Phone</label>
                            <input type="text" name="phone" placeholder="+94 77 ..." class="input">
                        </div>
                        <div>
                            <label class="label">WhatsApp</label>
                            <input type="text" name="whatsapp" placeholder="Same as phone" class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label">Email</label>
                        <input type="email" name="email" placeholder="guest@example.com" class="input">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="label">City</label>
                            <input type="text" name="city" class="input">
                        </div>
                        <div>
                            <label class="label">Country</label>
                            <input type="text" name="country" class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label">Address</label>
                        <input type="text" name="address" class="input">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="label">ID Type</label>
                            <select name="id_type" class="input">
                                <option value="">-- Select --</option>
                                <option value="passport">Passport</option>
                                <option value="national_id">National ID</option>
                                <option value="driving_license">Driving License</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">ID / Passport #</label>
                            <input type="text" name="id_number" class="input">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="input">
                        </div>
                        <div>
                            <label class="label">Company</label>
                            <input type="text" name="company_name" class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label">Preferences / Dietary Notes</label>
                        <input type="text" name="preferences" placeholder="Vegan, quiet room, extra pillows..." class="input">
                    </div>
                    <div>
                        <label class="label">Internal Notes</label>
                        <textarea name="notes" rows="2" class="input"></textarea>
                    </div>
                    <button type="submit" class="btn-primary w-full">Save Contact</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
