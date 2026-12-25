(function () {
    'use strict';

    const cfg = window.KARIGAR_REPORT_CONFIG || {};
    let reqSeq = 0;
    let abortCtrl = null;

    const viewModeSel = document.getElementById('krViewMode');
    const asOfWrap = document.getElementById('krAsOfWrap');
    const fromWrap = document.getElementById('krFromWrap');
    const toWrap = document.getElementById('krToWrap');

    function syncDateVisibility() {
        const mode = viewModeSel?.value || 'till_date';
        asOfWrap?.classList.toggle('d-none', mode !== 'as_of_date');
        fromWrap?.classList.toggle('d-none', mode !== 'date_range');
        toWrap?.classList.toggle('d-none', mode !== 'date_range');
    }

    viewModeSel?.addEventListener('change', syncDateVisibility);
    syncDateVisibility();

    function fmtMoney(v) {
        return '₹' + Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    async function loadReport() {
        const mySeq = ++reqSeq;
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        const mode = viewModeSel?.value || 'till_date';
        const params = new URLSearchParams();
        params.set('view_mode', mode);
        if (mode === 'as_of_date') {
            const d = document.getElementById('krAsOfDate')?.value;
            if (d) params.set('as_of_date', d);
        } else if (mode === 'date_range') {
            const f = document.getElementById('krFromDate')?.value;
            const t = document.getElementById('krToDate')?.value;
            if (f) params.set('from_date', f);
            if (t) params.set('to_date', t);
        }

        const kId = document.getElementById('krKarigarId')?.value || '';
        const search = document.getElementById('krSearch')?.value?.trim() || '';
        if (kId) params.set('karigar_id', kId);
        if (search) params.set('search', search);

        const loading = document.getElementById('krLoading');
        const errBox = document.getElementById('krError');
        loading?.classList.remove('d-none');
        errBox?.classList.add('d-none');

        try {
            const res = await fetch(`${cfg.reportUrl}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal,
            });
            const json = await res.json();
            if (mySeq !== reqSeq) return;
            if (!res.ok || !json.success) throw new Error(json.message || 'Failed to load report.');

            const d = json.data;
            document.getElementById('krTableBody').innerHTML = d.table_html;
            document.getElementById('krKarigarCountBadge').textContent = `${d.karigar_count ?? 0} Karigars`;

            const modeLabel = mode === 'as_of_date' ? 'As of Date' : (mode === 'date_range' ? 'Date Range' : 'Till Date');
            document.getElementById('krModeBadge').textContent = modeLabel;

            const t = d.totals || {};
            document.getElementById('krSumJobsTot').textContent = t.jobs_total ?? 0;
            document.getElementById('krSumJobsSplit').textContent = `(${t.jobs_open ?? 0} open · ${t.jobs_done ?? 0} done)`;
            document.getElementById('krSumPcs').textContent = `Pcs: ${t.pcs_issued ?? 0} Iss · ${t.pcs_received ?? 0} Rec · ${t.pcs_pending ?? 0} Pend`;
            document.getElementById('krSumPendingCd').textContent = `${Number(t.pending_cd ?? 0).toFixed(3)} g`;
            document.getElementById('krSumIssRecCd').textContent = `Issued ${Number(t.issued_cd ?? 0).toFixed(3)} g · Rec ${Number(t.received_cd ?? 0).toFixed(3)} g`;
            document.getElementById('krSumGiveTake').innerHTML = `<span class="text-success">+${Number(t.settled_give ?? 0).toFixed(3)}</span> <span class="text-muted">/</span> <span class="text-danger">-${Number(t.settled_take ?? 0).toFixed(3)}</span>`;
            document.getElementById('krSumAdvOut').textContent = fmtMoney(t.advance_outstanding);
            document.getElementById('krSumAdvIssRec').textContent = `Issued ${fmtMoney(t.advance_issued)} · Rec ${fmtMoney(t.advance_recovered)}`;
        } catch (err) {
            if (err.name !== 'AbortError' && errBox) {
                errBox.textContent = err.message || 'Error loading report.';
                errBox.classList.remove('d-none');
            }
        } finally {
            if (mySeq === reqSeq) loading?.classList.add('d-none');
        }
    }

    document.getElementById('krFilterForm')?.addEventListener('submit', (e) => {
        e.preventDefault();
        loadReport();
    });
})();
