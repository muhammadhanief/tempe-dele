<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Tempe Dele')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@toast-ui/calendar@2.1.3/dist/toastui-calendar.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">

    <style>
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        input[type="number"] { -moz-appearance: textfield; }
        .object-cover { object-fit: cover !important; }
        .object-top { object-position: top center !important; }

        /* Flatpickr Tema Aksen BPS (#faa938) */
        .flatpickr-calendar { z-index: 99999 !important; border-radius: 1rem; border-color: #e5e7eb; box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1); font-family: inherit; }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange,
        .flatpickr-day.selected:hover, .flatpickr-day.selected:focus { background: #faa938 !important; border-color: #faa938 !important; color: #fff !important; font-weight: 600; }
        .flatpickr-day.today { border-color: #faa938 !important; }
        .flatpickr-day.today:hover { background: #fef3c7 !important; color: #92400e !important; }
        .flatpickr-time input:hover, .flatpickr-time .flatpickr-am-pm:hover,
        .flatpickr-time input:focus, .flatpickr-time .flatpickr-am-pm:focus { background: #fef3c7 !important; }
    </style>

    @stack('styles')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    <script>
        (function() {
            try {
                if (localStorage.getItem('sidebar_collapsed') === 'true' && window.innerWidth >= 1024) {
                    document.documentElement.classList.add('sidebar-is-collapsed');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="bg-white">

    <div class="flex min-h-screen">

        {{-- SIDEBAR --}}
        @include('partials.sidebar')

        {{-- MAIN AREA --}}
        <div class="flex-1 min-w-0 flex flex-col">

            {{-- NAVBAR --}}
            @include('partials.navbar')

            {{-- PAGE CONTENT & FOOTER --}}
            <main class="flex-1 flex flex-col px-4 sm:px-6 lg:px-8 py-6">
                <div class="flex-1">
                    @yield('content')
                </div>

                {{-- FOOTER --}}
                <footer class="pt-6 text-center text-xs text-slate-500 shrink-0">
                    &copy; {{ date('Y') }} BPS Provinsi Jawa Tengah - Tim SID
                </footer>
            </main>

        </div>
        {{-- end MAIN AREA --}}

    </div>
    {{-- end flex min-h-screen --}}

    {{-- MODALS STACK (ROOT LEVEL FOR 100% VIEWPORT BACKDROP) --}}
    @stack('modals')

    {{-- LOADING OVERLAY --}}
    @if(!$__env->hasSection('hideLoading'))
        <div id="loadingOverlay"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm
                    opacity-0 pointer-events-none transition-opacity duration-300">
            <div class="flex flex-col items-center gap-4 rounded-2xl bg-white border border-slate-200 shadow-xl px-10 py-8">
                <svg class="h-8 w-8 animate-spin text-[#fd9a10]" xmlns="http://www.w3.org/2000/svg"
                    fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                <div class="text-center">
                    <p class="text-sm font-semibold text-slate-800">Memuat data...</p>
                    <p class="text-xs text-slate-500 mt-1">Mohon tunggu sebentar</p>
                </div>
            </div>
        </div>
        <script>
            window.hideLoading = window.hideLoading || function() {
                var el = document.getElementById('loadingOverlay');
                if (el) {
                    el.classList.add('opacity-0', 'pointer-events-none');
                    el.classList.remove('opacity-100');
                }
            };
            window.showLoading = window.showLoading || function() {
                var el = document.getElementById('loadingOverlay');
                if (el) {
                    el.classList.remove('opacity-0', 'pointer-events-none');
                    el.classList.add('opacity-100');
                }
            };
        </script>
    @endif

    {{-- UNIVERSAL TABLE SORTER (PointSE Style) --}}
    @include('partials.table_sort')

    {{-- SCRIPTS --}}
    @stack('scripts')

    <script>
        // Global Keyboard Accessibility Handler (R-32)
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const profileMenu = document.getElementById('profileDropdownMenu');
                if (profileMenu && !profileMenu.classList.contains('hidden')) {
                    profileMenu.classList.add('hidden');
                }
                if (typeof closeSidebar === 'function' && typeof isOpen !== 'undefined' && isOpen) {
                    closeSidebar();
                }
                if (typeof window.hideLoading === 'function') {
                    window.hideLoading();
                }
            }
        });

        // Global Date Input Safeguard (Batasi Tahun Maksimal 4 Digit - Anti Typo 5 Digit)
        document.addEventListener('input', function (e) {
            if (e.target && e.target.type === 'date' && e.target.value) {
                const parts = e.target.value.split('-');
                if (parts[0] && parts[0].length > 4) {
                    parts[0] = parts[0].slice(0, 4);
                    e.target.value = parts.join('-');
                }
            }
        }, true);

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('input[type="date"]').forEach(function (el) {
                if (!el.hasAttribute('max')) el.setAttribute('max', '2099-12-31');
                if (!el.hasAttribute('min')) el.setAttribute('min', '1970-01-01');
            });
        });
    </script>

</body>
</html>
