<?php

namespace App\Http\Controllers;

use App\Models\GalleryPhoto;
use App\Models\Property;
use App\Models\SiteImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SiteImageController extends Controller
{
    public const DEFAULT_SLOTS = [
        ['home', 'hero_poster', 'Home — Hero Video Poster', 'https://sigiriheavenvilla.com/media/sigiriya-hero-poster.jpg', 'Aerial view of Sigiriya Rock rising above the surrounding forest', 1],
        ['home', 'villa_01_card', 'Home — Villa 01 Card', 'https://sigiriheavenvilla.com/images/property/villa-01-bedroom.jpg', 'Air-conditioned bedroom in Villa 01 at Sigiri Heaven Villa', 2],
        ['home', 'villa_02_card', 'Home — Villa 02 Card', 'https://sigiriheavenvilla.com/images/property/villa-02-bedroom.jpg', 'Private bedroom in Villa 02 at Sigiri Heaven Villa', 3],
        ['home', 'cabana_card', 'Home — Outdoor Cabana Card', 'https://sigiriheavenvilla.com/images/property/cabana-garden-wide.jpg', 'Thatched outdoor cabana in the garden at Sigiri Heaven Villa', 4],

        ['stay', 'hero', 'Stay — Page Hero', 'https://sigiriheavenvilla.com/images/property/villas-exterior-wide.jpg', 'Exterior view of the two private villas at Sigiri Heaven Villa', 10],
        ['stay', 'villa_01_secondary', 'Stay — Villa 01 Secondary Photo', 'https://sigiriheavenvilla.com/images/property/villa-01-bedroom-2.jpg', 'Villa 01 interior bedroom and seating', 11],
        ['stay', 'villa_02_secondary', 'Stay — Villa 02 Secondary Photo', 'https://sigiriheavenvilla.com/images/property/villa-02-bedroom-2.jpg', 'Villa 02 interior bedroom and veranda access', 12],

        ['experiences', 'cookery', 'Experiences — Cookery Card', 'https://sigiriheavenvilla.com/images/property/cookery-demonstration.jpg', 'Sri Lankan cookery demonstration at Sigiri Heaven Villa', 20],
        ['experiences', 'safari', 'Experiences — Safari Card', 'https://sigiriheavenvilla.com/images/property/safari-elephant-family.jpg', 'Wild elephants in Minneriya National Park near Sigiriya', 21],

        ['cookery', 'hero', 'Cookery Page — Hero', 'https://sigiriheavenvilla.com/images/cookery/cookery-13.jpg', 'Sri Lankan cookery demonstration at the wood-fired clay hearth', 30],

        ['cabana', 'hero', 'Cabana Page — Hero', 'https://sigiriheavenvilla.com/images/property/cabana-evening.jpg', 'Outdoor thatched cabana lit with warm lights at dusk', 40],
        ['cabana', 'pavilion', 'Cabana Page — Pavilion', 'https://sigiriheavenvilla.com/images/property/cabana-pavilion.jpg', 'Thatched outdoor cabana pavilion in the garden', 41],
        ['cabana', 'dining', 'Cabana Page — Dining', 'https://sigiriheavenvilla.com/images/property/cabana-dining.jpg', 'Guest dining inside the thatched outdoor cabana', 42],

        ['dining', 'hero', 'Dining Page — Hero', 'https://sigiriheavenvilla.com/images/property/dining-clay-pot-feast.jpg', 'Sri Lankan rice and curry feast served in clay pots', 50],
        ['dining', 'breakfast', 'Dining Page — Breakfast', 'https://sigiriheavenvilla.com/images/property/dining-string-hoppers-spread.jpg', 'Traditional Sri Lankan string hoppers breakfast spread', 51],

        ['explore-sigiriya', 'hero', 'Explore Sigiriya — Hero', 'https://sigiriheavenvilla.com/images/property/sigiriya-water-gardens.jpg', 'Pathway through the royal gardens toward Sigiriya Rock Fortress', 60],
        ['explore-sigiriya', 'sigiriya_rock', 'Explore — Sigiriya Rock Fortress', 'https://sigiriheavenvilla.com/images/property/sigiriya-rock-fortress.jpg', 'Sigiriya Lion Rock Fortress', 61],
        ['explore-sigiriya', 'pidurangala', 'Explore — Pidurangala Rock', 'https://sigiriheavenvilla.com/images/property/pidurangala-rock.jpg', 'View of Sigiriya Rock from Pidurangala Rock', 62],
        ['explore-sigiriya', 'mapagala', 'Explore — Mapagala Fortress', 'https://sigiriheavenvilla.com/images/property/mapagala-fortress.jpg', 'Mapagala Fortress ancient boulders', 63],
        ['explore-sigiriya', 'kayam_wewa', 'Explore — Kayam Wewa', 'https://sigiriheavenvilla.com/images/property/kayam-wewa.jpg', 'Kayam Wewa lake with Sigiriya and Pidurangala rocks', 64],

        ['gallery', 'hero', 'Gallery Page — Hero Banner', 'https://sigiriheavenvilla.com/images/property/villas-exterior-wide.jpg', 'Both private villas and shaded verandas at Sigiri Heaven Villa', 70],
    ];

    public static function ensureDefaults(Property $property): void
    {
        foreach (self::DEFAULT_SLOTS as [$page, $slot, $label, $url, $alt, $sort]) {
            SiteImage::firstOrCreate(
                [
                    'property_id' => $property->id,
                    'page_key' => $page,
                    'slot_key' => $slot,
                ],
                [
                    'label' => $label,
                    'image_url' => $url,
                    'alt_text' => $alt,
                    'sort_order' => $sort,
                ]
            );
        }
    }

    public function index(): View
    {
        $property = Property::firstOrFail();
        self::ensureDefaults($property);

        $images = SiteImage::where('property_id', $property->id)
            ->orderBy('sort_order')
            ->get()
            ->groupBy('page_key');

        $pageLabels = [
            'home' => 'Home Page',
            'stay' => 'Stay / Villas Page',
            'experiences' => 'Experiences Page',
            'cookery' => 'Cookery Demonstration Page',
            'cabana' => 'Outdoor Cabana Page',
            'dining' => 'Dining Page',
            'explore-sigiriya' => 'Explore Sigiriya Page',
            'gallery' => 'Gallery Page',
        ];

        $galleryPhotos = GalleryPhoto::where('property_id', $property->id)
            ->orderByDesc('id')
            ->get();

        return view('site-images.index', compact('property', 'images', 'pageLabels', 'galleryPhotos'));
    }

    public function storeGalleryPhoto(Request $request): RedirectResponse
    {
        $property = Property::firstOrFail();

        $data = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:140'],
            'caption' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'image_file' => ['required', 'image', 'max:6144'],
        ]);

        $dir = public_path('uploads/gallery');
        File::ensureDirectoryExists($dir);
        $file = $request->file('image_file');
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filename);

        GalleryPhoto::create([
            'property_id' => $property->id,
            'category' => $data['category'],
            'title' => $data['title'],
            'caption' => $data['caption'] ?? null,
            'alt_text' => $data['alt_text'] ?: $data['title'],
            'image_path' => 'uploads/gallery/' . $filename,
        ]);

        return back()->with('success', "Added \"{$data['title']}\" to the Photo Gallery.");
    }

    public function destroyGalleryPhoto(GalleryPhoto $galleryPhoto): RedirectResponse
    {
        if (str_starts_with($galleryPhoto->image_path, 'uploads/gallery/')) {
            File::delete(public_path($galleryPhoto->image_path));
        }
        $galleryPhoto->delete();

        return back()->with('success', 'Photo removed from gallery.');
    }

    public function update(Request $request, SiteImage $siteImage): RedirectResponse
    {
        $data = $request->validate([
            'image_url' => ['nullable', 'string', 'max:500'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'image_file' => ['nullable', 'image', 'max:6144'],
        ]);

        $newUrl = $siteImage->image_url;
        if ($request->hasFile('image_file')) {
            if (str_starts_with($newUrl, 'uploads/site/')) {
                File::delete(public_path($newUrl));
            }
            $dir = public_path('uploads/site');
            File::ensureDirectoryExists($dir);
            $file = $request->file('image_file');
            $filename = $siteImage->page_key . '-' . $siteImage->slot_key . '-' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $newUrl = 'uploads/site/' . $filename;
        } elseif (! empty($data['image_url'])) {
            $newUrl = trim($data['image_url']);
        }

        $siteImage->update([
            'image_url' => $newUrl,
            'alt_text' => $data['alt_text'] ?? $siteImage->alt_text,
        ]);

        return back()->with('success', "Updated {$siteImage->label}. Live website will reflect this change immediately.");
    }
}
