<x-layouts.app title="Website Page Images · Sigiri Heaven Villa">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Website Page Images</h1>
            <p class="text-sm text-slate-500">Upload or replace photos for each page on <a href="https://sigiriheavenvilla.com" target="_blank" class="text-brand-600 hover:underline">sigiriheavenvilla.com</a></p>
        </div>
    </div>

    <div class="space-y-8">
        <section class="card p-5 space-y-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Add New Photo to Gallery</h2>
                <p class="text-xs text-slate-500">Upload new photos directly to <a href="https://sigiriheavenvilla.com/gallery/" target="_blank" class="text-brand-600 hover:underline">sigiriheavenvilla.com/gallery/</a></p>
            </div>
            <form method="POST" action="{{ route('site-images.gallery.store') }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
                @csrf
                <div>
                    <label class="label">Category *</label>
                    <select name="category" required class="input text-xs">
                        <option value="Villas">Villas</option>
                        <option value="Outdoor Cabana">Outdoor Cabana</option>
                        <option value="Dining & Cookery">Dining &amp; Cookery</option>
                        <option value="Safari">Safari</option>
                        <option value="Sigiriya Surroundings">Sigiriya Surroundings</option>
                    </select>
                </div>
                <div>
                    <label class="label">Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Garden Sunset View" class="input text-xs">
                </div>
                <div>
                    <label class="label">Caption (Optional)</label>
                    <input type="text" name="caption" placeholder="Short description" class="input text-xs">
                </div>
                <div>
                    <label class="label">Photo File *</label>
                    <input type="file" name="image_file" accept="image/*" required class="input text-xs">
                </div>
                <div>
                    <button type="submit" class="btn-primary btn-sm w-full">+ Add to Gallery</button>
                </div>
            </form>

            @if ($galleryPhotos->isNotEmpty())
                <div class="border-t border-slate-200 pt-4">
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Added Gallery Photos ({{ $galleryPhotos->count() }})</div>
                    <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        @foreach ($galleryPhotos as $gp)
                            <div class="rounded-lg border border-slate-200 overflow-hidden bg-white">
                                <img src="{{ $gp->resolvedUrl() }}" alt="{{ $gp->alt_text }}" class="h-28 w-full object-cover">
                                <div class="p-2.5 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900 truncate">{{ $gp->title }}</div>
                                        <div class="text-[11px] text-slate-500 truncate">{{ $gp->category }}</div>
                                    </div>
                                    <form method="POST" action="{{ route('site-images.gallery.destroy', $gp) }}" onsubmit="return confirm('Remove this photo from gallery?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline shrink-0">Delete</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        @foreach ($images as $pageKey => $items)
            <section>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">
                    {{ $pageLabels[$pageKey] ?? ucfirst($pageKey) }}
                </h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $img)
                        <div class="card overflow-hidden flex flex-col justify-between">
                            <div>
                                <img src="{{ $img->resolvedUrl() }}" alt="{{ $img->alt_text }}" class="h-44 w-full object-cover border-b border-slate-200 bg-slate-100">
                                <form method="POST" action="{{ route('site-images.update', $img) }}" enctype="multipart/form-data" class="p-4 space-y-3">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <div class="text-sm font-semibold text-slate-900">{{ $img->label }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ $img->page_key }}:{{ $img->slot_key }}</div>
                                    </div>
                                    <div>
                                        <label class="label">Upload New Image</label>
                                        <input type="file" name="image_file" accept="image/*" class="input text-xs">
                                    </div>
                                    <div>
                                        <label class="label">Or Image URL</label>
                                        <input type="text" name="image_url" value="{{ $img->image_url }}" class="input text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="label">Alt Text (SEO)</label>
                                        <input type="text" name="alt_text" value="{{ $img->alt_text }}" class="input text-xs">
                                    </div>
                                    <button type="submit" class="btn-primary btn-sm w-full">Save Image</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.app>
