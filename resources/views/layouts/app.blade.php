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
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">

    <style>
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        input[type="number"] { -moz-appearance: textfield; }
        .object-cover { object-fit: cover !important; }
        .object-top { object-position: top center !important; }
        input[type="date"].date-indo-input,
        input[type="date"].date-indo-input::-webkit-datetime-edit,
        input[type="date"].date-indo-input::-webkit-datetime-edit-fields-wrapper,
        input[type="date"].date-indo-input::-webkit-datetime-edit-text,
        input[type="date"].date-indo-input::-webkit-datetime-edit-month-field,
        input[type="date"].date-indo-input::-webkit-datetime-edit-day-field,
        input[type="date"].date-indo-input::-webkit-datetime-edit-year-field,
        input[type="date"].date-indo-input::-webkit-datetime-edit-month-field:focus,
        input[type="date"].date-indo-input::-webkit-datetime-edit-day-field:focus,
        input[type="date"].date-indo-input::-webkit-datetime-edit-year-field:focus {
            color: transparent !important;
            background: transparent !important;
        }
        input[type="date"].date-indo-input::selection { background: transparent !important; color: transparent !important; }
        input[type="date"].date-indo-input::-webkit-calendar-picker-indicator { cursor: pointer; opacity: 0.75; }
        input[type="date"].date-indo-input::-webkit-calendar-picker-indicator:hover { opacity: 1; }
        .ajukan-time-col { scrollbar-width: none; -ms-overflow-style: none; }
        .ajukan-time-col::-webkit-scrollbar { display: none; }
    </style>

    @stack('styles')
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    <script>
        window.formatTanggalIndoSingkat = function (isoStr) {
            if (!isoStr || !/^\d{4}-\d{2}-\d{2}$/.test(isoStr)) return '';
            const bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            const [y, m, d] = isoStr.split('-').map(Number);
            return `${String(d).padStart(2, '0')} ${bulan[m - 1]} ${y}`;
        };
        window.getTanggalHariIniIndo = function () {
            const now = new Date();
            const iso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            return window.formatTanggalIndoSingkat(iso);
        };
        window.initAjukanTimePicker = function (inputId, triggerBtnId) {
            const input = document.getElementById(inputId);
            const btnTrigger = document.getElementById(triggerBtnId);
            if (!input) return null;
            const wrap = input.closest('.relative');
            if (!wrap) return null;

            const pad2 = (n) => String(n).padStart(2, '0');
            const panel = document.createElement('div');
            panel.className = 'hidden rounded-xl border border-slate-200 bg-white shadow-xl p-2 select-none';
            panel.style.width = '124px';

            const headerRow = document.createElement('div');
            headerRow.style.cssText = 'display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:4px;padding-bottom:6px;border-bottom:1px solid #f1f5f9;';
            headerRow.innerHTML = '<span style="text-align:center;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#94a3b8;">Jam</span><span style="text-align:center;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#94a3b8;">Mnt</span>';
            panel.appendChild(headerRow);

            const gridWrap = document.createElement('div');
            gridWrap.style.cssText = 'display:grid;grid-template-columns:1fr 1fr;gap:6px;';
            const colHour = document.createElement('div');
            colHour.className = 'ajukan-time-col overflow-y-auto';
            colHour.style.cssText = 'height:192px;display:flex;flex-direction:column;gap:2px;';
            const colMin = document.createElement('div');
            colMin.className = 'ajukan-time-col overflow-y-auto';
            colMin.style.cssText = 'height:192px;display:flex;flex-direction:column;gap:2px;padding-left:6px;border-left:1px solid #f1f5f9;';
            gridWrap.appendChild(colHour);
            gridWrap.appendChild(colMin);
            panel.appendChild(gridWrap);
            document.body.appendChild(panel);

            let selHour = null, selMin = null;

            function positionPanel() {
                const rect = input.getBoundingClientRect();
                panel.style.position = 'fixed';
                panel.style.zIndex = '99999';
                const panelH = 232, panelW = 124;
                const spaceBelow = window.innerHeight - rect.bottom - 8;
                const spaceAbove = rect.top - 8;
                let top = rect.bottom + 6;
                if (spaceBelow < panelH && spaceAbove > spaceBelow) {
                    top = Math.max(8, rect.top - panelH - 6);
                }
                let left = rect.left;
                if (left + panelW > window.innerWidth - 8) {
                    left = Math.max(8, window.innerWidth - panelW - 8);
                }
                panel.style.top = `${top}px`;
                panel.style.left = `${left}px`;
            }

            function buildColumns() {
                colHour.innerHTML = '';
                colMin.innerHTML = '';
                for (let h = 0; h < 24; h++) {
                    const hh = pad2(h);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.val = hh;
                    btn.textContent = hh;
                    btn.style.cssText = 'width:100%;height:32px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:12px;border-radius:8px;cursor:pointer;';
                    btn.className = (selHour === hh ? 'bg-[#faa938] text-white font-semibold shadow-2xs' : 'text-slate-700 font-medium hover:bg-amber-50 hover:text-amber-700');
                    btn.addEventListener('mousedown', (e) => {
                        e.preventDefault(); e.stopPropagation();
                        selHour = hh;
                        if (selMin === null) selMin = '00';
                        applyTime(true);
                    });
                    colHour.appendChild(btn);
                }
                for (let m = 0; m < 60; m++) {
                    const mm = pad2(m);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.val = mm;
                    btn.textContent = mm;
                    btn.style.cssText = 'width:100%;height:32px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:12px;border-radius:8px;cursor:pointer;';
                    btn.className = (selMin === mm ? 'bg-[#faa938] text-white font-semibold shadow-2xs' : 'text-slate-700 font-medium hover:bg-amber-50 hover:text-amber-700');
                    btn.addEventListener('mousedown', (e) => {
                        e.preventDefault(); e.stopPropagation();
                        selMin = mm;
                        if (selHour === null) selHour = '00';
                        applyTime(true);
                    });
                    colMin.appendChild(btn);
                }
            }

            function scrollToSelected() {
                if (selHour !== null) {
                    const elH = colHour.querySelector(`[data-val="${selHour}"]`);
                    if (elH) colHour.scrollTop = Math.max(0, elH.offsetTop - 56);
                }
                if (selMin !== null) {
                    const elM = colMin.querySelector(`[data-val="${selMin}"]`);
                    if (elM) colMin.scrollTop = Math.max(0, elM.offsetTop - 56);
                }
            }

            function syncFromInput() {
                const match = /^([01]\d|2[0-3]):([0-5]\d)$/.exec((input.value || '').trim());
                if (match) { selHour = match[1]; selMin = match[2]; }
                else { selHour = null; selMin = null; }
            }

            function applyTime(emitChange = true) {
                if (selHour !== null && selMin !== null) {
                    input.value = `${selHour}:${selMin}`;
                    buildColumns();
                    scrollToSelected();
                    if (emitChange) input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            function openPanel() {
                document.querySelectorAll('.ajukan-time-panel-open').forEach(el => {
                    if (el !== panel) { el.classList.add('hidden'); el.classList.remove('ajukan-time-panel-open'); }
                });
                syncFromInput();
                buildColumns();
                positionPanel();
                panel.classList.remove('hidden');
                panel.classList.add('ajukan-time-panel-open');
                setTimeout(scrollToSelected, 10);
            }

            function closePanel() {
                panel.classList.add('hidden');
                panel.classList.remove('ajukan-time-panel-open');
            }

            input.addEventListener('click', (e) => { e.stopPropagation(); openPanel(); });
            input.addEventListener('focus', () => openPanel());
            btnTrigger?.addEventListener('click', (e) => {
                e.stopPropagation();
                panel.classList.contains('hidden') ? openPanel() : closePanel();
            });
            input.addEventListener('input', function () {
                const digits = this.value.replace(/\D/g, '').slice(0, 4);
                this.value = digits.length > 2 ? `${digits.slice(0, 2)}:${digits.slice(2)}` : digits;
                if (/^([01]\d|2[0-3]):([0-5]\d)$/.test(this.value)) {
                    syncFromInput(); buildColumns(); scrollToSelected();
                    if (typeof window.hitungDurasi === 'function') window.hitungDurasi();
                }
            });
            input.addEventListener('blur', function () {
                const val = this.value.trim();
                if (val !== '' && !/^([01]\d|2[0-3]):([0-5]\d)$/.test(val)) {
                    this.value = ''; selHour = selMin = null;
                    if (typeof window.hitungDurasi === 'function') window.hitungDurasi();
                }
            });
            document.addEventListener('click', (e) => {
                if (!wrap.contains(e.target) && !panel.contains(e.target)) closePanel();
            });
            window.addEventListener('resize', () => {
                if (!panel.classList.contains('hidden')) positionPanel();
            });

            return {
                clear: () => { input.value = ''; selHour = selMin = null; closePanel(); },
                setTime: (val, emit = false) => {
                    input.value = val || ''; syncFromInput();
                    if (emit && val) input.dispatchEvent(new Event('change', { bubbles: true }));
                },
                close: closePanel
            };
        };
        window.formatTanggalIndoLengkap = function (isoStr) {
            if (!isoStr || !/^\d{4}-\d{2}-\d{2}$/.test(isoStr)) return '';
            const bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            const hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
            const [y, m, d] = isoStr.split('-').map(Number);
            const dt = new Date(Date.UTC(y, m - 1, d));
            return `${hari[dt.getUTCDay()]}, ${String(d).padStart(2, '0')} ${bulan[m - 1]} ${y}`;
        };
    </script>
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
