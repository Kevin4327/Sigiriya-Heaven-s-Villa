<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in · Sigiri Heaven Villa Booking</title>
    <link rel="icon" href="/logo.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-[#f1f5f9] p-4 font-sans text-slate-800 antialiased">
<div class="w-full max-w-md space-y-6">
    <div class="text-center">
        <div class="inline-flex items-center gap-2.5">
            <img src="/logo.png" alt="Sigiri Heaven Villa" class="h-9 w-9 rounded-lg object-contain">
            <span class="rounded-md bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-700">BOOKING MANAGER</span>
        </div>
        <h1 class="mt-4 text-xl font-semibold text-slate-900">Sign in to app.sigiriheavenvilla.com</h1>
        <p class="mt-1 text-sm text-slate-500">Sigiri Heaven Villa reservation &amp; channel manager</p>
    </div>

    <div class="card p-6 space-y-5">
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label">Email</label>
                <input type="email" name="email" value="{{ old('email', '') }}" placeholder="owner@sigiriheavenvilla.com" required class="input">
            </div>
            <div>
                <label class="label">Password</label>
                <input type="password" name="password" value="" required class="input">
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                <input type="checkbox" name="remember" value="1" checked class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>Keep me signed in for 30 days</span>
            </label>
            <button type="submit" class="btn-primary w-full">Sign in</button>
        </form>
        <p class="text-center text-[11px] text-slate-400">Protected by Two-Factor Authentication (2FA)</p>
    </div>
</div>
</body>
</html>
