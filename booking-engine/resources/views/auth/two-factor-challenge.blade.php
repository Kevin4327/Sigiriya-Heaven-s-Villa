<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Two-Factor Verification · Sigiri Heaven Villa</title>
    <link rel="icon" href="/logo.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-[#f1f5f9] p-4 font-sans text-slate-800 antialiased">
<div class="w-full max-w-md space-y-6">
    <div class="text-center">
        <div class="inline-flex items-center gap-2.5">
            <img src="/logo.png" alt="Sigiri Heaven Villa" class="h-9 w-9 rounded-lg object-contain">
            <span class="rounded-md bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-700">2FA VERIFICATION</span>
        </div>
        <h1 class="mt-4 text-xl font-semibold text-slate-900">Enter Authentication Code</h1>
        <p class="mt-1 text-sm text-slate-500">Signed in as <strong>{{ $user->email }}</strong>. Enter the 6-digit code from your authenticator app (or a recovery code).</p>
    </div>

    <div class="card p-6 space-y-4">
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('two-factor.challenge.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label">6-Digit Code or Recovery Code</label>
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus required placeholder="123456" class="input text-center text-lg tracking-widest font-mono">
            </div>
            <button type="submit" class="btn-primary w-full">Verify &amp; Sign In</button>
        </form>

        <div class="relative flex items-center">
            <div class="flex-grow border-t border-slate-200"></div>
            <span class="mx-3 shrink text-xs text-slate-400">or</span>
            <div class="flex-grow border-t border-slate-200"></div>
        </div>

        <form method="POST" action="{{ route('two-factor.email.send') }}">
            @csrf
            <button type="submit" class="btn-secondary w-full">Send 6-Digit Code to Email Instead</button>
        </form>

        <div class="text-center">
            <a href="{{ route('login') }}" class="text-xs text-slate-500 hover:text-slate-800">&larr; Back to sign in</a>
        </div>
    </div>
</div>
</body>
</html>
