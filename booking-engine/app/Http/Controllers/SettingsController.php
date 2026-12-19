<?php

namespace App\Http\Controllers;

use App\Console\Commands\SyncUsdLkrRate;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $property = Property::firstOrFail();
        $staff = User::orderBy('name')->get();
        return view('settings.index', compact('property', 'staff'));
    }

    public function update(Request $request): RedirectResponse
    {
        $property = Property::firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:hotel,guesthouse,cabana_resort,villa'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:64'],
            'currency' => ['required', 'string', 'max:8'],
            'usd_to_lkr_rate' => ['required', 'numeric', 'min:100', 'max:2000'],
            'check_in_time' => ['required', 'string', 'max:10'],
            'check_out_time' => ['required', 'string', 'max:10'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'pending_hold_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'cancellation_policy' => ['nullable', 'string', 'max:1000'],
        ]);

        $property->update($data);

        return back()->with('success', 'Property settings saved.');
    }

    public function regenerateKey(): RedirectResponse
    {
        $property = Property::firstOrFail();
        $property->update(['api_key' => 'nxb_live_' . Str::random(28)]);

        return back()->with('success', 'API key regenerated.');
    }

    public function syncLkrRate(): RedirectResponse
    {
        $rate = SyncUsdLkrRate::fetchLiveRate();
        if ($rate === null) {
            return back()->withErrors(['usd_to_lkr_rate' => 'Could not fetch live USD-LKR rate right now.']);
        }

        Property::query()->update(['usd_to_lkr_rate' => $rate]);
        Cache::forever('fx_lkr_last_synced', now('Asia/Colombo')->format('Y-m-d H:i'));

        return back()->with('success', "Live USD -> LKR rate updated to {$rate}.");
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,manager,receptionist,housekeeping'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
        ]);

        return back()->with('success', "Staff account {$data['name']} ({$data['role']}) created.");
    }

    public function deleteUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'You cannot delete your own active account.']);
        }
        $user->delete();
        return back()->with('success', 'Staff account removed.');
    }

    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        return back()->with('success', "2FA reset for {$user->email}. They will be prompted to scan a new QR code on next sign-in.");
    }

    public function connect(): View
    {
        $property = Property::firstOrFail();
        return view('connect.index', compact('property'));
    }
}
