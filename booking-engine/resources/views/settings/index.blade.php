<x-layouts.app title="Property Settings · Nexa Booking">
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-slate-900">Property Settings</h1>
        <p class="text-sm text-slate-500">Configure hotel/cabana property details, check-in/out times, currency &amp; tax</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('settings.update') }}" class="card p-5 space-y-4 lg:col-span-2">
            @csrf
            @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Property Name</label>
                    <input type="text" name="name" value="{{ old('name', $property->name) }}" required class="input">
                </div>
                <div>
                    <label class="label">Property Type</label>
                    <select name="type" class="input">
                        @foreach (['cabana_resort' => 'Cabana Resort', 'hotel' => 'Hotel', 'guesthouse' => 'Guest House', 'villa' => 'Villa'] as $k => $v)
                            <option value="{{ $k }}" @selected($property->type === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Reservations Email</label>
                    <input type="email" name="email" value="{{ old('email', $property->email) }}" class="input">
                </div>
                <div>
                    <label class="label">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $property->phone) }}" class="input">
                </div>
                <div>
                    <label class="label">WhatsApp</label>
                    <input type="text" name="whatsapp" value="{{ old('whatsapp', $property->whatsapp) }}" class="input">
                </div>
                <div>
                    <label class="label">Currency</label>
                    <input type="text" name="currency" value="{{ old('currency', $property->currency) }}" required class="input">
                </div>
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label class="label">USD &rarr; LKR Exchange Rate</label>
                        <button type="submit" form="sync-lkr-form" class="text-[11px] font-medium text-brand-600 hover:underline">Sync Live Rate</button>
                    </div>
                    <input type="number" step="0.01" name="usd_to_lkr_rate" value="{{ old('usd_to_lkr_rate', $property->usd_to_lkr_rate ?? 300) }}" required class="input">
                    <div class="mt-1 text-[11px] text-slate-400">
                        Auto-syncs daily at 6:00 AM SLT
                        @if (cache('fx_lkr_last_synced'))
                            · Last synced: {{ cache('fx_lkr_last_synced') }}
                        @endif
                    </div>
                </div>
                <div>
                    <label class="label">Check-in Time</label>
                    <input type="text" name="check_in_time" value="{{ old('check_in_time', $property->check_in_time) }}" required class="input">
                </div>
                <div>
                    <label class="label">Check-out Time</label>
                    <input type="text" name="check_out_time" value="{{ old('check_out_time', $property->check_out_time) }}" required class="input">
                </div>
                <div>
                    <label class="label">Tax / Service Charge (%)</label>
                    <input type="number" step="0.01" name="tax_percent" value="{{ old('tax_percent', $property->tax_percent) }}" required class="input">
                </div>
                <div>
                    <label class="label">Address</label>
                    <input type="text" name="address" value="{{ old('address', $property->address) }}" class="input">
                </div>
                <div>
                    <label class="label">Timezone</label>
                    <input type="text" name="timezone" value="{{ old('timezone', $property->timezone) }}" required class="input">
                </div>
                <div>
                    <label class="label">Pending Hold Policy (Hours)</label>
                    <input type="number" name="pending_hold_hours" min="1" max="168" value="{{ old('pending_hold_hours', $property->pending_hold_hours) }}" required class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Default Cancellation Policy</label>
                    <textarea name="cancellation_policy" rows="2" class="input" placeholder="e.g. Free cancellation up to 48 hours before check-in.">{{ old('cancellation_policy', $property->cancellation_policy) }}</textarea>
                </div>
            </div>
            <button type="submit" class="btn-primary">Save Settings</button>
        </form>
        <form id="sync-lkr-form" method="POST" action="{{ route('settings.sync-lkr') }}" class="hidden">@csrf</form>

        <div class="space-y-6">
            <div class="card p-5 space-y-4">
                <h2 class="text-sm font-semibold text-slate-900">API Key Management</h2>
                <p class="text-xs text-slate-500">Used by your client's frontend website to submit bookings securely.</p>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 font-mono text-xs break-all">{{ $property->api_key }}</div>
                <form method="POST" action="{{ route('settings.regenerate-key') }}" onsubmit="return confirm('Regenerate API key? Existing frontend integrations will need the new key.')">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm w-full">Regenerate API Key</button>
                </form>
            </div>

            <div class="card p-5 space-y-4">
                <h2 class="text-sm font-semibold text-slate-900">Staff Accounts &amp; Roles</h2>
                <div class="space-y-2">
                    @foreach ($staff as $st)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $st->name }}</div>
                                <div class="text-slate-500">{{ $st->email }} · <span class="font-medium text-brand-700">{{ $st->roleLabel() }}</span></div>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($st->hasTwoFactorEnabled())
                                    <form method="POST" action="{{ route('settings.users.reset-2fa', $st) }}" onsubmit="return confirm('Reset 2FA for {{ $st->email }}?')">
                                        @csrf
                                        <button type="submit" class="text-amber-700 hover:underline">Reset 2FA</button>
                                    </form>
                                @endif
                                @if ($st->id !== auth()->id())
                                    <form method="POST" action="{{ route('settings.users.destroy', $st) }}" onsubmit="return confirm('Remove this staff user?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Remove</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('settings.users.store') }}" class="space-y-2.5 border-t border-slate-200 pt-3">
                    @csrf
                    <div class="text-xs font-semibold text-slate-700">+ Add Staff Member</div>
                    <input type="text" name="name" required placeholder="Full name" class="input">
                    <input type="email" name="email" required placeholder="Email" class="input">
                    <input type="password" name="password" required placeholder="Password (min 6)" class="input">
                    <select name="role" class="input">
                        <option value="receptionist">Front Desk</option>
                        <option value="manager">Manager</option>
                        <option value="housekeeping">Housekeeping</option>
                        <option value="admin">Admin (Full Access)</option>
                    </select>
                    <button type="submit" class="btn-primary btn-sm w-full">Create Staff Account</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
