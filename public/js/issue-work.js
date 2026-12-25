(function () {
    'use strict';

    const cfg = window.ISSUE_WORK_CONFIG || {};
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let rowSeq = 0;
    let activeLinkRow = null;
    let isSubmitting = false;

    const tbody = document.getElementById('iwItemsBody');
    const errBox = document.getElementById('iwFormErrors');

    function showErrors(msgs) {
        errBox.innerHTML = Array.isArray(msgs) ? msgs.join('<br>') : msgs;
        errBox.classList.remove('d-none');
        errBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function clearErrors() {
        errBox.classList.add('d-none');
        errBox.innerHTML = '';
    }

    function getDefaultCdPurity() {
        return document.getElementById('iwDefaultCdPurity')?.value || '99.50';
    }

    function addRow(prefill = {}) {
        const idx = rowSeq++;
        const cdPur = prefill.cd_purity || getDefaultCdPurity();
        const tr = document.createElement('tr');
        tr.className = 'iw-row';
        tr.dataset.idx = idx;
        tr.innerHTML = `
            <td class="text-center fw-semibold text-muted iw-sr">1</td>
            <td>
                <input type="hidden" name="items[${idx}][metal]" value="Gold">
                <input type="hidden" name="items[${idx}][carat]" value="22K">
                <input type="hidden" name="items[${idx}][customer_order_item_id]" class="iw-order-item-id" value="${prefill.customer_order_item_id || ''}">
                <input type="text" name="items[${idx}][item_name]" list="iwItemMasterList"
                       class="form-control form-control-sm rounded-2 iw-item-name"
                       value="${prefill.item_name || ''}" placeholder="Select or type item..." required>
                <div class="d-flex align-items-center gap-2 mt-1">
                    <button type="button" class="btn btn-link p-0 text-decoration-none iw-link-order-btn" style="font-size: 0.72rem; color: #D97706;">
                        <i class="bi bi-link-45deg"></i> Link Order
                    </button>
                    <span class="badge bg-light text-dark border iw-linked-badge d-none" style="font-size: 0.66rem;"></span>
                </div>
            </td>
            <td>
                <input type="number" min="1" step="1" name="items[${idx}][qty]" class="form-control form-control-sm text-center iw-pcs iw-calc" value="${prefill.qty || 1}" required>
            </td>
            <td>
                <input type="number" step="0.001" min="0.001" name="items[${idx}][gross_wt]" class="form-control form-control-sm text-end iw-gross iw-calc" value="${prefill.gross_wt ?? '5.000'}" required>
            </td>
            <td>
                <input type="number" step="0.001" min="0" name="items[${idx}][less_wt]" class="form-control form-control-sm text-end iw-less iw-calc" value="${prefill.less_wt ?? '0.000'}">
            </td>
            <td>
                <input type="number" step="0.001" min="0" name="items[${idx}][stone_wt]" class="form-control form-control-sm text-end iw-stone iw-calc" value="${prefill.stone_wt ?? '0.000'}">
            </td>
            <td style="background: #F5F3FF;">
                <input type="text" class="form-control form-control-sm border-0 bg-transparent text-end fw-bold iw-net" style="color: #6D28D9;" value="0.000" readonly>
            </td>
            <td>
                <input type="number" step="0.01" min="0" max="100" name="items[${idx}][purity_pct]" class="form-control form-control-sm text-end iw-tunch iw-calc" value="${prefill.purity_pct ?? '92.00'}" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" max="100" name="items[${idx}][wastage_pct]" class="form-control form-control-sm text-end iw-wastage iw-calc" value="${prefill.wastage_pct ?? '0.00'}">
            </td>
            <td style="background: #F0FDF4;">
                <input type="text" class="form-control form-control-sm border-0 bg-transparent text-end fw-bold iw-fine" style="color: #15803D;" value="0.000" readonly>
            </td>
            <td>
                <select name="items[${idx}][cd_purity]" class="form-select form-select-sm iw-cd-purity iw-calc">
                    <option value="99.50" ${cdPur === '99.50' ? 'selected' : ''}>99.50</option>
                    <option value="99.90" ${cdPur === '99.90' ? 'selected' : ''}>99.90</option>
                    <option value="99.99" ${cdPur === '99.99' ? 'selected' : ''}>99.99</option>
                </select>
            </td>
            <td style="background: #FFF7ED;">
                <input type="text" class="form-control form-control-sm border-0 bg-transparent text-end fw-bold iw-cd-wt" style="color: #C2410C;" value="0.000" readonly>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-link text-danger p-0 iw-remove-row" title="Remove Row">
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        renumberRows();
        recalcAll();
    }

    function renumberRows() {
        document.querySelectorAll('#iwItemsBody .iw-row').forEach((tr, i) => {
            tr.querySelector('.iw-sr').textContent = String(i + 1);
        });
    }

    function recalcAll() {
        let totPcs = 0, totGross = 0, totLess = 0, totStone = 0, totNet = 0, totFine = 0, totCd = 0;

        document.querySelectorAll('#iwItemsBody .iw-row').forEach(tr => {
            const pcs = Math.max(0, parseInt(tr.querySelector('.iw-pcs')?.value || '0', 10));
            const gross = Math.max(0, parseFloat(tr.querySelector('.iw-gross')?.value || '0'));
            const less = Math.max(0, parseFloat(tr.querySelector('.iw-less')?.value || '0'));
            const stone = Math.max(0, parseFloat(tr.querySelector('.iw-stone')?.value || '0'));
            const net = Math.max(0, gross - less - stone);

            let tunch = parseFloat(tr.querySelector('.iw-tunch')?.value || '0');
            if (tunch > 100) {
                tunch = 100;
                tr.querySelector('.iw-tunch').value = '100';
            } else if (tunch < 0 || isNaN(tunch)) {
                tunch = 0;
            }

            let wastage = parseFloat(tr.querySelector('.iw-wastage')?.value || '0');
            if (wastage < 0 || isNaN(wastage)) wastage = 0;
            if (wastage > 100) {
                wastage = 100;
                tr.querySelector('.iw-wastage').value = '100';
            }

            const fine = net * ((tunch + wastage) / 100);
            const cdPur = parseFloat(tr.querySelector('.iw-cd-purity')?.value || '99.50');
            const cdWt = cdPur > 0 ? (fine * 100) / cdPur : fine;

            tr.querySelector('.iw-net').value = net.toFixed(3);
            tr.querySelector('.iw-fine').value = fine.toFixed(3);
            tr.querySelector('.iw-cd-wt').value = cdWt.toFixed(3);

            totPcs += pcs;
            totGross += gross;
            totLess += less;
            totStone += stone;
            totNet += net;
            totFine += fine;
            totCd += cdWt;
        });

        document.getElementById('iwTotPcs').textContent = String(totPcs);
        document.getElementById('iwTotGross').textContent = totGross.toFixed(3);
        document.getElementById('iwTotLess').textContent = totLess.toFixed(3);
        document.getElementById('iwTotStone').textContent = totStone.toFixed(3);
        document.getElementById('iwTotNet').textContent = totNet.toFixed(3);
        document.getElementById('iwTotFine').textContent = totFine.toFixed(3);
        document.getElementById('iwTotCd').textContent = totCd.toFixed(3);

        return { totFine, totCd };
    }

    document.addEventListener('input', (e) => {
        if (e.target.classList.contains('iw-calc')) recalcAll();
    });
    document.addEventListener('change', (e) => {
        if (e.target.classList.contains('iw-calc')) recalcAll();
    });

    document.getElementById('iwAddRowBtn')?.addEventListener('click', () => addRow());

    document.addEventListener('click', (e) => {
        const rem = e.target.closest('.iw-remove-row');
        if (rem) {
            const rows = document.querySelectorAll('#iwItemsBody .iw-row');
            if (rows.length <= 1) {
                showErrors('At least one item row is required.');
                return;
            }
            rem.closest('.iw-row').remove();
            renumberRows();
            recalcAll();
        }
    });

    // Formulas Popover
    const formulasBtn = document.getElementById('iwFormulasBtn');
    const formulasPop = document.getElementById('iwFormulasPopover');
    formulasBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        formulasPop.classList.toggle('d-none');
    });
    document.getElementById('iwCloseFormulasBtn')?.addEventListener('click', () => formulasPop.classList.add('d-none'));
    document.addEventListener('click', (e) => {
        if (formulasPop && !formulasPop.classList.contains('d-none') && !e.target.closest('#iwFormulasPopover') && !e.target.closest('#iwFormulasBtn')) {
            formulasPop.classList.add('d-none');
        }
    });

    // Optional Link Order
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.iw-link-order-btn');
        if (btn) {
            activeLinkRow = btn.closest('.iw-row');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('iwLinkOrderModal')).show();
        }
        const pick = e.target.closest('.iw-pick-order-item');
        if (pick && activeLinkRow) {
            activeLinkRow.querySelector('.iw-order-item-id').value = pick.dataset.id;
            activeLinkRow.querySelector('.iw-item-name').value = pick.dataset.name;
            activeLinkRow.querySelector('.iw-pcs').value = pick.dataset.qty;
            activeLinkRow.querySelector('.iw-gross').value = Number(pick.dataset.gross || 0).toFixed(3);
            activeLinkRow.querySelector('.iw-tunch').value = Number(pick.dataset.purity || 92).toFixed(2);
            const badge = activeLinkRow.querySelector('.iw-linked-badge');
            badge.textContent = pick.dataset.label;
            badge.classList.remove('d-none');
            recalcAll();
            bootstrap.Modal.getInstance(document.getElementById('iwLinkOrderModal'))?.hide();
        }
    });

    function validateClientForm() {
        const errs = [];
        const karigarId = document.getElementById('iwKarigarSelect').value;
        if (!karigarId) errs.push('Please select a Karigar.');

        const issueDate = document.getElementById('iwIssueDate').value;
        const expDate = document.getElementById('iwExpectedDate').value;
        if (expDate && expDate < issueDate) {
            errs.push('Expected Delivery Date cannot precede the Issue Date.');
        }

        const rows = document.querySelectorAll('#iwItemsBody .iw-row');
        if (!rows.length) errs.push('At least one item row is required.');

        rows.forEach((tr, idx) => {
            const n = idx + 1;
            const name = tr.querySelector('.iw-item-name').value.trim();
            const pcs = Number(tr.querySelector('.iw-pcs').value);
            const gross = parseFloat(tr.querySelector('.iw-gross').value || '0');
            const less = parseFloat(tr.querySelector('.iw-less').value || '0');
            const stone = parseFloat(tr.querySelector('.iw-stone').value || '0');
            const tunch = parseFloat(tr.querySelector('.iw-tunch').value || '0');
            const wastage = parseFloat(tr.querySelector('.iw-wastage').value || '0');

            if (!name) errs.push(`Row #${n}: Item name is required.`);
            if (!Number.isInteger(pcs) || pcs < 1) errs.push(`Row #${n}: PCS must be a positive whole number.`);
            if (isNaN(gross) || gross <= 0) errs.push(`Row #${n}: Gross WT must be greater than 0.`);
            if (less < 0 || stone < 0) errs.push(`Row #${n}: Deductions cannot be negative.`);
            if (less + stone > gross) errs.push(`Row #${n}: Less WT + Stone WT cannot exceed Gross WT.`);
            if (tunch < 0 || tunch > 100) errs.push(`Row #${n}: Tunch % must be between 0 and 100.`);
            if (wastage < 0 || wastage > 100) errs.push(`Row #${n}: Wastage % must be between 0 and 100.`);
        });

        const { totFine } = recalcAll();
        if (document.getElementById('iwDeductStock').checked) {
            const src = document.getElementById('iwStockSource').value;
            const avail = Number(cfg.stockBalances?.[src] ?? 0);
            if (totFine > avail) {
                errs.push(`Insufficient ${src === 'kacha' ? 'Kacha' : 'Bullion'} Gold stock. Available: ${avail.toFixed(3)} g, Required: ${totFine.toFixed(3)} g.`);
            }
        }

        return errs;
    }

    document.getElementById('iwSubmitTriggerBtn')?.addEventListener('click', () => {
        clearErrors();
        const errs = validateClientForm();
        if (errs.length) {
            showErrors(errs);
            return;
        }
        const { totFine, totCd } = recalcAll();
        document.getElementById('iwConfirmFine').textContent = `${totFine.toFixed(3)} g`;
        document.getElementById('iwConfirmCd').textContent = `${totCd.toFixed(3)} g`;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('iwConfirmModal')).show();
    });

    document.getElementById('iwConfirmSubmitBtn')?.addEventListener('click', async () => {
        if (isSubmitting) return;
        isSubmitting = true;
        const btn = document.getElementById('iwConfirmSubmitBtn');
        btn.disabled = true;

        try {
            const res = await fetch(cfg.storeUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: new FormData(document.getElementById('issueWorkForm')),
            });
            const json = await res.json();
            bootstrap.Modal.getInstance(document.getElementById('iwConfirmModal'))?.hide();

            if (!res.ok || !json.success) {
                const errs = json.errors ? Object.values(json.errors).flat() : [json.message || 'Validation failed.'];
                showErrors(errs);
                return;
            }

            if (window.JU && typeof window.JU.toast === 'function') {
                window.JU.toast(json.message || 'Karigar work issued successfully.', 'success');
            }
            window.location.href = cfg.workJobsUrl;
        } catch (err) {
            bootstrap.Modal.getInstance(document.getElementById('iwConfirmModal'))?.hide();
            showErrors('Network error while issuing work.');
        } finally {
            isSubmitting = false;
            btn.disabled = false;
        }
    });

    // Boot with 1 row
    addRow();
})();
