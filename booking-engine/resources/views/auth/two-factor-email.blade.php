<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email Verification Code · Sigiri Heaven Villa</title>
    <link rel="icon" href="/logo.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-[#f1f5f9] p-4 font-sans text-slate-800 antialiased">
<div class="w-full max-w-md space-y-6">
    <div class="text-center">
        <div class="inline-flex items-center gap-2.5">
            <img src="/logo.png" alt="Sigiri Heaven Villa" class="h-9 w-9 rounded-lg object-contain">
            <span class="rounded-md bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-700">EMAIL VERIFICATION</span>
        </div>
        <h1 class="mt-4 text-xl font-semibold text-slate-900">Check Your Email</h1>
        <p class="mt-1 text-sm text-slate-500">Enter the 6-digit verification code sent to <strong>{{ $user->email }}</strong>.</p>
    </div>

    <div class="card p-6 space-y-4">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('two-factor.email.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label">6-Digit Email Code</label>
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus required placeholder="123456" class="input text-center text-lg tracking-widest font-mono">
            </div>
            <button type="submit" class="btn-primary w-full">Verify &amp; Sign In</button>
        </form>

        <div class="flex items-center justify-between text-xs text-slate-500">
            <a href="{{ route('login') }}" class="hover:text-slate-800">&larr; Back to sign in</a>
            <form method="POST" action="{{ route('two-factor.email.send') }}">
                @csrf
                <button type="submit" class="font-medium text-brand-600 hover:underline">Resend code</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
