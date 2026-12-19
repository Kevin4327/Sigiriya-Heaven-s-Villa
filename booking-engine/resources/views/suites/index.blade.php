<x-layouts.app title="Suites & Categories · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Suites &amp; Room Categories</h1>
            <p class="text-sm text-slate-500">Define cabanas, suites, rooms, villas, photos, nightly rates &amp; occupancy rules</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 grid gap-4 sm:grid-cols-2">
            @foreach ($suites as $s)
                <div class="card overflow-hidden flex flex-col justify-between" x-data="{ editing: false }">
                    <div>
                        @if ($s->imageUrl())
                            <img src="{{ $s->imageUrl() }}" alt="{{ $s->name }}" class="h-44 w-full object-cover border-b border-slate-200">
                        @else
                            <div class="flex h-32 w-full items-center justify-center border-b border-slate-200 bg-slate-100 text-xs font-medium text-slate-400">
                                No suite photo uploaded
                            </div>
                        @endif

                        <div class="p-5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="badge bg-brand-50 text-brand-700">{{ $s->category }}</span>
                                    <h2 class="mt-1.5 text-base font-semibold text-slate-900">{{ $s->name }}</h2>
                                </div>
                                <div class="text-right">
                                    @if ($s->original_rate && $s->original_rate > $s->base_rate)
                                        <div class="text-xs text-slate-400 line-through">{{ $property->formatMoney($s->original_rate) }}</div>
                                    @endif
                                    <div class="text-base font-bold text-slate-900">{{ $property->formatMoney($s->base_rate) }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        LKR {{ number_format($s->effectiveLkrRate($property)) }}
                                        @if ($s->discountPercent())
                                            <span class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">-{{ $s->discountPercent() }}%</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-slate-600">{{ $s->description }}</p>
                            <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] text-slate-600">
                                <span class="rounded bg-slate-100 px-2 py-0.5">{{ $s->rooms_count }} units</span>
                                <span class="rounded bg-slate-100 px-2 py-0.5">{{ $s->bed_config }}</span>
                                <span class="rounded bg-slate-100 px-2 py-0.5">Max {{ $s->max_adults }}A / {{ $s->max_children }}C</span>
                                @if ($s->size_sqm)
                                    <span class="rounded bg-slate-100 px-2 py-0.5">{{ $s->size_sqm }} m&sup2;</span>
                                @endif
                            </div>
                            @if (!empty($s->amenities))
                                <div class="mt-3 flex flex-wrap gap-1">
                                    @foreach ($s->amenities as $am)
                                        <span class="rounded-md border border-slate-200 px-1.5 py-0.5 text-[10px] text-slate-600">{{ $am }}</span>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Inline Edit & Photo Upload Form --}}
                            <form x-show="editing" x-cloak method="POST" action="{{ route('suites.update', $s) }}" enctype="multipart/form-data" class="mt-4 space-y-2.5 border-t border-slate-200 pt-3">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" value="{{ $s->name }}">
                                <input type="hidden" name="category" value="{{ $s->category }}">
                                <input type="hidden" name="max_adults" value="{{ $s->max_adults }}">
                                <input type="hidden" name="max_children" value="{{ $s->max_children }}">
                                <input type="hidden" name="bed_config" value="{{ $s->bed_config }}">
                                <input type="hidden" name="description" value="{{ $s->description }}">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="label">Selling Price ({{ $property->currency }})</label>
                                        <input type="number" step="0.01" name="base_rate" value="{{ $s->base_rate }}" required class="input">
                                    </div>
                                    <div>
                                        <label class="label">Cutoff / Original ({{ $property->currency }})</label>
                                        <input type="number" step="0.01" name="original_rate" value="{{ $s->original_rate }}" placeholder="Optional" class="input">
                                    </div>
                                    <div>
                                        <label class="label">Selling Price (LKR)</label>
                                        <input type="number" step="1" name="base_rate_lkr" value="{{ $s->base_rate_lkr }}" placeholder="Auto ({{ number_format($s->effectiveLkrRate($property)) }})" class="input">
                                    </div>
                                    <div>
                                        <label class="label">Cutoff / Original (LKR)</label>
                                        <input type="number" step="1" name="original_rate_lkr" value="{{ $s->original_rate_lkr }}" placeholder="Optional" class="input">
                                    </div>
                                </div>
                                <div>
                                    <label class="label">Discount Badge (Optional)</label>
                                    <input type="text" name="discount_label" value="{{ $s->discount_label }}" placeholder="e.g. 20% OFF or Early Bird" class="input">
                                </div>
                                <div>
                                    <label class="label">Upload / Replace Photo</label>
                                    <input type="file" name="image" accept="image/*" class="input text-xs">
                                </div>
                                <div class="flex gap-2">
                                    <button type="submit" class="btn-primary btn-sm">Save</button>
                                    <button type="button" @click="editing = false" class="btn-secondary btn-sm">Cancel</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 px-5 py-3 flex items-center justify-between text-xs bg-slate-50/50">
                        <span class="text-slate-500 truncate max-w-[160px]">
                            Units: {{ $s->rooms->pluck('room_number')->implode(', ') ?: 'None yet' }}
                        </span>
                        <div class="flex items-center gap-3 shrink-0">
                            <button type="button" @click="editing = !editing" class="font-medium text-slate-700 hover:text-brand-600">Edit / Photo</button>
                            <a href="{{ route('rooms.index', ['suite_type_id' => $s->id]) }}" class="font-medium text-brand-600 hover:underline">Units &rarr;</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div>
            <div class="card p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-900">+ Add Suite / Category</h2>
                <form method="POST" action="{{ route('suites.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label class="label">Name</label>
                        <input type="text" name="name" required placeholder="e.g. Lagoon Sunset Cabana" class="input">
                    </div>
                    <div>
                        <label class="label">Suite / Cabana Photo</label>
                        <input type="file" name="image" accept="image/*" class="input text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Category</label>
                            <select name="category" class="input">
                                <option value="Cabana">Cabana</option>
                                <option value="Suite">Suite</option>
                                <option value="Room">Room</option>
                                <option value="Villa">Villa</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Base Rate ({{ $property->currency }})</label>
                            <input type="number" step="0.01" name="base_rate" required placeholder="35000" class="input">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="label">Max Adults</label>
                            <input type="number" name="max_adults" value="2" min="1" class="input">
                        </div>
                        <div>
                            <label class="label">Children</label>
                            <input type="number" name="max_children" value="1" min="0" class="input">
                        </div>
                        <div>
                            <label class="label">Size m&sup2;</label>
                            <input type="number" name="size_sqm" placeholder="48" class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label">Bed Configuration</label>
                        <input type="text" name="bed_config" value="1 King Bed" required class="input">
                    </div>
                    <div>
                        <label class="label">Amenities (comma-separated)</label>
                        <input type="text" name="amenities_csv" placeholder="Ocean View, A/C, Private Deck, Wi-Fi" class="input">
                    </div>
                    <div>
                        <label class="label">Description</label>
                        <textarea name="description" rows="2" class="input"></textarea>
                    </div>
                    <button type="submit" class="btn-primary w-full">Create Suite Category</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
