<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\SuiteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuiteController extends Controller
{
    public function index(): View
    {
        $property = Property::firstOrFail();
        $suites = SuiteType::withCount('rooms')
            ->with('rooms')
            ->where('property_id', $property->id)
            ->orderBy('sort_order')
            ->get();

        return view('suites.index', compact('property', 'suites'));
    }

    public function store(Request $request): RedirectResponse
    {
        $property = Property::firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'base_rate' => ['required', 'numeric', 'min:0'],
            'original_rate' => ['nullable', 'numeric', 'min:0'],
            'base_rate_lkr' => ['nullable', 'numeric', 'min:0'],
            'original_rate_lkr' => ['nullable', 'numeric', 'min:0'],
            'discount_label' => ['nullable', 'string', 'max:40'],
            'max_adults' => ['required', 'integer', 'min:1', 'max:12'],
            'max_children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'bed_config' => ['required', 'string', 'max:100'],
            'size_sqm' => ['nullable', 'integer', 'min:5'],
            'description' => ['nullable', 'string'],
            'amenities_csv' => ['nullable', 'string'],
            'accent_color' => ['nullable', 'string', 'max:20'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $amenities = collect(explode(',', (string) ($data['amenities_csv'] ?? '')))
            ->map(fn ($s) => trim($s))
            ->filter()
            ->values()
            ->all();

        $imagePath = $request->hasFile('image')
            ? $this->storeImage($request->file('image'))
            : null;

        SuiteType::create([
            'property_id' => $property->id,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'category' => $data['category'],
            'base_rate' => $data['base_rate'],
            'original_rate' => $data['original_rate'] ?? null,
            'base_rate_lkr' => $data['base_rate_lkr'] ?? null,
            'original_rate_lkr' => $data['original_rate_lkr'] ?? null,
            'discount_label' => $data['discount_label'] ?? null,
            'max_adults' => $data['max_adults'],
            'max_children' => $data['max_children'] ?? 0,
            'bed_config' => $data['bed_config'],
            'size_sqm' => $data['size_sqm'] ?? null,
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'amenities' => $amenities,
            'accent_color' => $data['accent_color'] ?: '#4f46e5',
            'sort_order' => (int) SuiteType::where('property_id', $property->id)->max('sort_order') + 1,
        ]);

        return back()->with('success', 'Suite / Category created.');
    }

    public function update(Request $request, SuiteType $suite): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'base_rate' => ['required', 'numeric', 'min:0'],
            'original_rate' => ['nullable', 'numeric', 'min:0'],
            'base_rate_lkr' => ['nullable', 'numeric', 'min:0'],
            'original_rate_lkr' => ['nullable', 'numeric', 'min:0'],
            'discount_label' => ['nullable', 'string', 'max:40'],
            'max_adults' => ['required', 'integer', 'min:1', 'max:12'],
            'max_children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'bed_config' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $imagePath = $suite->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath && ! str_starts_with($imagePath, 'http')) {
                File::delete(public_path($imagePath));
            }
            $imagePath = $this->storeImage($request->file('image'));
        }

        $suite->update([
            'name' => $data['name'],
            'category' => $data['category'],
            'base_rate' => $data['base_rate'],
            'original_rate' => $data['original_rate'] ?? null,
            'base_rate_lkr' => $data['base_rate_lkr'] ?? null,
            'original_rate_lkr' => $data['original_rate_lkr'] ?? null,
            'discount_label' => $data['discount_label'] ?? null,
            'max_adults' => $data['max_adults'],
            'max_children' => $data['max_children'] ?? 0,
            'bed_config' => $data['bed_config'],
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "{$suite->name} updated.");
    }

    private function storeImage(UploadedFile $file): string
    {
        $dir = public_path('uploads/suites');
        File::ensureDirectoryExists($dir);
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filename);

        return 'uploads/suites/' . $filename;
    }
}
