<x-layouts.app title="Email Templates · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Email Templates</h1>
            <p class="text-sm text-slate-500">Customize automated &amp; manual guest email templates for confirmations, welcomes, receipts &amp; follow-ups</p>
        </div>
    </div>

    <div class="mb-5 rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-600">
        <span class="font-semibold text-slate-800">Available variables:</span>
        <code>{guest_name}</code>, <code>{reference}</code>, <code>{property_name}</code>, <code>{suite_name}</code>, <code>{unit_number}</code>, <code>{check_in}</code>, <code>{check_out}</code>, <code>{nights}</code>, <code>{total_amount}</code>, <code>{balance_due}</code>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-4">
            @foreach ($templates as $t)
                <form method="POST" action="{{ route('email-templates.update', $t) }}" class="card p-5 space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between gap-3">
                        <input type="text" name="name" value="{{ $t->name }}" required class="input font-semibold max-w-xs">
                        <button type="submit" form="delete-tpl-{{ $t->id }}" class="text-xs text-rose-600 hover:underline">Delete</button>
                    </div>
                    <div>
                        <label class="label">Subject</label>
                        <input type="text" name="subject" value="{{ $t->subject }}" required class="input">
                    </div>
                    <div>
                        <label class="label">Body</label>
                        <textarea name="body" rows="5" required class="input font-mono text-xs">{{ $t->body }}</textarea>
                    </div>
                    <button type="submit" class="btn-primary btn-sm">Save Template</button>
                </form>
                <form id="delete-tpl-{{ $t->id }}" method="POST" action="{{ route('email-templates.destroy', $t) }}" class="hidden" onsubmit="return confirm('Delete this template?')">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        </div>

        <div>
            <div class="card p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-900">+ New Custom Template</h2>
                <form method="POST" action="{{ route('email-templates.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="label">Template Name</label>
                        <input type="text" name="name" required placeholder="e.g. Airport Transfer Info" class="input">
                    </div>
                    <div>
                        <label class="label">Subject</label>
                        <input type="text" name="subject" required placeholder="Your stay at {property_name} ({reference})" class="input">
                    </div>
                    <div>
                        <label class="label">Body</label>
                        <textarea name="body" rows="6" required placeholder="Hi {guest_name}, ..." class="input font-mono text-xs"></textarea>
                    </div>
                    <button type="submit" class="btn-primary w-full">Create Template</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
