<script>
(function () {
    const pad2 = (n) => String(n).padStart(2, '0');
    const monthNames = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const dayNamesShort = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
    const dayNamesFull = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];

    window.formatTanggalIndoLengkap = function (isoStr) {
        if (!isoStr || !/^\d{4}-\d{2}-\d{2}$/.test(isoStr)) return '';
        const [y, m, d] = isoStr.split('-').map(Number);
        const dt = new Date(Date.UTC(y, m - 1, d));
        return `${dayNamesFull[dt.getUTCDay()]}, ${pad2(d)} ${monthNames[m - 1]} ${y}`;
    };

    window.isoToHhBbTttt = function (isoStr) {
        if (!isoStr || !/^\d{4}-\d{2}-\d{2}$/.test(isoStr)) return '';
        const [y, m, d] = isoStr.split('-');
        return `${d}/${m}/${y}`;
    };

    window.hhBbTtttToIso = function (str) {
        const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec((str || '').trim());
        if (!match) return null;
        const d = Number(match[1]);
        const m = Number(match[2]);
        const y = Number(match[3]);
        if (y < 1970 || y > 2099 || m < 1 || m > 12 || d < 1 || d > 31) return null;
        const dt = new Date(y, m - 1, d);
        if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
        return `${y}-${pad2(m)}-${pad2(d)}`;
    };

    function positionFloatingPanel(anchorEl, panelEl) {
        const rect = anchorEl.getBoundingClientRect();
        panelEl.style.position = 'fixed';
        panelEl.style.zIndex = '99999';

        // Ukur dimensi panel sementara
        const wasHidden = panelEl.classList.contains('hidden');
        if (wasHidden) {
            panelEl.style.visibility = 'hidden';
            panelEl.classList.remove('hidden');
        }
        const panelH = panelEl.offsetHeight || 260;
        const panelW = panelEl.offsetWidth || 288;
        if (wasHidden) {
            panelEl.classList.add('hidden');
            panelEl.style.visibility = '';
        }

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

        panelEl.style.top = `${top}px`;
        panelEl.style.left = `${left}px`;
    }

    window.initAjukanDatePicker = function () {
        const hiddenInput = document.getElementById('tanggal');
        const displayInput = document.getElementById('tanggalDisplay');
        const btnTrigger = document.getElementById('btnTriggerTanggal');
        const wrap = document.getElementById('wrapAjukanTanggal');
        const panel = document.getElementById('ajukanDatePanel');
        const grid = document.getElementById('ajukanDateGrid');
        const navLabel = document.getElementById('ajukanDateNavLabel');
        const btnPrev = document.getElementById('ajukanDatePrev');
        const btnNext = document.getElementById('ajukanDateNext');
        const btnToday = document.getElementById('ajukanBtnToday');
        const btnClose = document.getElementById('ajukanBtnDateClose');

        if (!hiddenInput || !displayInput || !panel || !grid) return null;

        // Portal panel ke document.body agar tidak pernah terpotong oleh overflow modal
        if (panel.parentElement !== document.body) {
            document.body.appendChild(panel);
        }

        const now = new Date();
        let view = 'day';
        let viewYear = now.getFullYear();
        let viewMonth = now.getMonth();
        let selYear = null, selMonth = null, selDay = null;

        function makeBtn(text, cls, onClick) {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = cls;
            b.textContent = text;
            b.addEventListener('click', (e) => {
                e.stopPropagation();
                onClick();
            });
            return b;
        }

        function syncSelectionFromHidden() {
            const val = hiddenInput.value;
            if (/^\d{4}-\d{2}-\d{2}$/.test(val)) {
                const [y, m, d] = val.split('-').map(Number);
                selYear = y;
                selMonth = m - 1;
                selDay = d;
                viewYear = y;
                viewMonth = m - 1;
                displayInput.value = `${pad2(d)}/${pad2(m)}/${y}`;
            } else {
                selYear = selMonth = selDay = null;
                displayInput.value = '';
            }
        }

        function setDate(y, m, d, emitChange = true) {
            selYear = y;
            selMonth = m;
            selDay = d;
            const iso = `${y}-${pad2(m + 1)}-${pad2(d)}`;
            hiddenInput.value = iso;
            displayInput.value = `${pad2(d)}/${pad2(m + 1)}/${y}`;
            if (emitChange) {
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function renderDay() {
            view = 'day';
            navLabel.textContent = `${monthNames[viewMonth]} ${viewYear}`;
            navLabel.className = 'text-xs font-bold text-gray-900 cursor-pointer hover:text-[#faa938] select-none';
            grid.innerHTML = '';

            const header = document.createElement('div');
            header.className = 'grid grid-cols-7 mb-1';
            dayNamesShort.forEach(d => {
                const span = document.createElement('span');
                span.className = 'text-center text-xs text-gray-400 py-1';
                span.textContent = d;
                header.appendChild(span);
            });
            grid.appendChild(header);

            const dayGrid = document.createElement('div');
            dayGrid.className = 'grid grid-cols-7 gap-y-1';
            const base = 'text-sm rounded-lg py-1 transition border cursor-pointer ';

            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const firstDay = new Date(viewYear, viewMonth, 1).getDay();
            const daysInPrev = new Date(viewYear, viewMonth, 0).getDate();

            for (let i = firstDay - 1; i >= 0; i--) {
                const d = daysInPrev - i;
                dayGrid.appendChild(makeBtn(d, base + 'border-transparent text-gray-300', () => {
                    let m = viewMonth - 1, y = viewYear;
                    if (m < 0) { m = 11; y--; }
                    setDate(y, m, d);
                    closePanel();
                }));
            }

            for (let d = 1; d <= daysInMonth; d++) {
                const isSelected = (selDay === d && selMonth === viewMonth && selYear === viewYear);
                const isToday = (d === now.getDate() && viewMonth === now.getMonth() && viewYear === now.getFullYear());
                const cls = isSelected
                    ? 'bg-[#faa938] text-white border-[#faa938] font-semibold'
                    : isToday
                        ? 'bg-[#faa938]/20 text-[#faa938] border-transparent font-semibold'
                        : 'border-transparent text-gray-700 hover:border-[#faa938] hover:text-[#faa938]';
                const _d = d;
                dayGrid.appendChild(makeBtn(_d, base + cls, () => {
                    setDate(viewYear, viewMonth, _d);
                    closePanel();
                }));
            }

            const total = firstDay + daysInMonth;
            const remaining = total % 7 === 0 ? 0 : 7 - (total % 7);
            for (let d = 1; d <= remaining; d++) {
                const _d = d;
                dayGrid.appendChild(makeBtn(_d, base + 'border-transparent text-gray-300', () => {
                    let m = viewMonth + 1, y = viewYear;
                    if (m > 11) { m = 0; y++; }
                    setDate(y, m, _d);
                    closePanel();
                }));
            }

            grid.appendChild(dayGrid);
        }

        function renderMonth() {
            view = 'month';
            navLabel.textContent = String(viewYear);
            navLabel.className = 'text-xs font-bold text-gray-900 cursor-pointer hover:text-[#faa938] select-none';
            grid.innerHTML = '';
            const g = document.createElement('div');
            g.className = 'grid grid-cols-3 gap-2';
            monthNames.forEach((name, m) => {
                const isSelected = (m === selMonth && viewYear === selYear);
                const isNow = (m === now.getMonth() && viewYear === now.getFullYear());
                const cls = isSelected
                    ? 'bg-[#faa938] text-white border-[#faa938]'
                    : isNow
                        ? 'border-[#faa938] text-[#faa938] bg-white'
                        : 'border-gray-200 text-gray-800 hover:border-[#faa938] hover:text-[#faa938]';
                g.appendChild(makeBtn(name.slice(0, 3), 'px-2 py-2 text-xs rounded-lg border transition cursor-pointer ' + cls, () => {
                    viewMonth = m;
                    renderDay();
                    positionFloatingPanel(displayInput, panel);
                }));
            });
            grid.appendChild(g);
        }

        function renderYear() {
            view = 'year';
            const start = Math.floor(viewYear / 12) * 12;
            navLabel.textContent = `${start} - ${start + 11}`;
            navLabel.className = 'text-xs font-bold text-gray-900 select-none';
            grid.innerHTML = '';
            const g = document.createElement('div');
            g.className = 'grid grid-cols-3 gap-2';
            for (let y = start; y < start + 12; y++) {
                const isSelected = (y === selYear);
                const isNow = (y === now.getFullYear());
                const cls = isSelected
                    ? 'bg-[#faa938] text-white border-[#faa938]'
                    : isNow
                        ? 'border-[#faa938] text-[#faa938] bg-white'
                        : 'border-gray-200 text-gray-800 hover:border-[#faa938] hover:text-[#faa938]';
                const _y = y;
                g.appendChild(makeBtn(_y, 'px-2 py-2 text-xs rounded-lg border transition cursor-pointer ' + cls, () => {
                    viewYear = _y;
                    renderMonth();
                    positionFloatingPanel(displayInput, panel);
                }));
            }
            grid.appendChild(g);
        }

        function openPanel() {
            document.querySelectorAll('.ajukan-time-panel-open').forEach(el => {
                el.classList.add('hidden');
                el.classList.remove('ajukan-time-panel-open');
            });
            if (selYear !== null && selMonth !== null) {
                viewYear = selYear;
                viewMonth = selMonth;
            } else {
                viewYear = now.getFullYear();
                viewMonth = now.getMonth();
            }
            renderDay();
            positionFloatingPanel(displayInput, panel);
            panel.classList.remove('hidden');
        }

        function closePanel() {
            panel.classList.add('hidden');
        }

        displayInput.addEventListener('click', (e) => {
            e.stopPropagation();
            openPanel();
        });
        displayInput.addEventListener('focus', () => openPanel());
        btnTrigger?.addEventListener('click', (e) => {
            e.stopPropagation();
            panel.classList.contains('hidden') ? openPanel() : closePanel();
        });

        // Auto-format ketikan manual hh/bb/tttt dan trigger kalender + change event
        displayInput.addEventListener('input', function () {
            const digits = this.value.replace(/\D/g, '').slice(0, 8);
            let formatted = digits;
            if (digits.length > 4) {
                formatted = `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
            } else if (digits.length > 2) {
                formatted = `${digits.slice(0, 2)}/${digits.slice(2)}`;
            }
            this.value = formatted;

            const iso = window.hhBbTtttToIso(formatted);
            if (iso) {
                const [y, m, d] = iso.split('-').map(Number);
                selYear = y;
                selMonth = m - 1;
                selDay = d;
                viewYear = y;
                viewMonth = m - 1;
                hiddenInput.value = iso;
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                renderDay();
                positionFloatingPanel(displayInput, panel);
                panel.classList.remove('hidden');
            }
        });

        navLabel?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (view === 'day') renderMonth();
            else if (view === 'month') renderYear();
            positionFloatingPanel(displayInput, panel);
        });

        btnPrev?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (view === 'day') {
                viewMonth--;
                if (viewMonth < 0) { viewMonth = 11; viewYear--; }
                renderDay();
            } else if (view === 'month') {
                viewYear--;
                renderMonth();
            } else {
                viewYear -= 12;
                renderYear();
            }
        });

        btnNext?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (view === 'day') {
                viewMonth++;
                if (viewMonth > 11) { viewMonth = 0; viewYear++; }
                renderDay();
            } else if (view === 'month') {
                viewYear++;
                renderMonth();
            } else {
                viewYear += 12;
                renderYear();
            }
        });

        btnToday?.addEventListener('click', (e) => {
            e.stopPropagation();
            setDate(now.getFullYear(), now.getMonth(), now.getDate());
            closePanel();
        });

        btnClose?.addEventListener('click', (e) => {
            e.stopPropagation();
            closePanel();
        });

        document.addEventListener('click', (e) => {
            if ((!wrap || !wrap.contains(e.target)) && !panel.contains(e.target)) {
                closePanel();
            }
        });

        window.addEventListener('resize', () => {
            if (!panel.classList.contains('hidden')) {
                positionFloatingPanel(displayInput, panel);
            }
        });

        return {
            clear: function () {
                hiddenInput.value = '';
                displayInput.value = '';
                selYear = selMonth = selDay = null;
                closePanel();
            },
            setIso: function (isoStr, emit = false) {
                hiddenInput.value = isoStr || '';
                syncSelectionFromHidden();
                if (emit && isoStr) {
                    hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            },
            close: closePanel
        };
    };

    window.initAjukanTimePicker = function (inputId, triggerBtnId) {
        const input = document.getElementById(inputId);
        const btnTrigger = document.getElementById(triggerBtnId);
        if (!input) return null;

        const wrap = input.closest('.relative');
        if (!wrap) return null;

        const panel = document.createElement('div');
        panel.className = 'hidden rounded-xl border border-gray-200 bg-white shadow-xl p-1.5 select-none';
        panel.style.width = '112px';

        const gridWrap = document.createElement('div');
        gridWrap.className = 'flex gap-1';

        const colHour = document.createElement('div');
        colHour.className = 'w-1/2 max-h-56 overflow-y-auto flex flex-col gap-0.5 pr-0.5';

        const colMin = document.createElement('div');
        colMin.className = 'w-1/2 max-h-56 overflow-y-auto flex flex-col gap-0.5 pl-0.5 border-l border-gray-100';

        gridWrap.appendChild(colHour);
        gridWrap.appendChild(colMin);
        panel.appendChild(gridWrap);

        // Portal ke document.body agar tidak pernah terpotong modal
        document.body.appendChild(panel);

        let selHour = null;
        let selMin = null;

        function buildColumns() {
            colHour.innerHTML = '';
            colMin.innerHTML = '';

            for (let h = 0; h < 24; h++) {
                const hh = pad2(h);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.val = hh;
                btn.textContent = hh;
                const active = selHour === hh;
                btn.className = 'w-full py-1.5 text-center text-xs font-medium rounded-md transition cursor-pointer ' +
                    (active ? 'bg-blue-600 text-white font-semibold' : 'text-gray-800 hover:bg-blue-50 hover:text-blue-700');
                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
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
                const active = selMin === mm;
                btn.className = 'w-full py-1.5 text-center text-xs font-medium rounded-md transition cursor-pointer ' +
                    (active ? 'bg-blue-600 text-white font-semibold' : 'text-gray-800 hover:bg-blue-50 hover:text-blue-700');
                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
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
            if (match) {
                selHour = match[1];
                selMin = match[2];
            } else {
                selHour = null;
                selMin = null;
            }
        }

        function applyTime(emitChange = true) {
            if (selHour !== null && selMin !== null) {
                input.value = `${selHour}:${selMin}`;
                buildColumns();
                scrollToSelected();
                if (emitChange) {
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        }

        function openPanel() {
            document.getElementById('ajukanDatePanel')?.classList.add('hidden');
            document.querySelectorAll('.ajukan-time-panel-open').forEach(el => {
                if (el !== panel) {
                    el.classList.add('hidden');
                    el.classList.remove('ajukan-time-panel-open');
                }
            });
            syncFromInput();
            buildColumns();
            positionFloatingPanel(input, panel);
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

        // Auto-format ketikan 24 jam (HH:MM)
        input.addEventListener('input', function () {
            const digits = this.value.replace(/\D/g, '').slice(0, 4);
            let formatted = digits;
            if (digits.length > 2) {
                formatted = `${digits.slice(0, 2)}:${digits.slice(2)}`;
            }
            this.value = formatted;

            if (/^([01]\d|2[0-3]):([0-5]\d)$/.test(formatted)) {
                syncFromInput();
                buildColumns();
                scrollToSelected();
                if (typeof window.hitungDurasi === 'function') window.hitungDurasi();
            }
        });

        input.addEventListener('blur', function () {
            const val = this.value.trim();
            if (val !== '' && !/^([01]\d|2[0-3]):([0-5]\d)$/.test(val)) {
                this.value = '';
                selHour = selMin = null;
                if (typeof window.hitungDurasi === 'function') window.hitungDurasi();
            }
        });

        document.addEventListener('click', (e) => {
            if (!wrap.contains(e.target) && !panel.contains(e.target)) {
                closePanel();
            }
        });

        window.addEventListener('resize', () => {
            if (!panel.classList.contains('hidden')) {
                positionFloatingPanel(input, panel);
            }
        });

        return {
            clear: function () {
                input.value = '';
                selHour = selMin = null;
                closePanel();
            },
            setTime: function (val, emit = false) {
                input.value = val || '';
                syncFromInput();
                if (emit && val) {
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            },
            close: closePanel
        };
    };
})();
</script>
