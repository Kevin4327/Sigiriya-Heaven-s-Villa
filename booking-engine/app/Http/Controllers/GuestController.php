<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestController extends Controller
{
    public function index(Request $request): View
    {
        $property = Property::firstOrFail();
        $search = trim((string) $request->input('q'));

        $guests = Guest::withCount('bookings')
            ->withSum(['bookings as total_spent' => fn ($q) => $q->whereNotIn('status', ['cancelled', 'no_show'])], 'total_amount')
            ->when($search, function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('whatsapp', 'like', "%{$search}%")
                  ->orWhere('id_number', 'like', "%{$search}%")
                  ->orWhere('country', 'like', "%{$search}%");
            })
            ->orderByDesc('is_vip')
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('guests.index', compact('property', 'guests'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateContact($request);
        $data['whatsapp'] = $data['whatsapp'] ?: ($data['phone'] ?? null);
        $guest = Guest::create($data);

        return back()->with('success', "Contact {$guest->full_name} saved.");
    }

    public function show(Guest $guest): View
    {
        $property = Property::firstOrFail();
        $guest->load(['bookings.suiteType', 'bookings.room']);

        $totalSpent = $guest->bookings->whereNotIn('status', ['cancelled', 'no_show'])->sum('total_amount');
        $cancellations = $guest->bookings->where('status', 'cancelled')->count();

        return view('guests.show', compact('property', 'guest', 'totalSpent', 'cancellations'));
    }

    public function update(Request $request, Guest $guest): RedirectResponse
    {
        $data = $this->validateContact($request);
        $data['whatsapp'] = $data['whatsapp'] ?: ($data['phone'] ?? null);
        $guest->update($data);

        return back()->with('success', "Contact {$guest->full_name} updated.");
    }

    public function toggleVip(Guest $guest): RedirectResponse
    {
        $guest->update(['is_vip' => ! $guest->is_vip]);
        return back()->with('success', "{$guest->full_name} VIP status updated.");
    }

    public function exportCsv(): StreamedResponse
    {
        $guests = Guest::withCount('bookings')->orderBy('full_name')->get();

        return response()->streamDownload(function () use ($guests) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Phone', 'WhatsApp', 'Country', 'City', 'Address', 'ID Type', 'ID Number', 'DOB', 'Company', 'VIP', 'Stays', 'Preferences', 'Notes']);
            foreach ($guests as $g) {
                fputcsv($out, [
                    $g->full_name,
                    $g->email,
                    $g->phone,
                    $g->whatsapp,
                    $g->country,
                    $g->city,
                    $g->address,
                    $g->id_type,
                    $g->id_number,
                    $g->date_of_birth?->toDateString(),
                    $g->company_name,
                    $g->is_vip ? 'Yes' : 'No',
                    $g->bookings_count,
                    $g->preferences,
                    $g->notes,
                ]);
            }
            fclose($out);
        }, 'nexa-contacts.csv', ['Content-Type' => 'text/csv']);
    }

    private function validateContact(Request $request): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'id_type' => ['nullable', 'in:passport,national_id,driving_license,other'],
            'id_number' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'preferences' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
