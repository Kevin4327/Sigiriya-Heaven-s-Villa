<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set Up 2FA · Sigiri Heaven Villa</title>
    <link rel="icon" href="/logo.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-[#f1f5f9] p-4 font-sans text-slate-800 antialiased">
<div class="w-full max-w-md space-y-6">
    <div class="text-center">
        <div class="inline-flex items-center gap-2.5">
            <img src="/logo.png" alt="Sigiri Heaven Villa" class="h-9 w-9 rounded-lg object-contain">
            <span class="rounded-md bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-700">2FA SETUP REQUIRED</span>
        </div>
        <h1 class="mt-4 text-xl font-semibold text-slate-900">Verify Your Sign-In</h1>
        <p class="mt-1 text-sm text-slate-500">Choose how you'd like to verify your account ({{ $user->email }}).</p>
    </div>

    <div class="card p-6 space-y-5">
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="rounded-lg border border-brand-200 bg-brand-50/50 p-4 space-y-2.5">
            <div class="text-xs font-semibold uppercase tracking-wide text-brand-700">Option 1 · Email Verification Code</div>
            <p class="text-xs text-slate-600">Don't want to use an authenticator app? We can email a 6-digit one-time code to <strong>{{ $user->email }}</strong>.</p>
            <form method="POST" action="{{ route('two-factor.email.send') }}">
                @csrf
                <button type="submit" class="btn-secondary w-full">Send 6-Digit Code to Email</button>
            </form>
        </div>

        <div class="relative flex items-center">
            <div class="flex-grow border-t border-slate-200"></div>
            <span class="mx-3 shrink text-xs text-slate-400">or set up 2FA app</span>
            <div class="flex-grow border-t border-slate-200"></div>
        </div>

        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Option 2 · Authenticator App (2FA)</div>
        <div class="flex flex-col items-center gap-3 rounded-lg border border-slate-200 bg-white p-4">
            <img
                src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&amp;data={{ urlencode($otpAuthUri) }}"
                alt="2FA QR Code"
                width="200"
                height="200"
                class="rounded border border-slate-100"
            >
            <div class="text-center">
                <div class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Or enter key manually</div>
                <code class="mt-1 inline-block rounded bg-slate-100 px-2.5 py-1 text-xs font-mono font-semibold text-slate-800 select-all">{{ $secret }}</code>
            </div>
        </div>

        <form method="POST" action="{{ route('two-factor.setup.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label">Enter 6-Digit Verification Code</label>
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus required placeholder="123456" class="input text-center text-lg tracking-widest font-mono">
            </div>
            <button type="submit" class="btn-primary w-full">Enable 2FA &amp; Continue</button>
        </form>

        <div class="text-center">
            <a href="{{ route('login') }}" class="text-xs text-slate-500 hover:text-slate-800">&larr; Cancel</a>
        </div>
    </div>
</div>
</body>
</html>
