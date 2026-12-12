<x-layouts.app title="Frontend Connector & API · Nexa Booking">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Frontend Website Connector &amp; REST API</h1>
            <p class="text-sm text-slate-500">Connect any hotel, guest house, or cabana website directly to this booking manager</p>
        </div>
        <a href="{{ route('public.book', $property->slug) }}" target="_blank" class="btn-primary btn-sm">Open Live Public Booking Site &#8599;</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-5 space-y-4">
            <h2 class="text-sm font-semibold text-slate-900">1. Hosted Public Booking Page</h2>
            <p class="text-xs text-slate-600">Link your client's "Book Now" button directly to this URL or embed it in an iframe. Every booking submitted lands in <strong>Bookings &amp; Confirmations</strong> as <span class="badge bg-amber-100 text-amber-800">pending</span>.</p>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 font-mono text-xs text-slate-800 break-all">
                {{ route('public.book', $property->slug) }}
            </div>

            <h2 class="pt-2 text-sm font-semibold text-slate-900">2. Property API Key</h2>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 font-mono text-xs text-slate-800 break-all">
                X-API-Key: {{ $property->api_key }}
            </div>
        </div>

        <div class="card p-5 space-y-4">
            <h2 class="text-sm font-semibold text-slate-900">3. REST API Endpoints (Headless Frontend)</h2>
            <div class="space-y-3 text-xs">
                <div>
                    <div class="font-semibold text-slate-800">Check Real-Time Availability</div>
                    <pre class="mt-1 overflow-x-auto rounded-lg bg-slate-900 p-3 text-slate-100">GET {{ url('/api/v1/properties/' . $property->slug . '/availability') }}?check_in=2026-12-10&amp;check_out=2026-12-13&amp;adults=2</pre>
                </div>
                <div>
                    <div class="font-semibold text-slate-800">Submit New Website Booking</div>
                    <pre class="mt-1 overflow-x-auto rounded-lg bg-slate-900 p-3 text-slate-100">POST {{ url('/api/v1/properties/' . $property->slug . '/bookings') }}
Header: X-API-Key: {{ $property->api_key }}
{
  "suite_type_id": 1,
  "check_in": "2026-12-10",
  "check_out": "2026-12-13",
  "adults": 2,
  "guest": {
    "full_name": "Alex Fernando",
    "email": "alex@example.com",
    "phone": "+94 77 000 1122"
  }
}</pre>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
