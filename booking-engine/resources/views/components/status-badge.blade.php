@props(['status'])

@php
    $map = [
        'pending' => 'bg-amber-100 text-amber-800',
        'confirmed' => 'bg-brand-100 text-brand-700',
        'checked_in' => 'bg-emerald-100 text-emerald-800',
        'checked_out' => 'bg-slate-100 text-slate-700',
        'cancelled' => 'bg-red-100 text-red-700',
        'no_show' => 'bg-rose-100 text-rose-800',
        'clean' => 'bg-emerald-100 text-emerald-800',
        'dirty' => 'bg-amber-100 text-amber-800',
        'inspecting' => 'bg-brand-100 text-brand-700',
        'maintenance' => 'bg-red-100 text-red-700',
        'paid' => 'bg-emerald-100 text-emerald-800',
        'deposit' => 'bg-brand-100 text-brand-700',
        'unpaid' => 'bg-amber-100 text-amber-800',
    ];
    $cls = $map[$status] ?? 'bg-slate-100 text-slate-700';
@endphp

<span {{ $attributes->merge(['class' => "badge {$cls} capitalize"]) }}>
    {{ str_replace('_', ' ', $status) }}
</span>
