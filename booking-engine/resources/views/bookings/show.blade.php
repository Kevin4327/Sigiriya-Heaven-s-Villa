<x-layouts.app title="{{ $booking->reference }} · Nexa Booking">
    <div x-data="{
        emailModal: false,
        templates: @js($emailTemplates),
        selectedTemplateId: '{{ $emailTemplates->first()['id'] ?? '' }}',
        emailSubject: @js($emailTemplates->first()['subject'] ?? ('Reservation ' . $booking->reference . ' · ' . $booking->property->name)),
        emailBody: @js($emailTemplates->first()['body'] ?? ''),
        applyTemplate(id) {
            if (!id) { this.emailSubject = 'Regarding {{ $booking->reference }}'; this.emailBody = 'Dear {{ $booking->guest->full_name }},\n\n'; return; }
            const t = this.templates.find(x => String(x.id) === String(id));
            if (t) { this.emailSubject = t.subject; this.emailBody = t.body; }
        }
    }">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold text-slate-900">{{ $booking->reference }}</h1>
                <x-status-badge :status="$booking->status" />
                <x-status-badge :status="$booking->payment_status" />
            </div>
            <p class="text-sm text-slate-500">
                {{ $booking->guest->full_name }} · {{ $booking->suiteType->name }} · {{ $booking->check_in->format('D, M j') }} &rarr; {{ $booking->check_out->format('D, M j, Y') }} ({{ $booking->nights }} nights)
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($booking->status === 'pending')
                <form method="POST" action="{{ route('bookings.status', $booking) }}">
                    @csrf
                    <input type="hidden" name="status" value="confirmed">
                    <button type="submit" class="btn-success btn-sm">Confirm Booking</button>
                </form>
            @endif
            @if (in_array($booking->status, ['pending', 'confirmed']))
                <form method="POST" action="{{ route('bookings.status', $booking) }}">
                    @csrf
                    <input type="hidden" name="status" value="checked_in">
                    <button type="submit" class="btn-primary btn-sm">Check In Guest</button>
                </form>
            @endif
            @if ($booking->status === 'checked_in')
                <form method="POST" action="{{ route('bookings.status', $booking) }}">
                    @csrf
                    <input type="hidden" name="status" value="checked_out">
                    <button type="submit" class="btn-primary btn-sm">Check Out Guest</button>
                </form>
            @endif
            @if (!in_array($booking->status, ['checked_out', 'cancelled']))
                <form method="POST" action="{{ route('bookings.status', $booking) }}" onsubmit="return confirm('Cancel this booking?')">
                    @csrf
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="btn-danger btn-sm">Cancel</button>
                </form>
            @endif
            @if ($wa = $booking->guest->whatsappUrl("Hi {$booking->guest->full_name}, regarding your booking {$booking->reference} at {$booking->property->name} ({$booking->check_in->format('M j')} - {$booking->check_out->format('M j')})."))
                <a href="{{ $wa }}" target="_blank" class="btn-secondary btn-sm text-emerald-700">WhatsApp</a>
            @endif
            <button type="button" @click="emailModal = true" class="btn-secondary btn-sm">Send Email</button>
            <a href="{{ route('bookings.edit', $booking) }}" class="btn-secondary btn-sm">Edit</a>
            <a href="{{ route('bookings.print', $booking) }}" target="_blank" class="btn-secondary btn-sm">Print</a>
            <a href="{{ route('bookings.index') }}" class="btn-secondary btn-sm">&larr; All Bookings</a>
        </div>
    </div>

    @if ($booking->is_manual_external)
        <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <strong>Manual External Channel Booking ({{ strtoupper(str_replace('_', ' ', $booking->source)) }})</strong>
            @if ($booking->external_reference) · External Ref: <span class="font-mono font-semibold">{{ $booking->external_reference }}</span> @endif
            — This reservation is not auto-synced with the OTA. Remember to update availability on the external channel manually if dates or rooms change.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            {{-- Unit Allocation Card --}}
            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Room / Cabana Allocation</h2>
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <div>
                        <div class="text-xs text-slate-500">Currently Assigned Unit</div>
                        <div class="text-base font-semibold text-slate-900">
                            {{ $booking->room ? "{$booking->room->room_number} — {$booking->room->name}" : 'Not yet allocated' }}
                        </div>
                    </div>
                    <span class="badge bg-brand-50 text-brand-700">{{ $booking->suiteType->name }}</span>
                </div>

                <form method="POST" action="{{ route('bookings.allocate', $booking) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="min-w-[240px] flex-1">
                        <label class="label">Assign / Reassign Available Unit for {{ $booking->check_in->format('M j') }}–{{ $booking->check_out->format('M j') }}</label>
                        <select name="room_id" required class="input">
                            <option value="">-- Select Available Unit --</option>
                            @foreach ($allAvailableRooms as $r)
                                <option value="{{ $r->id }}" @selected($booking->room_id === $r->id)>
                                    {{ $r->room_number }} · {{ $r->name }} ({{ $r->suiteType->name }} · {{ $r->housekeeping_status }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Allocate Unit</button>
                </form>
            </div>

            {{-- Guest & Stay Details --}}
            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Guest &amp; Reservation Details</h2>
                <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Guest Name</dt>
                        <dd class="font-medium text-slate-900">{{ $booking->guest->full_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Contact</dt>
                        <dd class="text-slate-800">{{ $booking->guest->phone ?? '—' }} · {{ $booking->guest->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Occupancy</dt>
                        <dd class="text-slate-800">{{ $booking->adults }} Adults, {{ $booking->children }} Children</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Source</dt>
                        <dd class="capitalize text-slate-800">{{ str_replace('_', ' ', $booking->source) }}</dd>
                    </div>
                    @if ($booking->special_requests)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Special Requests</dt>
                            <dd class="mt-1 rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-900">{{ $booking->special_requests }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Activity Log --}}
            <div class="card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Activity Timeline</h2>
                <div class="space-y-2.5">
                    @foreach ($booking->logs as $log)
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2 text-xs last:border-0">
                            <div>
                                <span class="font-semibold text-slate-800 capitalize">{{ str_replace('_', ' ', $log->action) }}:</span>
                                <span class="text-slate-600">{{ $log->details }}</span>
                            </div>
                            <span class="shrink-0 text-slate-400">{{ $log->created_at->format('M j, H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Folio & Payment --}}
        <div class="space-y-6">
            <div class="card p-5 space-y-4">
                <h2 class="text-sm font-semibold text-slate-900">Folio &amp; Billing</h2>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>{{ $booking->nights }} nights &times; {{ $booking->property->formatMoney($booking->nightly_rate) }}</span>
                        <span>{{ $booking->property->formatMoney($booking->nights * $booking->nightly_rate) }}</span>
                    </div>
                    @if ($booking->discount_amount > 0)
                        <div class="flex justify-between text-emerald-600">
                            <span>Discount</span>
                            <span>-{{ $booking->property->formatMoney($booking->discount_amount) }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-slate-600">
                        <span>Tax ({{ $booking->property->tax_percent }}%)</span>
                        <span>{{ $booking->property->formatMoney($booking->tax_amount) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 font-semibold text-slate-900">
                        <span>Total</span>
                        <span>{{ $booking->property->formatMoney($booking->total_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-700">
                        <span>Paid</span>
                        <span>{{ $booking->property->formatMoney($booking->paid_amount) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900">
                        <span>Balance Due</span>
                        <span>{{ $booking->property->formatMoney($booking->balanceDue()) }}</span>
                    </div>
                </div>

                @if ($booking->balanceDue() > 0 || $booking->paid_amount > 0)
                    <form method="POST" action="{{ route('bookings.payment', $booking) }}" class="space-y-3 border-t border-slate-200 pt-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label">Entry Type</label>
                                <select name="type" class="input">
                                    <option value="partial">Partial</option>
                                    <option value="deposit">Deposit</option>
                                    <option value="full">Full Payment</option>
                                    <option value="additional_charge">Extra Charge</option>
                                    <option value="refund">Refund</option>
                                </select>
                            </div>
                            <div>
                                <label class="label">Method</label>
                                <select name="method" class="input">
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="ota_virtual_card">OTA Virtual Card</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="label">Amount ({{ $booking->property->currency }})</label>
                            <input type="number" step="0.01" min="0.01" name="amount" value="{{ $booking->balanceDue() > 0 ? $booking->balanceDue() : '' }}" required class="input">
                        </div>
                        <div>
                            <label class="label">Note / Ref</label>
                            <input type="text" name="note" placeholder="Card / Cash / Receipt #" class="input">
                        </div>
                        <button type="submit" class="btn-success w-full">Record Ledger Entry</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Send Email Modal --}}
    <div x-show="emailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="card w-full max-w-xl p-6 space-y-4" @click.outside="emailModal = false">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900">Send Email to {{ $booking->guest->full_name }}</h3>
                <button type="button" @click="emailModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
            </div>
            <form method="POST" action="{{ route('bookings.email', $booking) }}" class="space-y-3">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label">Recipient Email</label>
                        <input type="email" name="to" value="{{ $booking->guest->email }}" required placeholder="guest@example.com" class="input">
                    </div>
                    <div>
                        <label class="label">Template</label>
                        <select x-model="selectedTemplateId" @change="applyTemplate($event.target.value)" class="input">
                            @foreach ($emailTemplates as $tpl)
                                <option value="{{ $tpl['id'] }}">{{ $tpl['name'] }}</option>
                            @endforeach
                            <option value="">Custom / Blank Email</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label">Subject</label>
                    <input type="text" name="subject" x-model="emailSubject" required class="input">
                </div>
                <div>
                    <label class="label">Message</label>
                    <textarea name="body" x-model="emailBody" rows="7" required class="input text-xs"></textarea>
                </div>
                <div class="flex items-center justify-between pt-2">
                    <a href="{{ route('email-templates.index') }}" class="text-xs text-brand-600 hover:underline">Manage templates</a>
                    <div class="flex gap-2">
                        <button type="button" @click="emailModal = false" class="btn-secondary btn-sm">Cancel</button>
                        <button type="submit" class="btn-primary btn-sm">Send Email</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    </div>
</x-layouts.app>
