(function () {
    'use strict';

    const cfg = window.KARIGAR_SETTINGS_CONFIG || {};
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function notify(msg, type = 'success') {
        if (window.JU && typeof window.JU.toast === 'function') {
            window.JU.toast(msg, type);
        } else {
            alert(msg);
        }
    }

    // 4-Tab Switching (show only selected section)
    document.querySelectorAll('.ks-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.tab;
            document.querySelectorAll('.ks-tab-btn').forEach(b => {
                const active = b.dataset.tab === tab;
                b.classList.toggle('active', active);
                b.style.cssText = active ? 'background:#FFF4EB;color:#FF7900;' : 'background:transparent;color:#475569;';
            });
            document.querySelectorAll('.ks-tab-pane').forEach(p => {
                p.classList.toggle('d-none', p.dataset.pane !== tab);
            });
        });
    });

    // Live Numbering Preview
    function updateNumberPreviews() {
        const pad = Math.max(2, Math.min(8, parseInt(document.getElementById('ksNumPadding')?.value || '4', 10)));
        const seq = '1'.padStart(pad, '0');
        const jp = (document.getElementById('ksJobPrefix')?.value || 'KW').toUpperCase().trim();
        const vp = (document.getElementById('ksVoucherPrefix')?.value || 'KAV').toUpperCase().trim();
        const rp = (document.getElementById('ksRecoveryPrefix')?.value || 'KAR').toUpperCase().trim();

        const elJ = document.getElementById('ksPrevJob');
        const elV = document.getElementById('ksPrevVoucher');
        const elR = document.getElementById('ksPrevRecovery');
        if (elJ) elJ.textContent = `${jp}-${seq}`;
        if (elV) elV.textContent = `${vp}-${seq}`;
        if (elR) elR.textContent = `${rp}-${seq}`;
    }
    document.querySelectorAll('.ks-num-inp').forEach(inp => {
        inp.addEventListener('input', updateNumberPreviews);
    });

    // PDF & Print Preview Sync
    const docSel = document.getElementById('ksPreviewDocType');
    const fmtSel = document.getElementById('ksPaperFormatSelect');

    function syncPaperSelectFromDoc() {
        const docType = docSel?.value || 'work_issue_slip';
        const hidden = document.querySelector(`.ks-doc-fmt-hidden[data-doc="${docType}"]`);
        if (hidden && fmtSel) {
            fmtSel.value = hidden.value === 'thermal_80mm' ? 'thermal_80mm' : 'a4_portrait';
        }
        syncPreviewUrls();
    }

    function syncPreviewUrls() {
        const docType = docSel?.value || 'work_issue_slip';
        const fmt = fmtSel?.value || 'a4_portrait';
        const hidden = document.querySelector(`.ks-doc-fmt-hidden[data-doc="${docType}"]`);
        if (hidden) hidden.value = fmt;

        const url = `${cfg.previewPdfUrl}?doc_type=${encodeURIComponent(docType)}&format=${encodeURIComponent(fmt)}`;
        document.getElementById('ksPreviewPdfBtn').href = url;
        document.getElementById('ksDownloadPdfBtn').href = `${url}&download=1`;
        const frame = document.getElementById('ksPreviewFrame');
        if (frame) frame.src = url;
    }

    docSel?.addEventListener('change', syncPaperSelectFromDoc);
    fmtSel?.addEventListener('change', syncPreviewUrls);
    syncPaperSelectFromDoc();

    // Image Previews
    document.querySelectorAll('.ks-img-input').forEach(inp => {
        inp.addEventListener('change', () => {
            const file = inp.files?.[0];
            const img = document.getElementById(inp.dataset.preview);
            if (file && img) {
                img.src = URL.createObjectURL(file);
                img.classList.remove('d-none');
            }
        });
    });

    // MPIN Modal & Save
    document.getElementById('ksSaveTriggerBtn')?.addEventListener('click', () => {
        document.getElementById('ksMpinError').classList.add('d-none');
        document.getElementById('ksMpinInput').value = '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ksMpinModal')).show();
    });

    document.getElementById('ksConfirmMpinBtn')?.addEventListener('click', async () => {
        const mpin = (document.getElementById('ksMpinInput')?.value || '').trim();
        const errBox = document.getElementById('ksMpinError');
        if (!/^\d{4}$/.test(mpin)) {
            errBox.textContent = 'Enter a valid 4-digit MPIN.';
            errBox.classList.remove('d-none');
            return;
        }
        errBox.classList.add('d-none');
        const btn = document.getElementById('ksConfirmMpinBtn');
        btn.disabled = true;

        try {
            document.getElementById('ksMpinHidden').value = mpin;
            const res = await fetch(cfg.updateUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: new FormData(document.getElementById('karigarSettingsForm')),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                if (json.errors?.security_mpin) {
                    errBox.textContent = json.errors.security_mpin[0];
                    errBox.classList.remove('d-none');
                    return;
                }
                bootstrap.Modal.getInstance(document.getElementById('ksMpinModal'))?.hide();
                const alertBox = document.getElementById('ksAlertBox');
                alertBox.className = 'alert alert-danger small rounded-3 mb-3';
                alertBox.innerHTML = json.errors ? Object.values(json.errors).flat().join('<br>') : (json.message || 'Failed to save.');
                alertBox.classList.remove('d-none');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('ksMpinModal'))?.hide();
            notify(json.message || 'Karigar Work settings saved successfully.');
        } catch (err) {
            errBox.textContent = 'Network error verifying MPIN.';
            errBox.classList.remove('d-none');
        } finally {
            btn.disabled = false;
        }
    });
})();
