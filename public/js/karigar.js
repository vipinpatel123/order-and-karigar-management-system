(function () {
    'use strict';

    const cfg = window.KARIGAR_CONFIG || {};
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let activeTab = 'all';
    let currentPage = 1;
    let refreshSeq = 0;
    let refreshAbort = null;
    let itemRowSeq = 0;
    let onlineRowSeq = 0;
    let metalAdvSeq = 0;
    let mediaRecorder = null;
    let recordedChunks = [];
    let recordTimerInterval = null;
    let recordSeconds = 0;
    let recordedFiles = [];

    function notify(msg, type = 'success') {
        if (window.JU && typeof window.JU.toast === 'function') {
            window.JU.toast(msg, type);
        } else {
            alert(msg);
        }
    }

    function buildFilterParams(page = 1) {
        const params = new URLSearchParams();
        params.set('tab', activeTab);
        params.set('page', String(page));
        const perPage = document.getElementById('kjPerPageSelect')?.value || '10';
        params.set('per_page', perPage);
        const search = document.getElementById('kjFilterSearch')?.value?.trim() || '';
        const karigarId = document.getElementById('kjFilterKarigar')?.value || '';
        const status = document.getElementById('kjFilterStatus')?.value || 'all';
        const fromDate = document.getElementById('kjFilterFromDate')?.value || '';
        const toDate = document.getElementById('kjFilterToDate')?.value || '';
        if (search) params.set('search', search);
        if (karigarId) params.set('karigar_id', karigarId);
        if (status && status !== 'all') params.set('status', status);
        if (fromDate) params.set('from_date', fromDate);
        if (toDate) params.set('to_date', toDate);
        return params;
    }

    function syncExportLinks() {
        const params = buildFilterParams(1);
        const pdfBtn = document.getElementById('kjExportPdfBtn');
        const xlsBtn = document.getElementById('kjExportExcelBtn');
        if (pdfBtn) pdfBtn.href = `${cfg.routes.exportPdf}?${params.toString()}`;
        if (xlsBtn) xlsBtn.href = `${cfg.routes.exportXlsx}?${params.toString()}`;
    }

    async function refreshKarigarDashboard(page = currentPage) {
        currentPage = page;
        const mySeq = ++refreshSeq;
        if (refreshAbort) refreshAbort.abort();
        refreshAbort = new AbortController();

        const params = buildFilterParams(page);
        syncExportLinks();

        const loadingEl = document.getElementById('kjTableLoading');
        const errEl = document.getElementById('kjTableError');
        if (loadingEl) loadingEl.classList.remove('d-none');
        if (errEl) errEl.classList.add('d-none');

        try {
            const res = await fetch(`${cfg.routes.data}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: refreshAbort.signal,
            });
            const json = await res.json();
            if (mySeq !== refreshSeq) return;
            if (!res.ok || !json.success) {
                throw new Error(json.message || 'Failed to load work jobs.');
            }

            const d = json.data;
            document.getElementById('kjTableBody').innerHTML = d.table_html;
            const cardsBody = document.getElementById('kjCardsBody');
            if (cardsBody && d.cards_html) cardsBody.innerHTML = d.cards_html;
            document.getElementById('kjPaginationWrap').innerHTML = d.pagination_html;

            const badgeEl = document.getElementById('kjTableTotalBadge');
            if (badgeEl) badgeEl.textContent = d.total ?? 0;

            if (d.summary) {
                const s = d.summary;
                const elTotal = document.getElementById('kjSumTotalJobs');
                const elOC = document.getElementById('kjSumOpenClosed');
                const elIssPcs = document.getElementById('kjSumIssuedPcs');
                const elRecPend = document.getElementById('kjSumRecPend');
                const elIssCd = document.getElementById('kjSumIssuedCd');
                const elPendCd = document.getElementById('kjSumPendingCd');
                if (elTotal) elTotal.textContent = s.total_jobs;
                if (elOC) elOC.textContent = `Open: ${s.open_jobs} | Closed: ${s.closed_jobs}`;
                if (elIssPcs) elIssPcs.textContent = s.issued_pcs;
                if (elRecPend) elRecPend.innerHTML = `Issued: ${s.issued_pcs} | Rec: ${s.received_pcs} | <span class="text-danger fw-semibold">Pend: ${s.pending_pcs}</span>`;
                if (elIssCd) elIssCd.textContent = `${Number(s.issued_cd_gold || 0).toFixed(3)} g`;
                if (elPendCd) elPendCd.textContent = `${Number(s.open_pending_cd_gold || 0).toFixed(3)} g`;
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error('Karigar dashboard refresh failed:', err);
                if (errEl) {
                    errEl.textContent = err.message || 'Unable to load work jobs.';
                    errEl.classList.remove('d-none');
                }
            }
        } finally {
            if (mySeq === refreshSeq && loadingEl) {
                loadingEl.classList.add('d-none');
            }
        }
    }

    function setActiveTab(tab) {
        activeTab = tab;
        document.querySelectorAll('.kj-tab-btn').forEach(btn => {
            const isMatch = btn.dataset.tab === tab;
            btn.classList.toggle('btn-erp-primary', isMatch);
            btn.classList.toggle('text-white', isMatch);
            btn.classList.toggle('btn-light', !isMatch);
            btn.classList.toggle('border', !isMatch);
            btn.classList.toggle('text-dark', !isMatch);
        });
        refreshKarigarDashboard(1);
    }

    // Input enforcement for phone (10 digits) and percentage (0-100)
    document.addEventListener('input', (e) => {
        if (e.target.classList.contains('ju-phone-input')) {
            const clean = e.target.value.replace(/\D/g, '').slice(0, 10);
            if (e.target.value !== clean) e.target.value = clean;
            const valid = clean === '' || /^[6-9][0-9]{9}$/.test(clean);
            e.target.classList.toggle('is-invalid', clean.length > 0 && !valid);
        }
        if (e.target.classList.contains('ju-pct-input')) {
            const val = parseFloat(e.target.value);
            if (!isNaN(val) && val > 100) {
                e.target.value = '100';
                notify('Purity / percentage cannot exceed 100%.', 'warning');
            } else if (!isNaN(val) && val < 0) {
                e.target.value = '0';
            }
        }
    });

    // Summary card & tab clicks
    document.addEventListener('click', (e) => {
        const card = e.target.closest('.kj-summary-card');
        if (card) return setActiveTab(card.dataset.tab);

        const tabBtn = e.target.closest('.kj-tab-btn');
        if (tabBtn) return setActiveTab(tabBtn.dataset.tab);

        const pageLink = e.target.closest('#kjPaginationWrap a.page-link');
        if (pageLink) {
            e.preventDefault();
            const url = new URL(pageLink.href);
            refreshKarigarDashboard(parseInt(url.searchParams.get('page') || '1', 10));
        }
    });

    document.addEventListener('change', (e) => {
        if (e.target.id === 'kjPerPageSelect') {
            refreshKarigarDashboard(1);
        }
        if (e.target.id === 'kjSelectAllRows') {
            document.querySelectorAll('.kj-row-check').forEach(cb => { cb.checked = e.target.checked; });
        }
    });

    document.getElementById('kjViewTableBtn')?.addEventListener('click', () => {
        document.getElementById('kjTableViewWrap').classList.remove('d-none');
        document.getElementById('kjCardViewWrap').classList.add('d-none');
        document.getElementById('kjViewTableBtn').style.cssText = 'background:#FFF4EB;color:#FF7900;';
        document.getElementById('kjViewCardBtn').style.cssText = 'background:#fff;color:#64748B;';
    });

    document.getElementById('kjViewCardBtn')?.addEventListener('click', () => {
        document.getElementById('kjTableViewWrap').classList.add('d-none');
        document.getElementById('kjCardViewWrap').classList.remove('d-none');
        document.getElementById('kjViewCardBtn').style.cssText = 'background:#FFF4EB;color:#FF7900;';
        document.getElementById('kjViewTableBtn').style.cssText = 'background:#fff;color:#64748B;';
    });

    // Filter form
    document.getElementById('kjFilterForm')?.addEventListener('submit', (e) => {
        e.preventDefault();
        refreshKarigarDashboard(1);
    });

    document.getElementById('kjResetFiltersBtn')?.addEventListener('click', () => {
        document.getElementById('kjFilterForm').reset();
        document.getElementById('kjFilterSearch').value = '';
        setActiveTab('all');
    });

    // Add Karigar Form
    let isSavingKarigar = false;
    document.getElementById('addKarigarForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (isSavingKarigar) return;
        const form = e.target;
        const alertBox = document.getElementById('addKarigarAlert');
        const saveBtn = document.getElementById('saveKarigarBtn');
        alertBox.classList.add('d-none');

        const nameInp = document.getElementById('akNameInput');
        const phoneInp = document.getElementById('akPhoneInput');
        const altPhoneInp = document.getElementById('akAltPhoneInput');
        const nameVal = (nameInp?.value || '').trim();
        const phoneVal = (phoneInp?.value || '').trim();
        const altVal = (altPhoneInp?.value || '').trim();

        let hasErr = false;
        if (!nameVal) {
            nameInp?.classList.add('is-invalid');
            hasErr = true;
        } else {
            nameInp?.classList.remove('is-invalid');
        }
        if (!/^[6-9][0-9]{9}$/.test(phoneVal)) {
            phoneInp?.classList.add('is-invalid');
            hasErr = true;
        } else {
            phoneInp?.classList.remove('is-invalid');
        }
        if (altVal !== '' && !/^[6-9][0-9]{9}$/.test(altVal)) {
            altPhoneInp?.classList.add('is-invalid');
            hasErr = true;
        } else {
            altPhoneInp?.classList.remove('is-invalid');
        }
        if (hasErr) return;

        isSavingKarigar = true;
        if (saveBtn) saveBtn.disabled = true;

        const fd = new FormData(form);
        try {
            const res = await fetch(cfg.routes.storeKarigar, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd,
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                const errs = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Validation failed.');
                alertBox.innerHTML = errs;
                alertBox.classList.remove('d-none');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('addKarigarModal'))?.hide();
            form.reset();
            [nameInp, phoneInp, altPhoneInp].forEach(el => el?.classList.remove('is-invalid'));
            if (json.data?.next_karigar_code) {
                const codeEl = document.getElementById('akKarigarCode');
                if (codeEl) codeEl.value = json.data.next_karigar_code;
            }
            notify(json.message || 'Karigar saved.');

            const k = json.data.karigar;
            ['kjFilterKarigar', 'ledgerKarigarSelect', 'kaKarigarSelect', 'krKarigarSelect', 'avKarigarSelect'].forEach(selId => {
                const sel = document.getElementById(selId);
                if (sel && !sel.querySelector(`option[value="${k.id}"]`)) {
                    sel.add(new Option(k.name, k.id));
                }
            });
        } catch (err) {
            alertBox.textContent = 'Network error while saving Karigar.';
            alertBox.classList.remove('d-none');
        } finally {
            isSavingKarigar = false;
            if (saveBtn) saveBtn.disabled = false;
        }
    });

    // Karigar Search Autocomplete in Direct Job Modal
    let searchTimer = null;
    const karigarSearchInput = document.getElementById('djKarigarSearch');
    const karigarDropdown = document.getElementById('djKarigarDropdown');

    karigarSearchInput?.addEventListener('input', () => {
        document.getElementById('djKarigarId').value = '';
        clearTimeout(searchTimer);
        const q = karigarSearchInput.value.trim();
        searchTimer = setTimeout(async () => {
            try {
                const res = await fetch(`${cfg.routes.searchKarigars}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const json = await res.json();
                const list = json.data?.karigars || [];
                let html = '';
                list.forEach(k => {
                    html += `<button type="button" class="list-group-item list-group-item-action dj-pick-karigar" data-k='${JSON.stringify(k).replace(/'/g, '&#39;')}'>
                        <div class="fw-semibold">${k.name}</div>
                        <div class="small text-muted">${k.phone}${k.specialty ? ' · ' + k.specialty : ''}</div>
                    </button>`;
                });
                if (q.length > 0) {
                    html += `<button type="button" class="list-group-item list-group-item-action text-warning fw-semibold dj-new-karigar" data-name="${q.replace(/"/g, '&quot;')}">
                        + Add "${q}" (New Karigar · enter mobile)
                    </button>`;
                }
                karigarDropdown.innerHTML = html;
                karigarDropdown.classList.toggle('d-none', html === '');
            } catch (_) {}
        }, 220);
    });

    document.addEventListener('click', (e) => {
        const pick = e.target.closest('.dj-pick-karigar');
        if (pick) {
            const k = JSON.parse(pick.dataset.k);
            document.getElementById('djKarigarId').value = k.id;
            document.getElementById('djKarigarSearch').value = k.name;
            document.getElementById('djKarigarPhone').value = k.phone || '';
            document.getElementById('djKarigarBalanceBox').textContent = `Gold: ${Number(k.gold_balance || 0).toFixed(3)}g · Silver: ${Number(k.silver_balance || 0).toFixed(3)}g`;
            karigarDropdown.classList.add('d-none');
            return;
        }
        const addNew = e.target.closest('.dj-new-karigar');
        if (addNew) {
            document.getElementById('djKarigarId').value = '';
            document.getElementById('djKarigarSearch').value = addNew.dataset.name;
            document.getElementById('djKarigarPhone').value = '';
            document.getElementById('djKarigarPhone').focus();
            document.getElementById('djKarigarBalanceBox').textContent = 'New Karigar';
            karigarDropdown.classList.add('d-none');
            return;
        }
        if (!e.target.closest('#djKarigarSearch') && !e.target.closest('#djKarigarDropdown')) {
            karigarDropdown?.classList.add('d-none');
        }
    });

    // Item Row Builder
    function buildItemRow(data = {}) {
        const idx = itemRowSeq++;
        const metal = data.metal || 'Gold';
        const isSilver = metal === 'Silver';
        const carats = Object.keys((cfg.metalMasters?.Gold?.carats) || { '22K': 91.67, '24K': 100, '18K': 75 });
        const caratOpts = carats.map(c => `<option value="${c}" ${(data.carat || '22K') === c ? 'selected' : ''}>${c}</option>`).join('');
        const types = (cfg.jewelleryTypes?.[metal] || ['Ring', 'Chain', 'Necklace', 'Bangle', 'Custom']);
        const typeOpts = types.map(t => `<option value="${t}" ${data.jewellery_type === t ? 'selected' : ''}>${t}</option>`).join('');

        const div = document.createElement('div');
        div.className = 'dj-item-row border rounded-3 p-3 mb-2 bg-light position-relative';
        div.dataset.idx = idx;
        div.innerHTML = `
            <input type="hidden" name="items[${idx}][id]" value="${data.id || ''}">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold small text-dark">Item #${idx + 1}</span>
                <button type="button" class="btn btn-xs btn-outline-danger dj-remove-item"><i class="bi bi-trash"></i> Remove</button>
            </div>
            <div class="row g-2">
                <div class="col-md-2">
                    <label class="form-label small mb-0">Metal *</label>
                    <select name="items[${idx}][metal]" class="form-select form-select-sm dj-metal-sel">
                        <option value="Gold" ${metal === 'Gold' ? 'selected' : ''}>Gold</option>
                        <option value="Silver" ${metal === 'Silver' ? 'selected' : ''}>Silver</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Carat</label>
                    <select name="items[${idx}][carat]" class="form-select form-select-sm dj-carat-sel" ${isSilver ? 'disabled' : ''}>
                        ${caratOpts}
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-0">Item Name *</label>
                    <input type="text" name="items[${idx}][item_name]" class="form-control form-control-sm" value="${data.item_name || ''}" placeholder="e.g. Rope Chain" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Pcs *</label>
                    <input type="number" min="1" step="1" name="items[${idx}][qty]" class="form-control form-control-sm dj-qty dj-recalc" value="${data.qty ?? 1}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Gross Wt (g) *</label>
                    <input type="number" step="0.001" min="0.001" name="items[${idx}][gross_wt]" class="form-control form-control-sm dj-gross dj-recalc" value="${data.gross_wt ?? ''}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Less Wt (g)</label>
                    <input type="number" step="0.001" min="0" name="items[${idx}][less_wt]" class="form-control form-control-sm dj-less dj-recalc" value="${data.less_wt ?? 0}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Stone Wt (g)</label>
                    <input type="number" step="0.001" min="0" name="items[${idx}][stone_wt]" class="form-control form-control-sm dj-stone dj-recalc" value="${data.stone_wt ?? 0}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Net Wt (g)</label>
                    <input type="text" class="form-control form-control-sm bg-white fw-bold dj-net" value="0.000" readonly>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Tunch / Purity % *</label>
                    <input type="number" step="0.01" min="0" max="100" name="items[${idx}][purity_pct]" class="form-control form-control-sm ju-pct-input dj-purity-pct dj-recalc" value="${data.purity_pct ?? (isSilver ? 99.9 : 91.67)}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Wastage %</label>
                    <input type="number" step="0.01" min="0" max="100" name="items[${idx}][wastage_pct]" class="form-control form-control-sm ju-pct-input dj-wastage dj-recalc" value="${data.wastage_pct ?? 0}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Fine Wt (g)</label>
                    <input type="text" class="form-control form-control-sm bg-white fw-bold text-primary dj-fine" value="0.000" readonly>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">CD Purity %</label>
                    <select name="items[${idx}][cd_purity]" class="form-select form-select-sm dj-cd-purity dj-recalc">
                        <option value="99.50" ${Number(data.cd_purity || 99.5) === 99.5 ? 'selected' : ''}>99.50%</option>
                        <option value="99.90" ${Number(data.cd_purity) === 99.9 ? 'selected' : ''}>99.90%</option>
                        <option value="99.99" ${Number(data.cd_purity) === 99.99 ? 'selected' : ''}>99.99%</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">CD Wt (g)</label>
                    <input type="text" class="form-control form-control-sm bg-white fw-bold text-warning dj-cd-wt" value="0.000" readonly>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Rate (&#8377;/g)</label>
                    <input type="number" step="0.01" min="0" name="items[${idx}][metal_rate]" class="form-control form-control-sm dj-rate dj-recalc" value="${data.metal_rate ?? 0}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Making (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="items[${idx}][making_charges]" class="form-control form-control-sm dj-making dj-recalc" value="${data.making_charges ?? 0}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Making Unit</label>
                    <select name="items[${idx}][making_unit]" class="form-select form-select-sm dj-making-unit dj-recalc">
                        <option value="per_gram" ${data.making_unit === 'per_gram' ? 'selected' : ''}>Per Gram</option>
                        <option value="per_piece" ${data.making_unit === 'per_piece' ? 'selected' : ''}>Per Piece</option>
                        <option value="fixed" ${data.making_unit === 'fixed' ? 'selected' : ''}>Fixed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Labour (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="items[${idx}][labour_charges]" class="form-control form-control-sm dj-labour dj-recalc" value="${data.labour_charges ?? 0}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Item Total (&#8377;)</label>
                    <input type="text" class="form-control form-control-sm bg-white fw-bold text-dark dj-item-total" value="0.00" readonly>
                </div>
            </div>
        `;
        return div;
    }

    function recalcJobTotals() {
        let totalEst = 0;
        const rows = document.querySelectorAll('.dj-item-row');
        rows.forEach(row => {
            const qty = Math.max(1, parseInt(row.querySelector('.dj-qty')?.value || '1', 10));
            const gross = Math.max(0, parseFloat(row.querySelector('.dj-gross')?.value || '0'));
            const less = Math.max(0, parseFloat(row.querySelector('.dj-less')?.value || '0'));
            const stone = Math.max(0, parseFloat(row.querySelector('.dj-stone')?.value || '0'));
            const net = Math.max(0, gross - less - stone);
            const purity = Math.min(100, Math.max(0, parseFloat(row.querySelector('.dj-purity-pct')?.value || '0')));
            const fine = net * (purity / 100);
            const cdPurity = Math.min(100, Math.max(1, parseFloat(row.querySelector('.dj-cd-purity')?.value || '99.5')));
            const cdWt = (fine * 100) / cdPurity;
            const rate = Math.max(0, parseFloat(row.querySelector('.dj-rate')?.value || '0'));
            const making = Math.max(0, parseFloat(row.querySelector('.dj-making')?.value || '0'));
            const unit = row.querySelector('.dj-making-unit')?.value || 'per_gram';
            const labour = Math.max(0, parseFloat(row.querySelector('.dj-labour')?.value || '0'));

            const makingTot = unit === 'per_gram' ? making * net : (unit === 'per_piece' ? making * qty : making);
            const itemTot = (net * rate) + makingTot + labour;

            row.querySelector('.dj-net').value = net.toFixed(3);
            row.querySelector('.dj-fine').value = fine.toFixed(3);
            const cdEl = row.querySelector('.dj-cd-wt');
            if (cdEl) cdEl.value = cdWt.toFixed(3);
            row.querySelector('.dj-item-total').value = itemTot.toFixed(2);
            totalEst += itemTot;
        });

        const other = Math.max(0, parseFloat(document.getElementById('djOtherCharges')?.value || '0'));
        const grandTotal = totalEst + other;
        document.getElementById('djTotalEstimated').value = grandTotal.toFixed(2);
        document.getElementById('djItemsSummaryBadge').textContent = `${rows.length} Item${rows.length === 1 ? '' : 's'}`;

        const cashAdv = Math.max(0, parseFloat(document.getElementById('djCashAdvance')?.value || '0'));
        let onlineAdv = 0;
        document.querySelectorAll('.dj-online-amt').forEach(inp => {
            onlineAdv += Math.max(0, parseFloat(inp.value || '0'));
        });
        let metalAdvVal = 0;
        document.querySelectorAll('.dj-metal-adv-row').forEach(row => {
            const net = Math.max(0, parseFloat(row.querySelector('.dj-ma-net')?.value || '0'));
            const tunch = Math.min(100, Math.max(0, parseFloat(row.querySelector('.dj-ma-tunch')?.value || '0')));
            const rate = Math.max(0, parseFloat(row.querySelector('.dj-ma-rate')?.value || '0'));
            const fine = net * (tunch / 100);
            const amt = fine * rate;
            row.querySelector('.dj-ma-fine').value = fine.toFixed(3);
            row.querySelector('.dj-ma-amt').value = amt.toFixed(2);
            metalAdvVal += amt;
        });

        const paid = cashAdv + onlineAdv + metalAdvVal;
        document.getElementById('djTotalPaid').value = paid.toFixed(2);
        document.getElementById('djPaySummaryBadge').textContent = `Total: ₹${grandTotal.toFixed(2)}`;
    }

    document.addEventListener('input', (e) => {
        if (e.target.classList.contains('dj-recalc')) recalcJobTotals();
    });

    document.addEventListener('change', (e) => {
        if (e.target.classList.contains('dj-metal-sel')) {
            const row = e.target.closest('.dj-item-row');
            const metal = e.target.value;
            const caratSel = row.querySelector('.dj-carat-sel');
            const purityInp = row.querySelector('.dj-purity-pct');
            if (metal === 'Silver') {
                caratSel.disabled = true;
                purityInp.value = '99.90';
            } else {
                caratSel.disabled = false;
                purityInp.value = cfg.metalMasters?.Gold?.carats?.[caratSel.value] || '91.67';
            }
            recalcJobTotals();
        }
        if (e.target.classList.contains('dj-carat-sel')) {
            const row = e.target.closest('.dj-item-row');
            const pct = cfg.metalMasters?.Gold?.carats?.[e.target.value];
            if (pct) row.querySelector('.dj-purity-pct').value = pct;
            recalcJobTotals();
        }
    });

    document.getElementById('djAddItemBtn')?.addEventListener('click', () => {
        document.getElementById('djItemsContainer').appendChild(buildItemRow());
        recalcJobTotals();
    });

    document.addEventListener('click', (e) => {
        if (e.target.closest('.dj-remove-item')) {
            const rows = document.querySelectorAll('.dj-item-row');
            if (rows.length <= 1) return notify('At least one jewellery item is required.', 'warning');
            e.target.closest('.dj-item-row').remove();
            recalcJobTotals();
        }
        if (e.target.closest('.dj-remove-online')) {
            e.target.closest('.dj-online-row').remove();
            recalcJobTotals();
        }
        if (e.target.closest('.dj-remove-ma')) {
            e.target.closest('.dj-metal-adv-row').remove();
            recalcJobTotals();
        }
    });

    document.getElementById('djAddOnlineBtn')?.addEventListener('click', () => {
        const idx = onlineRowSeq++;
        const bankOpts = (cfg.bankAccounts || []).map(b => `<option value="${b.id}" data-name="${b.bank_name}">${b.bank_name}</option>`).join('');
        const div = document.createElement('div');
        div.className = 'row g-2 mb-2 dj-online-row align-items-center';
        div.innerHTML = `
            <div class="col-md-4">
                <select name="online_advances[${idx}][bank_account_id]" class="form-select form-select-sm">
                    <option value="">Select Bank</option>${bankOpts}
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="online_advances[${idx}][reference_no]" class="form-control form-control-sm" placeholder="UTR / Ref No">
            </div>
            <div class="col-md-3">
                <input type="number" step="0.01" min="0" name="online_advances[${idx}][amount]" class="form-control form-control-sm dj-online-amt dj-recalc" placeholder="Amount">
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-xs btn-outline-danger dj-remove-online"><i class="bi bi-x"></i></button>
            </div>
        `;
        document.getElementById('djOnlineContainer').appendChild(div);
    });

    document.getElementById('djAddMetalAdvBtn')?.addEventListener('click', () => {
        const idx = metalAdvSeq++;
        const div = document.createElement('div');
        div.className = 'row g-2 mb-2 p-2 rounded border bg-light dj-metal-adv-row align-items-end';
        div.innerHTML = `
            <div class="col-md-2">
                <label class="form-label small mb-0">Metal</label>
                <select name="metal_advances[${idx}][metal]" class="form-select form-select-sm">
                    <option value="Gold">Gold</option>
                    <option value="Silver">Silver</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-0">Type</label>
                <select name="metal_advances[${idx}][metal_type]" class="form-select form-select-sm">
                    <option value="Kacha">Kacha</option>
                    <option value="Pakka">Pakka</option>
                    <option value="Jewellery">Jewellery</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-0">Gross (g)</label>
                <input type="number" step="0.001" min="0.001" name="metal_advances[${idx}][gross_wt]" class="form-control form-control-sm dj-recalc" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-0">Net (g)</label>
                <input type="number" step="0.001" min="0.001" name="metal_advances[${idx}][net_wt]" class="form-control form-control-sm dj-ma-net dj-recalc" required>
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-0">Tunch %</label>
                <input type="number" step="0.01" min="0" max="100" name="metal_advances[${idx}][tunch_pct]" class="form-control form-control-sm ju-pct-input dj-ma-tunch dj-recalc" value="99.5" required>
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-0">Fine (g)</label>
                <input type="text" class="form-control form-control-sm bg-white dj-ma-fine" value="0.000" readonly>
            </div>
            <div class="col-md-1">
                <label class="form-label small mb-0">Rate</label>
                <input type="number" step="0.01" min="0" name="metal_advances[${idx}][rate_per_gm]" class="form-control form-control-sm dj-ma-rate dj-recalc" value="0">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <input type="text" class="form-control form-control-sm bg-white dj-ma-amt" value="0" readonly title="Amount">
                <button type="button" class="btn btn-xs btn-outline-danger dj-remove-ma"><i class="bi bi-x"></i></button>
            </div>
        `;
        document.getElementById('djMetalAdvContainer').appendChild(div);
    });

    // Urgent toggle
    document.getElementById('djUrgentToggleBtn')?.addEventListener('click', () => {
        const inp = document.getElementById('djIsUrgentInput');
        const next = inp.value === '1' ? '0' : '1';
        inp.value = next;
        document.getElementById('djUrgentLabel').textContent = next === '1' ? 'ON' : 'OFF';
        document.getElementById('djUrgentToggleBtn').classList.toggle('btn-danger', next === '1');
        document.getElementById('djUrgentToggleBtn').classList.toggle('text-white', next === '1');
        document.getElementById('djUrgentToggleBtn').classList.toggle('btn-outline-danger', next !== '1');
    });

    // Image previews
    document.getElementById('djImageInput')?.addEventListener('change', (e) => {
        const wrap = document.getElementById('djImagePreviewList');
        wrap.innerHTML = '';
        Array.from(e.target.files || []).forEach(file => {
            if (file.size > 5 * 1024 * 1024) {
                notify(`${file.name} exceeds 5MB limit.`, 'danger');
                return;
            }
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.className = 'rounded border';
            img.style.cssText = 'width:58px;height:58px;object-fit:cover;';
            wrap.appendChild(img);
        });
    });

    // Voice recording
    document.getElementById('djStartRecordBtn')?.addEventListener('click', async () => {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            recordedChunks = [];
            mediaRecorder = new MediaRecorder(stream);
            mediaRecorder.ondataavailable = (ev) => { if (ev.data.size > 0) recordedChunks.push(ev.data); };
            mediaRecorder.onstop = () => {
                const blob = new Blob(recordedChunks, { type: 'audio/webm' });
                const file = new File([blob], `voice-${Date.now()}.webm`, { type: 'audio/webm' });
                recordedFiles.push(file);
                const audio = document.createElement('audio');
                audio.controls = true;
                audio.src = URL.createObjectURL(blob);
                audio.className = 'w-100';
                document.getElementById('djVoicePreviewList').appendChild(audio);
                stream.getTracks().forEach(t => t.stop());
            };
            mediaRecorder.start();
            recordSeconds = 0;
            document.getElementById('djStartRecordBtn').classList.add('d-none');
            document.getElementById('djStopRecordBtn').classList.remove('d-none');
            recordTimerInterval = setInterval(() => {
                recordSeconds++;
                const mm = String(Math.floor(recordSeconds / 60)).padStart(2, '0');
                const ss = String(recordSeconds % 60).padStart(2, '0');
                document.getElementById('djRecordTimer').textContent = `${mm}:${ss}`;
            }, 1000);
        } catch (err) {
            notify('Microphone permission denied or unavailable.', 'danger');
        }
    });

    document.getElementById('djStopRecordBtn')?.addEventListener('click', () => {
        clearInterval(recordTimerInterval);
        if (mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop();
        document.getElementById('djStartRecordBtn').classList.remove('d-none');
        document.getElementById('djStopRecordBtn').classList.add('d-none');
    });

    // Open New Direct Job Modal
    function resetDirectJobModal() {
        document.getElementById('directJobForm').reset();
        document.getElementById('djJobId').value = '';
        document.getElementById('djKarigarId').value = '';
        document.getElementById('djJobNo').value = cfg.nextJobNo;
        document.getElementById('djModalTitle').textContent = 'Direct Assign Karigar';
        document.getElementById('djFormErrors').classList.add('d-none');
        document.getElementById('djItemsContainer').innerHTML = '';
        document.getElementById('djOnlineContainer').innerHTML = '';
        document.getElementById('djMetalAdvContainer').innerHTML = '';
        document.getElementById('djImagePreviewList').innerHTML = '';
        document.getElementById('djVoicePreviewList').innerHTML = '';
        recordedFiles = [];
        itemRowSeq = 0;
        document.getElementById('djItemsContainer').appendChild(buildItemRow());
        recalcJobTotals();
    }

    document.getElementById('kjOpenAssignBtn')?.addEventListener('click', () => {
        resetDirectJobModal();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('directJobModal')).show();
    });

    // Submit Direct Job (Create or Update)
    document.getElementById('directJobForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('djFormErrors');
        errBox.classList.add('d-none');

        const form = e.target;
        const fd = new FormData(form);
        recordedFiles.forEach(f => fd.append('voices[]', f));

        const jobId = document.getElementById('djJobId').value;
        const url = jobId ? `${cfg.routes.baseUrl}/jobs/${jobId}` : cfg.routes.storeJob;
        if (jobId) fd.append('_method', 'PUT');

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd,
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                const errs = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Validation failed.');
                errBox.innerHTML = errs;
                errBox.classList.remove('d-none');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('directJobModal'))?.hide();
            notify(json.message || 'Karigar Job saved.');
            await refreshKarigarDashboard(1);
        } catch (err) {
            errBox.textContent = 'Network error saving Karigar Job.';
            errBox.classList.remove('d-none');
        }
    });

    // Row Actions (View, Edit, Receive, Ledger, Delete)
    function closeRowActionDropdowns() {
        document.querySelectorAll('.erp-action-dropdown.show').forEach(m => {
            m.classList.remove('show');
            m.closest('.ju-row-action-dropdown')?.querySelector('.erp-three-dot-btn')?.setAttribute('aria-expanded', 'false');
        });
    }

    let pendingDeleteJobId = null;

    document.addEventListener('click', async (e) => {
        const viewBtn = e.target.closest('.kj-action-view, .kj-action-view-items');
        if (viewBtn) {
            closeRowActionDropdowns();
            const jobId = viewBtn.dataset.jobId;
            const res = await fetch(`${cfg.routes.baseUrl}/jobs/${jobId}`, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const job = json.data?.job;
            if (!job) return;
            document.getElementById('viewJobPrintBtn').href = `${cfg.routes.baseUrl}/jobs/${job.id}/print`;
            const itemsHtml = (job.items || []).map(it => `<tr>
                <td>${it.item_name}</td>
                <td>${it.metal} ${it.carat || ''} (${Number(it.purity_pct).toFixed(2)}%)</td>
                <td class="text-end">${it.qty} / Rcv: ${it.received_qty} / Pur: ${it.purchased_qty} / Sold: ${it.sold_qty}</td>
                <td class="text-end">${Number(it.gross_wt).toFixed(3)} g</td>
                <td class="text-end">${Number(it.net_wt).toFixed(3)} g</td>
                <td class="text-end">${Number(it.fine_wt).toFixed(3)} g</td>
                <td class="text-end">&#8377;${Number(it.item_total).toFixed(2)}</td>
            </tr>`).join('');
            const imgsHtml = (job.attachments || []).filter(a => a.attachment_type === 'image')
                .map(a => `<a href="${a.url}" target="_blank"><img src="${a.url}" class="rounded border" style="width:72px;height:72px;object-fit:cover;"></a>`).join('');
            const voicesHtml = (job.attachments || []).filter(a => a.attachment_type === 'voice')
                .map(a => `<audio controls src="${a.url}" class="w-100 mb-1"></audio>`).join('');

            document.getElementById('viewJobBody').innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0">${job.job_no} ${job.is_urgent ? '<span class="badge bg-danger ms-1">URGENT</span>' : ''}</h5>
                        <div class="small text-muted">Karigar: <strong>${job.karigar?.name || '—'}</strong> (${job.karigar?.phone || '—'})</div>
                    </div>
                    <div class="text-end small">
                        <div>Issue: <strong>${job.issue_date?.slice(0,10) || '—'}</strong></div>
                        <div>Expected: <strong>${job.expected_completion_date?.slice(0,10) || '—'}</strong></div>
                    </div>
                </div>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light"><tr><th>Item</th><th>Metal / Purity</th><th class="text-end">Qty</th><th class="text-end">Gross</th><th class="text-end">Net</th><th class="text-end">Fine</th><th class="text-end">Total</th></tr></thead>
                        <tbody>${itemsHtml}</tbody>
                    </table>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded border bg-light small">
                            <div><strong>Total Estimated:</strong> &#8377;${Number(job.total_amount).toFixed(2)}</div>
                            <div><strong>Cash Advance:</strong> &#8377;${Number(job.cash_advance).toFixed(2)} &middot; <strong>Online:</strong> &#8377;${Number(job.online_advance).toFixed(2)}</div>
                            <div><strong>Gold Adv:</strong> ${Number(job.gold_advance_gm).toFixed(3)} g &middot; <strong>Silver Adv:</strong> ${Number(job.silver_advance_gm).toFixed(3)} g</div>
                            <div class="mt-1"><strong>Remarks:</strong> ${job.remarks || '—'}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        ${imgsHtml ? `<div class="d-flex flex-wrap gap-2 mb-2">${imgsHtml}</div>` : ''}
                        ${voicesHtml}
                    </div>
                </div>
            `;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('viewJobModal')).show();
        }

        const editBtn = e.target.closest('.kj-action-edit');
        if (editBtn) {
            closeRowActionDropdowns();
            const res = await fetch(`${cfg.routes.baseUrl}/jobs/${editBtn.dataset.jobId}`, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const job = json.data?.job;
            if (!job) return;
            resetDirectJobModal();
            document.getElementById('djJobId').value = job.id;
            document.getElementById('djJobNo').value = job.job_no;
            document.getElementById('djModalTitle').textContent = `Edit Karigar Job (${job.job_no})`;
            document.getElementById('djIssueDate').value = job.issue_date?.slice(0, 10) || '';
            document.getElementById('djExpectedDate').value = job.expected_completion_date?.slice(0, 10) || '';
            document.getElementById('djKarigarId').value = job.karigar_id || '';
            document.getElementById('djKarigarSearch').value = job.karigar?.name || '';
            document.getElementById('djKarigarPhone').value = job.karigar?.phone || '';
            document.getElementById('djRemarks').value = job.remarks || '';
            document.getElementById('djOtherCharges').value = job.other_charges || 0;
            document.getElementById('djCashAdvance').value = job.cash_advance || 0;
            document.getElementById('djItemsContainer').innerHTML = '';
            itemRowSeq = 0;
            (job.items || []).forEach(it => document.getElementById('djItemsContainer').appendChild(buildItemRow(it)));
            recalcJobTotals();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('directJobModal')).show();
        }

        const rcvBtn = e.target.closest('.kj-action-receive');
        if (rcvBtn) {
            openReceiveWorkModal(rcvBtn.dataset.jobId);
        }

        const rcBtn = e.target.closest('.kj-action-receive-close');
        if (rcBtn) {
            const remPcs = parseInt(rcBtn.dataset.remainingPcs || '0', 10);
            if (remPcs > 0) {
                openReceiveWorkModal(rcBtn.dataset.jobId);
            } else {
                openGoldSettlementModal(rcBtn.dataset.jobId);
            }
        }

        const delBtn = e.target.closest('.kj-action-delete');
        if (delBtn) {
            closeRowActionDropdowns();
            pendingDeleteJobId = delBtn.dataset.jobId;
            document.getElementById('delJobNoLabel').textContent = delBtn.dataset.jobNo || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteJobConfirmModal')).show();
        }

        const ledgerBtn = e.target.closest('.kj-action-ledger');
        if (ledgerBtn) {
            closeRowActionDropdowns();
            openKarigarLedger(ledgerBtn.dataset.karigarId);
        }
    });

    document.getElementById('confirmDeleteJobBtn')?.addEventListener('click', async () => {
        if (!pendingDeleteJobId) return;
        const res = await fetch(`${cfg.routes.baseUrl}/jobs/${pendingDeleteJobId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        const json = await res.json();
        bootstrap.Modal.getInstance(document.getElementById('deleteJobConfirmModal'))?.hide();
        pendingDeleteJobId = null;
        notify(json.message || 'Deleted.', res.ok ? 'success' : 'danger');
        if (res.ok) refreshKarigarDashboard();
    });

    function calcReceivePreview() {
        const gross = Math.max(0, parseFloat(document.getElementById('rwGross')?.value || '0'));
        const stone = Math.max(0, parseFloat(document.getElementById('rwStone')?.value || '0'));
        const net = Math.max(0, gross - stone);
        const tunch = Math.min(100, Math.max(0, parseFloat(document.getElementById('rwTunch')?.value || '0')));
        const wastage = Math.min(100, Math.max(0, parseFloat(document.getElementById('rwWastage')?.value || '0')));
        const fine = net * ((tunch + wastage) / 100);
        document.getElementById('rwNet').value = net.toFixed(3);
        document.getElementById('rwFine').value = fine.toFixed(3);
    }

    document.addEventListener('input', (e) => {
        if (e.target.classList.contains('rw-calc')) calcReceivePreview();
    });

    document.getElementById('receiveWorkForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('rwErrors');
        errBox.classList.add('d-none');
        const jobId = document.getElementById('rwJobId').value;
        const fd = new FormData(e.target);
        const res = await fetch(`${cfg.routes.baseUrl}/jobs/${jobId}/receive`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd,
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            errBox.innerHTML = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Error');
            errBox.classList.remove('d-none');
            return;
        }
        bootstrap.Modal.getInstance(document.getElementById('receiveWorkModal'))?.hide();
        notify(json.message || 'Work received.');
        refreshKarigarDashboard();
    });

    async function openKarigarLedger(karigarId) {
        const sel = document.getElementById('ledgerKarigarSelect');
        if (karigarId && sel) sel.value = karigarId;
        const id = sel?.value;
        if (!id) return notify('No Karigar selected.', 'warning');

        const res = await fetch(`${cfg.routes.baseUrl}/${id}/ledger`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d = json.data;
        if (!d) return;

        document.getElementById('ledgerSummaryCards').innerHTML = `
            <div class="col-4"><div class="p-2 rounded border bg-white text-center"><div class="small text-muted">Gold Balance</div><div class="fw-bold text-warning">${Number(d.summary.gold_balance_gm).toFixed(3)} g</div></div></div>
            <div class="col-4"><div class="p-2 rounded border bg-white text-center"><div class="small text-muted">Silver Balance</div><div class="fw-bold text-secondary">${Number(d.summary.silver_balance_gm).toFixed(3)} g</div></div></div>
            <div class="col-4"><div class="p-2 rounded border bg-white text-center"><div class="small text-muted">Cash Balance</div><div class="fw-bold text-success">&#8377;${Number(d.summary.cash_balance).toFixed(2)}</div></div></div>
        `;
        document.getElementById('ledgerTableBody').innerHTML = (d.entries || []).map(en => `<tr>
            <td>${en.entry_date?.slice(0,10) || '—'}</td>
            <td><span class="badge bg-light text-dark border">${en.entry_type}</span></td>
            <td>${en.job?.job_no || '—'}</td>
            <td>${en.metal || '—'}</td>
            <td class="text-end">${Number(en.fine_wt).toFixed(3)}</td>
            <td class="text-end">&#8377;${Number(en.cash_amount).toFixed(2)}</td>
            <td><span class="badge ${en.direction === 'debit' ? 'bg-danger' : 'bg-success'}">${en.direction}</span></td>
            <td class="small text-muted">${en.remarks || '—'}</td>
        </tr>`).join('') || '<tr><td colspan="8" class="text-center text-muted py-3">No ledger entries yet.</td></tr>';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('karigarLedgerModal')).show();
    }

    document.getElementById('kjOpenLedgerGlobalBtn')?.addEventListener('click', () => openKarigarLedger());
    document.getElementById('ledgerKarigarSelect')?.addEventListener('change', (e) => openKarigarLedger(e.target.value));

    document.getElementById('ledgerSettleForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('ledgerKarigarSelect')?.value;
        if (!id) return;
        const res = await fetch(`${cfg.routes.baseUrl}/${id}/settle`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(e.target),
        });
        const json = await res.json();
        notify(json.message || 'Recorded.', res.ok ? 'success' : 'danger');
        if (res.ok) openKarigarLedger(id);
    });

    // Deleted jobs modal
    document.getElementById('kjOpenDeletedBtn')?.addEventListener('click', async () => {
        const res = await fetch(cfg.routes.deletedJobs, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const jobs = json.data?.jobs || [];
        document.getElementById('deletedJobsBody').innerHTML = jobs.length
            ? `<table class="table table-sm"><thead><tr><th>Job ID</th><th>Karigar</th><th>Deleted At</th><th></th></tr></thead><tbody>` +
              jobs.map(j => `<tr><td>${j.job_no}</td><td>${j.karigar?.name || '—'}</td><td>${j.deleted_at?.slice(0,10) || ''}</td><td class="text-end"><button type="button" class="btn btn-xs btn-outline-success kj-restore-job" data-id="${j.id}">Restore</button></td></tr>`).join('') +
              `</tbody></table>`
            : '<div class="text-center text-muted py-4">No deleted Karigar jobs.</div>';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('deletedJobsModal')).show();
    });

    document.addEventListener('click', async (e) => {
        const rest = e.target.closest('.kj-restore-job');
        if (!rest) return;
        const res = await fetch(`${cfg.routes.baseUrl}/jobs/${rest.dataset.id}/restore`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        const json = await res.json();
        notify(json.message || 'Restored.');
        bootstrap.Modal.getInstance(document.getElementById('deletedJobsModal'))?.hide();
        refreshKarigarDashboard();
    });

    // Quick Nav Buttons
    document.getElementById('kjNavWorkIssueBtn')?.addEventListener('click', () => {
        resetDirectJobModal();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('directJobModal')).show();
    });
    document.getElementById('kjNavWorkReceiptBtn')?.addEventListener('click', () => setActiveTab('karigar_work'));
    document.getElementById('kjNavGoldSettleBtn')?.addEventListener('click', () => setActiveTab('purchase_pending'));
    document.getElementById('kjNavVouchersBtn')?.addEventListener('click', () => loadVouchersModal());
    document.getElementById('kjNavAccountsBtn')?.addEventListener('click', () => loadKarigarAccountModal());
    document.getElementById('kjNavReportsBtn')?.addEventListener('click', () => {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('karigarReportsModal')).show();
    });

    async function openReceiveWorkModal(jobId) {
        closeRowActionDropdowns();
        const res = await fetch(`${cfg.routes.baseUrl}/jobs/${jobId}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const job = json.data?.job;
        if (!job) return;
        document.getElementById('rwJobId').value = job.id;
        document.getElementById('rwJobNo').textContent = job.job_no;
        document.getElementById('rwErrors').classList.add('d-none');
        const sel = document.getElementById('rwItemSelect');
        sel.innerHTML = '';
        (job.items || []).forEach(it => {
            const rem = Math.max(0, it.qty - it.received_qty);
            if (rem > 0) {
                const opt = new Option(`${it.item_name} (${it.metal} · Pending: ${rem})`, it.id);
                opt.dataset.rem = rem;
                opt.dataset.gross = it.gross_wt;
                opt.dataset.purity = it.purity_pct;
                sel.add(opt);
            }
        });
        const firstOpt = sel.options[0];
        if (firstOpt) {
            document.getElementById('rwQty').max = firstOpt.dataset.rem;
            document.getElementById('rwQty').value = firstOpt.dataset.rem;
            document.getElementById('rwMaxQtyHint').textContent = `(Max: ${firstOpt.dataset.rem})`;
            document.getElementById('rwGross').value = firstOpt.dataset.gross;
            document.getElementById('rwTunch').value = firstOpt.dataset.purity;
        }
        calcReceivePreview();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('receiveWorkModal')).show();
    }

    async function openGoldSettlementModal(jobId) {
        closeRowActionDropdowns();
        const res = await fetch(`${cfg.routes.baseUrl}/jobs/${jobId}/gold-settlement`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d = json.data;
        if (!d) return;
        document.getElementById('gsJobId').value = d.job.id;
        document.getElementById('gsJobNo').textContent = d.job.job_no;
        document.getElementById('gsAgreedWastage').value = d.agreed_wastage_wt;
        document.getElementById('gsCdPurity').value = Number(d.cd_purity).toFixed(2);
        document.getElementById('gsSummaryGrid').innerHTML = `
            <div class="col-4"><div class="p-2 border rounded bg-light small">Issued Fine: <strong>${Number(d.issued_fine_wt).toFixed(3)} g</strong></div></div>
            <div class="col-4"><div class="p-2 border rounded bg-light small">Finished Fine: <strong>${Number(d.finished_fine_wt).toFixed(3)} g</strong></div></div>
            <div class="col-4"><div class="p-2 border rounded bg-light small">Unused + Scrap: <strong>${(Number(d.unused_fine_wt) + Number(d.scrap_fine_wt)).toFixed(3)} g</strong></div></div>
            <div class="col-4"><div class="p-2 border rounded bg-light small">Actual Loss: <strong>${Number(d.actual_gold_loss).toFixed(3)} g</strong></div></div>
            <div class="col-4"><div class="p-2 border rounded bg-light small">Agreed Wastage: <strong>${Number(d.agreed_wastage_wt).toFixed(3)} g</strong></div></div>
            <div class="col-4"><div class="p-2 border rounded bg-light small">Excess/Shortage: <strong class="text-danger">${Number(d.excess_or_shortage_wt).toFixed(3)} g (${d.direction})</strong></div></div>
        `;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('goldSettlementModal')).show();
    }

    // Gold Settlement
    document.addEventListener('click', async (e) => {
        const gsBtn = e.target.closest('.kj-action-gold-settle');
        if (gsBtn) {
            openGoldSettlementModal(gsBtn.dataset.jobId);
        }

        const lsBtn = e.target.closest('.kj-action-labour-settle');
        if (lsBtn) {
            closeRowActionDropdowns();
            const res = await fetch(`${cfg.routes.baseUrl}/jobs/${lsBtn.dataset.jobId}/labour-settlement`, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const d = json.data;
            if (!d) return;
            document.getElementById('lsJobId').value = d.job.id;
            document.getElementById('lsJobNo').textContent = d.job.job_no;
            document.getElementById('lsTotalLabour').value = d.total_labour;
            document.getElementById('lsOtherCharges').value = d.other_charges;
            document.getElementById('lsPrevPaid').value = Number(d.previously_paid).toFixed(2);
            document.getElementById('lsPaidAmount').value = d.remaining_payable;
            const vSel = document.getElementById('lsVoucherSelect');
            vSel.innerHTML = '<option value="">-- No Voucher Recovery --</option>';
            (d.open_vouchers || []).forEach(v => {
                vSel.add(new Option(`${v.voucher_no} (${v.voucher_type}) · Bal ₹${Number(v.outstanding_amount).toFixed(2)}`, v.id));
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('labourSettlementModal')).show();
        }

        const avBtn = e.target.closest('.kj-action-voucher');
        if (avBtn) {
            closeRowActionDropdowns();
            loadVouchersModal(avBtn.dataset.karigarId);
        }
    });

    document.getElementById('goldSettlementForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('gsErrors');
        errBox.classList.add('d-none');
        const jobId = document.getElementById('gsJobId').value;
        const res = await fetch(`${cfg.routes.baseUrl}/jobs/${jobId}/gold-settlement`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(e.target),
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            errBox.innerHTML = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Error');
            errBox.classList.remove('d-none');
            return;
        }
        bootstrap.Modal.getInstance(document.getElementById('goldSettlementModal'))?.hide();
        notify(json.message || 'Gold settled.');
        refreshKarigarDashboard();
    });

    document.getElementById('labourSettlementForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('lsErrors');
        errBox.classList.add('d-none');
        const jobId = document.getElementById('lsJobId').value;
        const res = await fetch(`${cfg.routes.baseUrl}/jobs/${jobId}/labour-settlement`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(e.target),
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            errBox.innerHTML = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Error');
            errBox.classList.remove('d-none');
            return;
        }
        bootstrap.Modal.getInstance(document.getElementById('labourSettlementModal'))?.hide();
        notify(json.message || 'Labour settled.');
        refreshKarigarDashboard();
    });

    async function loadVouchersModal(karigarId = '') {
        if (karigarId) document.getElementById('avKarigarSelect').value = karigarId;
        const res = await fetch(`${cfg.routes.baseUrl}/vouchers`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const rows = json.data?.vouchers || [];
        document.getElementById('avTableBody').innerHTML = rows.map(v => `<tr>
            <td class="fw-semibold">${v.voucher_no}</td>
            <td>${v.voucher_date?.slice(0,10) || ''}</td>
            <td>${v.karigar?.name || '—'}</td>
            <td><span class="badge ${v.voucher_type === 'emergency_fund' ? 'bg-danger' : 'bg-primary'}">${v.voucher_type === 'emergency_fund' ? 'Emergency' : 'Regular'}</span></td>
            <td class="text-end">&#8377;${Number(v.amount).toFixed(2)}</td>
            <td class="text-end">&#8377;${Number(v.recovered_amount).toFixed(2)}</td>
            <td class="text-end fw-bold text-danger">&#8377;${Number(v.outstanding_amount).toFixed(2)}</td>
            <td><span class="badge bg-light text-dark border">${v.recovery_status}</span></td>
            <td class="text-end">
                ${Number(v.outstanding_amount) > 0 ? `<button type="button" class="btn btn-xs btn-outline-success av-recover-btn" data-id="${v.id}" data-max="${v.outstanding_amount}">Recover</button>` : '—'}
            </td>
        </tr>`).join('') || '<tr><td colspan="9" class="text-center text-muted py-3">No vouchers issued yet.</td></tr>';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('advanceVouchersModal')).show();
    }

    document.getElementById('advanceVoucherForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('avErrors');
        errBox.classList.add('d-none');
        const res = await fetch(`${cfg.routes.baseUrl}/vouchers`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: new FormData(e.target),
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            errBox.innerHTML = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Error');
            errBox.classList.remove('d-none');
            return;
        }
        e.target.reset();
        notify(json.message || 'Voucher saved.');
        loadVouchersModal();
    });

    document.addEventListener('click', async (e) => {
        const recBtn = e.target.closest('.av-recover-btn');
        if (!recBtn) return;
        const amt = prompt(`Enter recovery amount (Max ₹${recBtn.dataset.max}):`, recBtn.dataset.max);
        if (!amt) return;
        const fd = new FormData();
        fd.append('recovery_date', new Date().toISOString().slice(0, 10));
        fd.append('amount', amt);
        fd.append('recovery_method', 'cash');
        const res = await fetch(`${cfg.routes.baseUrl}/vouchers/${recBtn.dataset.id}/recover`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd,
        });
        const json = await res.json();
        notify(json.message || 'Recovered.', res.ok ? 'success' : 'danger');
        if (res.ok) loadVouchersModal();
    });

    async function loadKarigarAccountModal() {
        const id = document.getElementById('kaKarigarSelect')?.value;
        if (!id) return notify('Select a Karigar.', 'warning');
        const params = new URLSearchParams();
        const from = document.getElementById('kaFromDate')?.value;
        const till = document.getElementById('kaTillDate')?.value;
        if (from) params.set('from_date', from);
        if (till) params.set('till_date', till);
        const res = await fetch(`${cfg.routes.baseUrl}/${id}/account?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d = json.data;
        if (!d) return;

        document.getElementById('kaTabJobs').innerHTML = `<table class="table table-sm"><thead><tr><th>Job No</th><th>Source</th><th>Issued</th><th>Received</th><th>Pending</th><th>Status</th></tr></thead><tbody>` +
            (d.job_history || []).map(j => `<tr><td>${j.job_no}</td><td>${j.job_source}</td><td>${j.assigned_qty}</td><td>${j.received_qty}</td><td>${Math.max(0, j.assigned_qty - j.received_qty)}</td><td>${j.status}</td></tr>`).join('') + `</tbody></table>`;

        document.getElementById('kaTabGold').innerHTML = `<div class="mb-2 small">Gold Issued: <strong>${d.gold_summary.gold_issued}g</strong> · Returned: <strong>${d.gold_summary.gold_returned}g</strong> · Balance: <strong>${d.gold_summary.gold_balance}g</strong></div>` +
            `<table class="table table-sm"><thead><tr><th>Settlement No</th><th>Date</th><th>Job</th><th>Actual Loss</th><th>Wastage</th><th>Diff</th></tr></thead><tbody>` +
            (d.gold_settlements || []).map(s => `<tr><td>${s.settlement_no}</td><td>${s.settlement_date?.slice(0,10)}</td><td>${s.job?.job_no || '—'}</td><td>${s.actual_gold_loss}g</td><td>${s.agreed_wastage_wt}g</td><td>${s.excess_or_shortage_wt}g</td></tr>`).join('') + `</tbody></table>`;

        document.getElementById('kaTabAdv').innerHTML = `<div class="mb-2 small">Issued: <strong>₹${d.advance_summary.total_issued}</strong> · Recovered: <strong>₹${d.advance_summary.total_recovered}</strong> · Outstanding: <strong class="text-danger">₹${d.advance_summary.total_outstanding}</strong></div>` +
            `<table class="table table-sm"><thead><tr><th>Voucher No</th><th>Type</th><th>Amount</th><th>Recovered</th><th>Outstanding</th><th>Status</th></tr></thead><tbody>` +
            (d.advance_vouchers || []).map(v => `<tr><td>${v.voucher_no}</td><td>${v.voucher_type}</td><td>₹${v.amount}</td><td>₹${v.recovered_amount}</td><td>₹${v.outstanding_amount}</td><td>${v.recovery_status}</td></tr>`).join('') + `</tbody></table>`;

        bootstrap.Modal.getOrCreateInstance(document.getElementById('karigarAccountModal')).show();
    }

    document.getElementById('kaLoadBtn')?.addEventListener('click', loadKarigarAccountModal);
    document.getElementById('krLoadBtn')?.addEventListener('click', async () => {
        const params = new URLSearchParams();
        params.set('type', document.getElementById('krTypeSelect').value);
        if (document.getElementById('krKarigarSelect').value) params.set('karigar_id', document.getElementById('krKarigarSelect').value);
        if (document.getElementById('krFromDate').value) params.set('from_date', document.getElementById('krFromDate').value);
        if (document.getElementById('krTillDate').value) params.set('till_date', document.getElementById('krTillDate').value);
        const res = await fetch(`${cfg.routes.baseUrl}/reports?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const d = json.data;
        document.getElementById('krReportBody').innerHTML = `<h6 class="fw-bold text-dark mb-2">${d.title} (${(d.rows || []).length} records)</h6>` +
            `<pre class="bg-light p-2 rounded border" style="max-height:320px;overflow:auto;">${JSON.stringify(d.rows || [], null, 2)}</pre>`;
    });
})();
