document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('orderSettingsForm');
    if (!form) return;

    const cfg = window.JU_ORDER_SETTING_CONFIG || {};
    const saveBtn = document.getElementById('osSaveBtn');
    const discardBtn = document.getElementById('osDiscardBtn');
    const saveStateText = document.getElementById('osSaveStateText');
    const centerCol = document.getElementById('osCenterColumn');
    const previewCol = document.getElementById('osLivePreviewColumn');
    const defaultFmtInput = document.getElementById('osDefaultFormatInput');
    const removeLogoInput = document.getElementById('osRemoveLogoInput');
    const logoDemoInput = document.getElementById('osLogoDemoInput');
    const removeSigInput = document.getElementById('osRemoveSigInput');
    const sigDemoInput = document.getElementById('osSigDemoInput');
    const removeWmInput = document.getElementById('osRemoveWmInput');
    const wmDemoInput = document.getElementById('osWmDemoInput');
    const dueBalanceInput = document.getElementById('osDueBalanceFmtInput');
    const previewSheet = document.getElementById('osLivePreviewSheet');
    const colSummary = document.getElementById('osColCountSummary');
    const colError = document.getElementById('osColumnsError');

    let isDirty = false;
    let currentLogoPreview = cfg.initialLogoUrl || '';
    let currentSigPreview = cfg.initialSigUrl || '';
    let currentWmPreview = cfg.initialWmUrl || '';
    let savedSnapshot = null;

    function captureSnapshot() {
        const snap = {
            values: {},
            checks: {},
            cols: [],
            logo: currentLogoPreview,
            sig: currentSigPreview,
            wm: currentWmPreview,
        };
        form.querySelectorAll('input:not([type="file"]):not([type="radio"]):not([type="checkbox"]), select, textarea').forEach(function (el) {
            if (el.name) snap.values[el.name] = el.value;
        });
        form.querySelectorAll('input[type="radio"]:checked').forEach(function (el) {
            snap.values[el.name] = el.value;
        });
        form.querySelectorAll('input[type="checkbox"].ju-os-switch-input:not(.ju-os-col-check)').forEach(function (el) {
            snap.checks[el.name] = el.checked;
        });
        form.querySelectorAll('.ju-os-col-check:checked').forEach(function (el) {
            snap.cols.push(el.value);
        });
        return snap;
    }

    function restoreSnapshot(snap) {
        if (!snap) return;
        Object.entries(snap.values).forEach(function ([name, val]) {
            const radios = form.querySelectorAll('input[type="radio"][name="' + name + '"]');
            if (radios.length) {
                radios.forEach(function (r) {
                    r.checked = r.value === val;
                    r.closest('.ju-os-radio-card')?.classList.toggle('selected', r.checked);
                });
                return;
            }
            const el = form.querySelector('[name="' + name + '"]');
            if (el) el.value = val;
        });
        Object.entries(snap.checks).forEach(function ([name, chk]) {
            const el = form.querySelector('input[type="checkbox"][name="' + name + '"]');
            if (el) el.checked = chk;
        });
        form.querySelectorAll('.ju-os-col-check').forEach(function (el) {
            el.checked = snap.cols.includes(el.value);
        });
        currentLogoPreview = snap.logo;
        currentSigPreview = snap.sig;
        currentWmPreview = snap.wm;

        document.querySelectorAll('.ju-os-format-card').forEach(function (c) {
            const isSel = c.getAttribute('data-format-card') === (defaultFmtInput?.value || 'a4');
            c.classList.toggle('selected', isSel);
            c.querySelector('.ju-os-selected-badge')?.classList.toggle('d-none', !isSel);
        });
        document.querySelectorAll('.ju-os-seg-btn').forEach(function (b) {
            b.classList.toggle('active', b.getAttribute('data-bal-fmt') === (dueBalanceInput?.value || 'both'));
        });
        syncNumberingFieldStates();
        syncTaglineCounter();
        syncWatermarkPreview();
        syncDueBalancePreview();
        enforceColumnLimit();
        markDirty(false);
        renderLivePreview();
    }

    function markDirty(dirty) {
        isDirty = dirty;
        if (saveBtn) saveBtn.disabled = !dirty;
        if (saveStateText) {
            saveStateText.innerHTML = dirty ? '&bull; You have unsaved changes' : 'All changes saved';
            saveStateText.className = 'small fw-semibold ' + (dirty ? 'text-warning' : 'text-success');
        }
    }

    window.addEventListener('beforeunload', function (e) {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // Left category switching + full-width toggle for Order Numbering & Terms
    document.querySelectorAll('.ju-os-cat-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const cat = btn.getAttribute('data-os-cat');
            document.querySelectorAll('.ju-os-cat-btn').forEach(function (b) { b.classList.toggle('active', b === btn); });
            document.querySelectorAll('.ju-os-pane').forEach(function (p) {
                p.classList.toggle('d-none', p.getAttribute('data-os-pane') !== cat);
            });
            const hidePreview = (cat === 'numbering' || cat === 'terms');
            if (previewCol) previewCol.classList.toggle('d-none', hidePreview);
            if (centerCol) {
                centerCol.className = hidePreview ? 'col-lg-9 col-xl-10' : 'col-lg-5 col-xl-6';
            }
        });
    });

    // Bill format card selection
    document.querySelectorAll('.ju-os-format-card').forEach(function (card) {
        card.addEventListener('click', function () {
            const fmt = card.getAttribute('data-format-card') || 'a4';
            if (defaultFmtInput) defaultFmtInput.value = fmt;
            document.querySelectorAll('.ju-os-format-card').forEach(function (c) {
                const isSel = c === card;
                c.classList.toggle('selected', isSel);
                c.querySelector('.ju-os-selected-badge')?.classList.toggle('d-none', !isSel);
            });
            enforceColumnLimit();
            markDirty(true);
            renderLivePreview();
        });
    });

    function syncSwitchLabels() {
        form.querySelectorAll('.ju-os-switch-input').forEach(function (inp) {
            const lbl = inp.closest('.ju-switch')?.querySelector('.ju-switch-label');
            if (lbl) lbl.textContent = inp.checked ? 'On' : 'Off';
        });
    }

    function getMaxCols() {
        return defaultFmtInput?.value === 'thermal' ? 6 : 12;
    }

    function enforceColumnLimit() {
        const max = getMaxCols();
        const checked = Array.from(form.querySelectorAll('.ju-os-col-check:checked'));
        if (checked.length > max) {
            checked.slice(max).forEach(function (c) { c.checked = false; });
        }
        const finalCount = form.querySelectorAll('.ju-os-col-check:checked').length;
        if (colSummary) colSummary.textContent = finalCount + ' of 13 columns on · up to ' + max;
        if (colError) colError.classList.toggle('d-none', finalCount > 0);
        syncSwitchLabels();
    }

    const PICKS = {
        simple: ['item_name', 'carat_purity', 'qty', 'gross_wt', 'fine_wt', 'amount'],
        detailed: ['item_name', 'carat_purity', 'qty', 'size', 'gross_wt', 'less_wt', 'net_wt', 'wastage', 'fine_wt', 'making', 'labour', 'amount'],
        karigar: ['item_name', 'carat_purity', 'qty', 'gross_wt', 'wastage', 'fine_wt', 'item_remark'],
        clear: [],
    };

    document.querySelectorAll('.ju-quick-pick').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = btn.getAttribute('data-pick') || 'simple';
            const list = (PICKS[key] || []).slice(0, getMaxCols());
            form.querySelectorAll('.ju-os-col-check').forEach(function (chk) { chk.checked = list.includes(chk.value); });
            if (key === 'karigar') {
                const advChk = form.querySelector('input[name="show_advance_balance"]');
                if (advChk) advChk.checked = false;
            }
            enforceColumnLimit();
            markDirty(true);
            renderLivePreview();
        });
    });

    // Logo, Signature & Watermark File + Demo handlers
    function bindMediaControl(opts) {
        const fileInp = document.getElementById(opts.fileId);
        const removeBtn = document.getElementById(opts.removeId);
        const nameEl = document.getElementById(opts.nameId);
        const thumbWrap = opts.thumbWrapId ? document.getElementById(opts.thumbWrapId) : null;
        const thumbImg = opts.thumbImgId ? document.getElementById(opts.thumbImgId) : null;

        if (fileInp) {
            fileInp.addEventListener('change', function () {
                const f = fileInp.files?.[0];
                if (!f) return;
                if (opts.removeInput) opts.removeInput.value = '0';
                if (opts.demoInput) opts.demoInput.value = '';
                document.querySelectorAll('.ju-os-demo-pill[data-demo-target="' + opts.target + '"]').forEach(function (p) { p.classList.remove('active'); });
                const url = URL.createObjectURL(f);
                opts.setPreview(url);
                if (nameEl) nameEl.textContent = f.name;
                if (removeBtn) removeBtn.classList.remove('d-none');
                if (thumbWrap && thumbImg) {
                    thumbImg.src = url;
                    thumbWrap.classList.remove('d-none');
                }
                if (opts.onUpdate) opts.onUpdate();
                markDirty(true);
                renderLivePreview();
            });
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                if (opts.removeInput) opts.removeInput.value = '1';
                if (opts.demoInput) opts.demoInput.value = '';
                if (fileInp) fileInp.value = '';
                document.querySelectorAll('.ju-os-demo-pill[data-demo-target="' + opts.target + '"]').forEach(function (p) { p.classList.remove('active'); });
                opts.setPreview('');
                if (nameEl) nameEl.textContent = opts.emptyText;
                removeBtn.classList.add('d-none');
                if (thumbWrap) thumbWrap.classList.add('d-none');
                if (opts.onUpdate) opts.onUpdate();
                markDirty(true);
                renderLivePreview();
            });
        }

        document.querySelectorAll('.ju-os-demo-pill[data-demo-target="' + opts.target + '"]').forEach(function (pill) {
            pill.addEventListener('click', function () {
                const key = pill.getAttribute('data-demo-key') || '';
                const url = cfg.demoAssets?.[key] || '';
                if (!url) return;
                if (opts.removeInput) opts.removeInput.value = '0';
                if (opts.demoInput) opts.demoInput.value = key;
                if (fileInp) fileInp.value = '';
                document.querySelectorAll('.ju-os-demo-pill[data-demo-target="' + opts.target + '"]').forEach(function (p) {
                    p.classList.toggle('active', p === pill);
                });
                opts.setPreview(url);
                if (nameEl) nameEl.textContent = pill.textContent.trim() + ' (demo)';
                if (removeBtn) removeBtn.classList.remove('d-none');
                if (thumbWrap && thumbImg) {
                    thumbImg.src = url;
                    thumbWrap.classList.remove('d-none');
                }
                if (opts.onUpdate) opts.onUpdate();
                markDirty(true);
                renderLivePreview();
            });
        });
    }

    bindMediaControl({
        target: 'logo',
        fileId: 'osLogoFileInput',
        removeId: 'osRemoveLogoBtn',
        nameId: 'osLogoFileName',
        thumbWrapId: 'osLogoThumbWrap',
        thumbImgId: 'osLogoThumbImg',
        removeInput: removeLogoInput,
        demoInput: logoDemoInput,
        emptyText: 'Choose logo file',
        setPreview: function (u) { currentLogoPreview = u; },
    });

    bindMediaControl({
        target: 'signature',
        fileId: 'osSigFileInput',
        removeId: 'osRemoveSigBtn',
        nameId: 'osSigFileName',
        thumbWrapId: 'osSigThumbWrap',
        thumbImgId: 'osSigThumbImg',
        removeInput: removeSigInput,
        demoInput: sigDemoInput,
        emptyText: 'Choose signature file',
        setPreview: function (u) { currentSigPreview = u; },
    });

    function syncWatermarkPreview() {
        const opacity = Math.max(1, Math.min(100, parseInt(document.getElementById('osWmOpacitySlider')?.value || '6', 10) || 6));
        const badge = document.getElementById('osWmOpacityBadge');
        if (badge) badge.textContent = opacity + '%';
        const box = document.getElementById('osWmPreviewBox');
        if (box) {
            box.innerHTML = currentWmPreview
                ? '<img src="' + currentWmPreview + '" alt="Watermark" style="max-width:75%;max-height:75%;opacity:' + (opacity / 100) + ';">'
                : '<span class="text-muted small"><i class="bi bi-info-circle me-1"></i>No watermark added yet</span>';
        }
    }

    bindMediaControl({
        target: 'watermark',
        fileId: 'osWmFileInput',
        removeId: 'osRemoveWmBtn',
        nameId: 'osWmFileName',
        removeInput: removeWmInput,
        demoInput: wmDemoInput,
        emptyText: 'Choose watermark file',
        setPreview: function (u) { currentWmPreview = u; },
        onUpdate: syncWatermarkPreview,
    });

    document.getElementById('osWmOpacitySlider')?.addEventListener('input', function () {
        syncWatermarkPreview();
        markDirty(true);
        renderLivePreview();
    });

    // Shop Tagline (max 5 words)
    const taglineInput = document.getElementById('osTaglineInput');
    function syncTaglineCounter() {
        if (!taglineInput) return;
        const words = taglineInput.value.trim() ? taglineInput.value.trim().split(/\s+/) : [];
        if (words.length > 5) {
            taglineInput.value = words.slice(0, 5).join(' ');
        }
        const finalWords = taglineInput.value.trim() ? taglineInput.value.trim().split(/\s+/).length : 0;
        const badge = document.getElementById('osTaglineWordCount');
        if (badge) badge.textContent = finalWords + ' / 5 words';
    }
    if (taglineInput) {
        taglineInput.addEventListener('input', syncTaglineCounter);
    }

    // Order Numbering Mode + Live Preview
    function syncNumberingFieldStates() {
        const mode = form.querySelector('input[name="numbering_mode"]:checked')?.value || 'simple';
        form.querySelectorAll('.ju-os-radio-card').forEach(function (lbl) {
            lbl.classList.toggle('selected', lbl.querySelector('input')?.checked);
        });
        const prefixEl = document.getElementById('osPrefixInput');
        const sepEl = document.getElementById('osSeparatorInput');
        const fyEl = document.getElementById('osFyFormatInput');
        if (prefixEl) prefixEl.disabled = mode === 'numeric';
        if (sepEl) sepEl.disabled = mode === 'numeric' || mode === 'financial_year';
        if (fyEl) fyEl.disabled = mode !== 'financial_year';
    }

    function updateOrderNumberPreview() {
        const mode = form.querySelector('input[name="numbering_mode"]:checked')?.value || 'simple';
        const prefix = (document.getElementById('osPrefixInput')?.value || 'ORD').toUpperCase();
        const sep = document.getElementById('osSeparatorInput')?.value ?? '-';
        const pad = Math.max(3, Math.min(6, parseInt(document.getElementById('osPaddingInput')?.value || '5', 10) || 5));
        const nextNum = Math.max(1, parseInt(document.getElementById('osNextNumInput')?.value || '1', 10) || 1);
        const fyFmt = document.getElementById('osFyFormatInput')?.value || 'full';
        const fyStr = fyFmt === 'short' ? (cfg.fyShort || '26-27') : (cfg.fyFull || '2026-27');
        const padded = String(nextNum).padStart(pad, '0');

        let formatted = prefix + sep + padded;
        if (mode === 'numeric') formatted = padded;
        else if (mode === 'financial_year') formatted = prefix + '/' + fyStr + '/' + padded;

        const el = document.getElementById('osOrderNumberPreview');
        if (el) el.textContent = formatted;
        return formatted;
    }

    // Segmented Due Balance Format
    function syncDueBalancePreview() {
        const fmt = dueBalanceInput?.value || 'both';
        const el = document.getElementById('osDueBalancePreview');
        if (!el) return;
        if (fmt === 'metal_only') el.textContent = '10.000 gm Gold Due';
        else if (fmt === 'rupee_only') el.textContent = '₹1,00,000.00 Due';
        else el.textContent = '10.000 gm Gold Due (₹1,00,000.00)';
    }

    document.querySelectorAll('.ju-os-seg-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const fmt = btn.getAttribute('data-bal-fmt') || 'both';
            if (dueBalanceInput) dueBalanceInput.value = fmt;
            document.querySelectorAll('.ju-os-seg-btn').forEach(function (b) { b.classList.toggle('active', b === btn); });
            syncDueBalancePreview();
            markDirty(true);
            renderLivePreview();
        });
    });

    function renderLivePreview() {
        if (!previewSheet) return;
        const fmt = defaultFmtInput?.value || 'a4';
        const title = form.querySelector('[name="receipt_title"]')?.value || 'ORDER RECEIPT';
        const showHeader = form.querySelector('[name="show_shop_header"]')?.checked ?? true;
        const showLogo = form.querySelector('[name="show_logo"]')?.checked ?? true;
        const showUrgent = form.querySelector('[name="show_urgent_tag"]')?.checked ?? true;
        const showAdv = form.querySelector('[name="show_advance_balance"]')?.checked ?? true;
        const showRemark = form.querySelector('[name="show_order_remark"]')?.checked ?? true;
        const showSigs = form.querySelector('[name="show_signature_lines"]')?.checked ?? true;
        const shopName = form.querySelector('[name="shop_name"]')?.value || 'JUST UDHARI';
        const tagline = taglineInput?.value || '';
        const wmOpacity = Math.max(1, Math.min(100, parseInt(document.getElementById('osWmOpacitySlider')?.value || '6', 10) || 6));
        const ordNo = updateOrderNumberPreview();

        const cols = Array.from(form.querySelectorAll('.ju-os-col-check:checked')).map(function (c) {
            return cfg.allColumns?.[c.value]?.label || c.value;
        });

        previewSheet.classList.toggle('ju-os-preview-thermal', fmt === 'thermal');

        if (fmt === 'thermal') {
            const balFmt = dueBalanceInput?.value || 'both';
            const balTxt = balFmt === 'metal_only' ? '10.000 g Gold' : (balFmt === 'rupee_only' ? '₹5,17,290' : '10.000 g (₹5,17,290)');
            const phone = form.querySelector('[name="shop_phone"]')?.value || '7898420120';
            const addr = form.querySelector('[name="shop_address"]')?.value || 'Bhopal';
            const thankMsg = form.querySelector('[name="thank_you_message"]')?.value || 'Visit again';
            previewSheet.innerHTML =
                (showHeader ? '<div style="text-align:center;font-size:8px;"><strong style="font-size:9.5px;">' + shopName + '</strong>' + (tagline ? '<br><span>' + tagline + '</span>' : '') + '<br>' + addr + '<br>Ph ' + phone + '</div><div style="border-top:1px dashed #6B7280;margin:4px 0;"></div>' : '') +
                '<div style="text-align:center;font-weight:700;font-size:8.5px;">' + title.toUpperCase() + (showUrgent ? ' <span style="border:1px solid #111;padding:0 3px;font-size:7px;">URGENT</span>' : '') + '</div>' +
                '<div style="border-top:1px dashed #6B7280;margin:4px 0;"></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:7px;"><span>No: <strong>' + ordNo + '</strong></span><span>Date: 28 Nov 2026</span></div>' +
                '<div style="font-size:7px;">Name: <strong>Arjun Singh</strong></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:7px;"><span>Mob: 99070 12388</span><span>Due: 02 Dec 2026</span></div>' +
                '<div style="border-top:1px dashed #6B7280;margin:4px 0;"></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:7.5px;font-weight:700;border-bottom:1px dashed #6B7280;padding-bottom:2px;"><span>Item</span><span>Amount</span></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:7.5px;padding-top:3px;"><span>1. Rope chain</span><span>₹2,08,892</span></div>' +
                '<div style="font-size:6.5px;color:#4B5563;padding-left:8px;border-bottom:1px dotted #D1D5DB;padding-bottom:3px;">22K · Qty 1 · Gr 14.500 · Fine 13.624</div>' +
                '<div style="display:flex;justify-content:space-between;font-size:7.5px;padding-top:3px;"><span>2. Kada</span><span>₹3,07,644</span></div>' +
                '<div style="font-size:6.5px;color:#4B5563;padding-left:8px;">22K · Qty 2 · Gr 22.000 · Fine 19.984</div>' +
                (showAdv ? '<div style="border-top:1px dashed #6B7280;margin:4px 0;"></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:8px;font-weight:700;"><span>Total</span><span>₹6,13,066</span></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:7px;padding-left:8px;"><span>Cash</span><span>₹20,000</span></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:7px;padding-left:8px;"><span>Online · SBI</span><span>₹25,000</span></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:7.5px;font-weight:700;"><span>Advance</span><span>₹95,776</span></div>' +
                '<div style="display:flex;justify-content:space-between;font-size:8px;font-weight:700;"><span>Balance</span><span>' + balTxt + '</span></div>' : '') +
                (showRemark ? '<div style="font-size:6.8px;margin-top:4px;">Remark: Wedding set - urgent</div>' : '') +
                (showSigs ? '<div style="font-size:7px;margin-top:8px;">Sign: _________________</div>' : '') +
                '<div style="text-align:center;font-size:7px;font-weight:700;margin-top:6px;">Thank you · ' + thankMsg + '</div>';
            return;
        }

        const logoHtml = showLogo
            ? (currentLogoPreview
                ? '<img src="' + currentLogoPreview + '" style="width:24px;height:24px;object-fit:contain;border-radius:4px;">'
                : '<span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:5px;background:#FF7900;color:#fff;font-weight:700;font-size:9px;">JU</span>')
            : '';

        const headerHtml = showHeader
            ? '<div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #FF7900;padding-bottom:6px;margin-bottom:6px;">' +
              '<div style="display:flex;gap:6px;align-items:center;">' + logoHtml +
              '<div><div style="font-weight:700;font-size:9.5px;color:#9A3412;">' + shopName + '</div>' +
              (tagline ? '<div style="font-size:7px;color:#9A3412;font-style:italic;">' + tagline + '</div>' : '') +
              '</div></div>' +
              '<div style="text-align:right;"><div style="font-weight:700;font-size:9.5px;">' + title.toUpperCase() + '</div>' +
              (showUrgent ? '<span style="border:1px solid #DC2626;color:#DC2626;font-size:6.5px;padding:0 4px;border-radius:3px;font-weight:700;">URGENT</span>' : '') +
              '</div></div>'
            : '<div style="text-align:right;border-bottom:2px solid #FF7900;padding-bottom:4px;margin-bottom:6px;font-weight:700;font-size:9.5px;">' + title.toUpperCase() + '</div>';

        const ths = cols.map(function (l) { return '<th style="padding:3px;background:#FFF3E6;color:#9A3412;font-size:6.5px;">' + l + '</th>'; }).join('');
        const tds = cols.map(function (_, idx) { return '<td style="padding:3px;font-size:6.8px;border-bottom:1px solid #F1F5F9;">' + (idx === 0 ? 'Rope chain' : '—') + '</td>'; }).join('');
        const wmOverlay = currentWmPreview
            ? '<img src="' + currentWmPreview + '" style="position:absolute;top:42%;left:50%;transform:translate(-50%,-50%);max-width:110px;max-height:110px;opacity:' + (wmOpacity / 100) + ';pointer-events:none;">'
            : '';
        const sigImgHtml = currentSigPreview
            ? '<img src="' + currentSigPreview + '" style="max-height:18px;max-width:64px;display:block;margin:0 auto 2px;">'
            : '';

        previewSheet.innerHTML =
            '<div style="position:relative;">' + wmOverlay +
            headerHtml +
            '<div style="display:flex;justify-content:space-between;font-size:7.2px;margin-bottom:6px;color:#334155;">' +
            '<div><strong>Arjun Singh (Sample)</strong><br><span style="color:#64748B;">9907012388</span></div>' +
            '<div style="text-align:right;"><strong>' + ordNo + '</strong><br><span style="color:#64748B;">Sample Preview</span></div></div>' +
            '<table style="width:100%;border-collapse:collapse;margin-bottom:6px;"><thead><tr>' + ths + '</tr></thead><tbody><tr>' + tds + '</tr></tbody></table>' +
            (showAdv ? '<div style="display:flex;justify-content:space-between;font-size:7.2px;background:#FFFBF7;border:1px solid #FDE68A;border-radius:4px;padding:4px 6px;margin-bottom:5px;"><span>Total: <strong>₹6,13,066</strong></span><span style="color:#16A34A;">Paid: ₹95,776</span><span style="color:#DC2626;">Due: ₹5,17,290</span></div>' : '') +
            (showRemark ? '<div style="font-size:6.8px;color:#64748B;margin-bottom:5px;">Remark: Wedding set - urgent delivery</div>' : '') +
            (showSigs ? '<div style="display:flex;justify-content:space-between;align-items:flex-end;font-size:6.5px;color:#64748B;margin-top:14px;"><span>Customer sign</span><span style="text-align:center;">' + sigImgHtml + 'Authorised sign</span></div>' : '') +
            '</div>';
    }

    form.querySelectorAll('.ju-os-watch').forEach(function (el) {
        el.addEventListener(el.type === 'checkbox' || el.type === 'radio' || el.tagName === 'SELECT' ? 'change' : 'input', function () {
            if (el.classList.contains('ju-os-col-check')) enforceColumnLimit();
            else syncSwitchLabels();
            syncNumberingFieldStates();
            markDirty(true);
            renderLivePreview();
        });
    });

    if (discardBtn) {
        discardBtn.addEventListener('click', function () {
            restoreSnapshot(savedSnapshot);
            window.JU?.notify?.info('Unsaved changes discarded.');
        });
    }

    function openPdfPreviewInNewTab() {
        const params = new URLSearchParams();
        const fd = new FormData(form);
        fd.forEach(function (v, k) {
            if (k === '_token' || k === '_method' || k === 'logo' || k === 'signature' || k === 'watermark') return;
            params.append(k, String(v));
        });
        form.querySelectorAll('input[type="checkbox"].ju-os-switch-input:not(.ju-os-col-check)').forEach(function (chk) {
            if (!chk.checked) params.set(chk.name, '0');
        });
        window.open((cfg.previewUrl || '/orders/settings/preview') + '?' + params.toString(), '_blank', 'noopener');
    }

    document.getElementById('osTopPreviewBtn')?.addEventListener('click', openPdfPreviewInNewTab);
    document.getElementById('osBottomPreviewBtn')?.addEventListener('click', openPdfPreviewInNewTab);

    // Security MPIN Modal Workflow
    const mpinBoxes = Array.from(document.querySelectorAll('#osMpinBoxes .ju-mpin-box'));
    const mpinVerifyBtn = document.getElementById('osMpinVerifyBtn');
    const mpinErrorEl = document.getElementById('osMpinError');
    const mpinToggleBtn = document.getElementById('osMpinToggleBtn');
    let mpinVisible = false;

    function getMpinValue() {
        return mpinBoxes.map(function (b) { return b.value; }).join('');
    }

    function clearMpinBoxes(focusFirst) {
        mpinBoxes.forEach(function (b) {
            b.value = '';
            b.classList.remove('is-invalid');
        });
        if (mpinVerifyBtn) mpinVerifyBtn.disabled = true;
        if (focusFirst && mpinBoxes[0]) mpinBoxes[0].focus();
    }

    function showMpinError(msg) {
        mpinBoxes.forEach(function (b) { b.classList.add('is-invalid'); });
        if (mpinErrorEl) {
            mpinErrorEl.textContent = msg;
            mpinErrorEl.classList.remove('d-none');
        }
    }

    function hideMpinError() {
        mpinBoxes.forEach(function (b) { b.classList.remove('is-invalid'); });
        if (mpinErrorEl) {
            mpinErrorEl.textContent = '';
            mpinErrorEl.classList.add('d-none');
        }
    }

    if (mpinToggleBtn) {
        mpinToggleBtn.addEventListener('click', function () {
            mpinVisible = !mpinVisible;
            mpinBoxes.forEach(function (b) { b.type = mpinVisible ? 'text' : 'password'; });
            const lbl = mpinToggleBtn.querySelector('span');
            if (lbl) lbl.textContent = mpinVisible ? 'Hide MPIN' : 'Show MPIN';
        });
    }

    mpinBoxes.forEach(function (box, idx) {
        box.addEventListener('input', function () {
            const digit = box.value.replace(/\D/g, '').slice(-1);
            box.value = digit;
            hideMpinError();
            if (digit && idx < mpinBoxes.length - 1) {
                mpinBoxes[idx + 1].focus();
            }
            if (mpinVerifyBtn) mpinVerifyBtn.disabled = getMpinValue().length !== 4;
        });

        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !box.value && idx > 0) {
                mpinBoxes[idx - 1].focus();
                mpinBoxes[idx - 1].value = '';
                if (mpinVerifyBtn) mpinVerifyBtn.disabled = true;
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                mpinBoxes[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx < mpinBoxes.length - 1) {
                mpinBoxes[idx + 1].focus();
            } else if (e.key === 'Enter' && getMpinValue().length === 4 && mpinVerifyBtn && !mpinVerifyBtn.disabled) {
                mpinVerifyBtn.click();
            }
        });

        box.addEventListener('paste', function (e) {
            e.preventDefault();
            const pasted = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 4);
            if (!pasted) return;
            pasted.split('').forEach(function (ch, pIdx) {
                if (mpinBoxes[pIdx]) mpinBoxes[pIdx].value = ch;
            });
            hideMpinError();
            const nextIdx = Math.min(pasted.length, mpinBoxes.length - 1);
            mpinBoxes[nextIdx]?.focus();
            if (mpinVerifyBtn) mpinVerifyBtn.disabled = getMpinValue().length !== 4;
        });
    });

    document.getElementById('osMpinModal')?.addEventListener('shown.bs.modal', function () {
        hideMpinError();
        clearMpinBoxes(true);
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (form.querySelectorAll('.ju-os-col-check:checked').length === 0) {
            if (colError) colError.classList.remove('d-none');
            window.JU?.notify?.error('Please enable at least one receipt column.');
            return;
        }
        if (!isDirty) return;
        window.JU?.modal?.show('osMpinModal');
    });

    if (mpinVerifyBtn) {
        mpinVerifyBtn.addEventListener('click', async function () {
            const mpin = getMpinValue();
            if (!/^\d{4}$/.test(mpin)) {
                showMpinError('Please enter a valid 4-digit Security MPIN.');
                return;
            }
            if (form.dataset.submitting === '1') return;
            form.dataset.submitting = '1';
            mpinVerifyBtn.disabled = true;

            try {
                const fd = new FormData(form);
                fd.set('security_mpin', mpin);
                const res = await window.JU.ajax.post(form.action, fd);

                if (res.ok && res.data?.success) {
                    if (res.data.data?.logo_url) currentLogoPreview = res.data.data.logo_url;
                    if (res.data.data?.signature_url) currentSigPreview = res.data.data.signature_url;
                    if (res.data.data?.watermark_url) currentWmPreview = res.data.data.watermark_url;
                    if (removeLogoInput) removeLogoInput.value = '0';
                    if (removeSigInput) removeSigInput.value = '0';
                    if (removeWmInput) removeWmInput.value = '0';
                    if (res.data.data?.has_mpin) {
                        const titleEl = document.getElementById('osMpinTitle');
                        const descEl = document.getElementById('osMpinDesc');
                        if (titleEl) titleEl.textContent = 'Confirm Security MPIN';
                        if (descEl) descEl.textContent = 'Enter your 4-digit Security MPIN to apply and save your order settings.';
                    }
                    window.JU?.modal?.hide('osMpinModal');
                    savedSnapshot = captureSnapshot();
                    markDirty(false);
                    window.JU?.notify?.success(res.data.message || 'Order settings saved.');
                    renderLivePreview();
                } else if (res.status === 422 && res.data?.errors?.security_mpin) {
                    const msg = res.data.errors.security_mpin[0] || 'Incorrect Security MPIN. Please try again.';
                    clearMpinBoxes(true);
                    showMpinError(msg);
                } else if (res.status === 429) {
                    const msg = res.data?.message || 'Too many incorrect MPIN attempts.';
                    clearMpinBoxes(true);
                    showMpinError(msg);
                } else if (res.status === 422 && res.data?.errors) {
                    window.JU?.modal?.hide('osMpinModal');
                    const firstMsg = Object.values(res.data.errors).flat()[0] || 'Validation failed.';
                    window.JU?.notify?.error(firstMsg);
                } else {
                    showMpinError(res.data?.message || 'Unable to verify MPIN.');
                }
            } finally {
                form.dataset.submitting = '0';
                mpinVerifyBtn.disabled = getMpinValue().length !== 4;
            }
        });
    }

    syncNumberingFieldStates();
    syncTaglineCounter();
    syncWatermarkPreview();
    syncDueBalancePreview();
    enforceColumnLimit();
    renderLivePreview();
    savedSnapshot = captureSnapshot();
    markDirty(false);
});
