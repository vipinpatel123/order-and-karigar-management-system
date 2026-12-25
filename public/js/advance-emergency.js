(function () {
    'use strict';

    const cfg = window.AE_CONFIG || {};
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let reqSeq = 0;
    let abortCtrl = null;
    let isSubmitting = false;

    function notify(msg, type = 'success') {
        if (window.JU && typeof window.JU.toast === 'function') {
            window.JU.toast(msg, type);
        } else {
            alert(msg);
        }
    }

    function fmtCurrency(val) {
        return '₹' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    async function refreshLedger() {
        const mySeq = ++reqSeq;
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        const params = new URLSearchParams();
        const search = document.getElementById('aeFilterSearch')?.value?.trim() || '';
        const karigarId = document.getElementById('aeFilterKarigar')?.value || '';
        const type = document.getElementById('aeFilterType')?.value || 'all';
        const status = document.getElementById('aeFilterStatus')?.value || 'all';
        const fromDate = document.getElementById('aeFilterFromDate')?.value || '';
        if (search) params.set('search', search);
        if (karigarId) params.set('karigar_id', karigarId);
        if (type !== 'all') params.set('voucher_type', type);
        if (status !== 'all') params.set('recovery_status', status);
        if (fromDate) params.set('from_date', fromDate);

        const loading = document.getElementById('aeTableLoading');
        const errBox = document.getElementById('aeTableError');
        loading?.classList.remove('d-none');
        errBox?.classList.add('d-none');

        try {
            const res = await fetch(`${cfg.routes.vouchers}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal,
            });
            const json = await res.json();
            if (mySeq !== reqSeq) return;
            if (!res.ok || !json.success) throw new Error(json.message || 'Failed to load vouchers.');

            const d = json.data;
            document.getElementById('aeTableBody').innerHTML = d.table_html;
            document.getElementById('aeTotalBadge').textContent = d.total ?? 0;
            if (d.next_voucher_no) document.getElementById('aeVoucherNo').value = d.next_voucher_no;
            if (d.next_recovery_no) document.getElementById('aeRecNo').textContent = d.next_recovery_no;

            if (d.summary) {
                document.getElementById('aeSumIssued').textContent = fmtCurrency(d.summary.total_issued);
                document.getElementById('aeSumRecovered').textContent = fmtCurrency(d.summary.total_recovered);
                document.getElementById('aeSumOutstanding').textContent = fmtCurrency(d.summary.total_outstanding);
                document.getElementById('aeSumEmergency').textContent = fmtCurrency(d.summary.emergency_outstanding);
            }
        } catch (err) {
            if (err.name !== 'AbortError' && errBox) {
                errBox.textContent = err.message || 'Error loading ledger.';
                errBox.classList.remove('d-none');
            }
        } finally {
            if (mySeq === reqSeq) loading?.classList.add('d-none');
        }
    }

    document.getElementById('aeFilterForm')?.addEventListener('submit', (e) => {
        e.preventDefault();
        refreshLedger();
    });

    // Open Issue Modal
    document.getElementById('aeOpenIssueModalBtn')?.addEventListener('click', () => {
        document.getElementById('aeIssueErrors').classList.add('d-none');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('aeIssueModal')).show();
    });

    document.getElementById('aeAgainstSelect')?.addEventListener('change', (e) => {
        const isJob = e.target.value === 'job';
        document.getElementById('aeJobSelectWrap').classList.toggle('d-none', !isJob);
        if (!isJob) document.getElementById('aeIssueJobId').value = '';
    });

    document.getElementById('aeIssueMode')?.addEventListener('change', (e) => {
        const isBank = e.target.value === 'Bank' || e.target.value === 'UPI';
        document.getElementById('aeIssueBankWrap').classList.toggle('d-none', !isBank);
        document.getElementById('aeIssueBank').required = isBank;
        if (!isBank) document.getElementById('aeIssueBank').value = '';
    });

    document.getElementById('aeIssueForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (isSubmitting) return;
        isSubmitting = true;
        const errBox = document.getElementById('aeIssueErrors');
        errBox.classList.add('d-none');
        const btn = document.getElementById('aeIssueSubmitBtn');
        btn.disabled = true;

        try {
            const res = await fetch(cfg.routes.storeVoucher, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: new FormData(e.target),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                errBox.innerHTML = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Validation failed.');
                errBox.classList.remove('d-none');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('aeIssueModal'))?.hide();
            e.target.reset();
            notify(json.message || 'Advance voucher issued.');
            await refreshLedger();
        } catch (err) {
            errBox.textContent = 'Network error issuing voucher.';
            errBox.classList.remove('d-none');
        } finally {
            isSubmitting = false;
            btn.disabled = false;
        }
    });

    // Open Recover Modal
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.ae-open-recover-btn');
        if (!btn) return;
        document.getElementById('aeRecErrors').classList.add('d-none');
        document.getElementById('aeRecVoucherId').value = btn.dataset.voucherId;
        document.getElementById('aeRecVoucherNoTitle').textContent = btn.dataset.voucherNo;
        document.getElementById('aeRecKarigarName').textContent = btn.dataset.karigarName;
        document.getElementById('aeRecIssued').textContent = fmtCurrency(btn.dataset.amount);
        document.getElementById('aeRecPrev').textContent = fmtCurrency(btn.dataset.recovered);
        document.getElementById('aeRecOutstanding').textContent = fmtCurrency(btn.dataset.outstanding);
        const amtInp = document.getElementById('aeRecAmount');
        amtInp.value = btn.dataset.outstanding;
        amtInp.max = btn.dataset.outstanding;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('aeRecoverModal')).show();
    });

    document.getElementById('aeRecMethod')?.addEventListener('change', (e) => {
        const m = e.target.value;
        document.getElementById('aeRecBankWrap').classList.toggle('d-none', m !== 'bank');
        document.getElementById('aeRecBank').required = m === 'bank';
        document.getElementById('aeRecJobWrap').classList.toggle('d-none', m !== 'labour_deduction');
    });

    document.getElementById('aeRecoverForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (isSubmitting) return;
        isSubmitting = true;
        const errBox = document.getElementById('aeRecErrors');
        errBox.classList.add('d-none');
        const btn = document.getElementById('aeRecoverSubmitBtn');
        btn.disabled = true;

        try {
            const voucherId = document.getElementById('aeRecVoucherId').value;
            const res = await fetch(`${cfg.routes.baseUrl}/vouchers/${voucherId}/recover`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: new FormData(e.target),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                errBox.innerHTML = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Recovery failed.');
                errBox.classList.remove('d-none');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('aeRecoverModal'))?.hide();
            notify(json.message || 'Recovery recorded.');
            await refreshLedger();
        } catch (err) {
            errBox.textContent = 'Network error recording recovery.';
            errBox.classList.remove('d-none');
        } finally {
            isSubmitting = false;
            btn.disabled = false;
        }
    });
})();
