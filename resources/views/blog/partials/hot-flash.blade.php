@if (session('hot_refresh_success'))
    <div
         role="status"
         class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 sm:mb-6">
        {{ session('hot_refresh_success') }}
    </div>
@endif

@if (session('hot_refresh_error'))
    <div role="alert"
         class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950 sm:mb-6">
        {{ session('hot_refresh_error') }}
    </div>
@endif