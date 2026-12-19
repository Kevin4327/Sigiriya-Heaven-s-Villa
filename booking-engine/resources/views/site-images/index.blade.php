<x-layouts.app title="Website Page Images · Sigiri Heaven Villa">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Website Page Images</h1>
            <p class="text-sm text-slate-500">Upload or replace photos for each page on <a href="https://sigiriheavenvilla.com" target="_blank" class="text-brand-600 hover:underline">sigiriheavenvilla.com</a></p>
        </div>
    </div>

    <div class="space-y-8">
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
