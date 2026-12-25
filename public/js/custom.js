document.addEventListener('DOMContentLoaded', function () {
    const esc = function (v) {
        const div = document.createElement('div');
        div.textContent = v == null ? '' : String(v);
        return div.innerHTML;
    };

    const num = function (val, fallback) {
        const parsed = parseFloat(val);
        return Number.isFinite(parsed) && parsed >= 0 ? parsed : (fallback || 0);
    };

    // Sidebar toggle
    const sidebar = document.getElementById('erpSidebar');
    const backdrop = document.getElementById('erpSidebarBackdrop');
    const toggleBtn = document.getElementById('erpSidebarToggle');

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
    }

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            if (backdrop) backdrop.classList.toggle('show');
        });
    }
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Ctrl + K global search shortcut
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            const globalInput = document.getElementById('erpGlobalSearchInput');
            if (globalInput) {
                e.preventDefault();
                globalInput.focus();
                globalInput.select();
            }
        }
    });

    // Desktop collapsible sidebar toggle with localStorage persistence
    const desktopSidebarToggle = document.getElementById('erpDesktopSidebarToggle');
    function syncSidebarToggleLabel() {
        if (!desktopSidebarToggle || !sidebar) return;
        const isCollapsed = sidebar.classList.contains('collapsed');
        const label = desktopSidebarToggle.querySelector('.erp-side-label');
        if (label) label.textContent = isCollapsed ? 'Expand Menu' : 'Collapse Menu';
        desktopSidebarToggle.setAttribute('title', isCollapsed ? 'Expand Menu' : 'Collapse Menu');
        desktopSidebarToggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
    }

    if (desktopSidebarToggle && sidebar) {
        syncSidebarToggleLabel();
        desktopSidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('ju_sidebar_collapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
            syncSidebarToggleLabel();
        });
    }

    const V = window.JU?.validation;
    const C = window.JU?.calc;
    const setInlineError = function (el, msg) { if (V) V.setInlineError(el, msg); };
    const clearInlineError = function (el, markValid) { if (V) V.clearInlineError(el, markValid); };

    // Phone Number Input Restrictions (digits only, max 10 digits, Indian 6-9 start)
    document.querySelectorAll('.ju-phone-input').forEach(function (phoneInput) {
        phoneInput.addEventListener('input', function () {
            const cleaned = V ? V.sanitizePhone(phoneInput.value) : phoneInput.value.replace(/\D/g, '').slice(0, 10);
            if (phoneInput.value !== cleaned) phoneInput.value = cleaned;
            if (V ? V.isValidIndianPhone(cleaned) : /^[6-9]\d{9}$/.test(cleaned)) {
                clearInlineError(phoneInput, true);
            } else {
                clearInlineError(phoneInput, false);
            }
        });
        phoneInput.addEventListener('blur', function () {
            const v = phoneInput.value.trim();
            if (v !== '' && !(V ? V.isValidIndianPhone(v) : /^[6-9]\d{9}$/.test(v))) {
                setInlineError(phoneInput, 'Please enter a valid 10-digit mobile number.');
            }
        });
    });

    // Frontend Inline Validation on Order Form & Double-Click Prevention
    const orderFormEl = document.getElementById('juOrderForm');
    if (orderFormEl) {
        orderFormEl.addEventListener('submit', function (e) {
            let hasError = false;
            const phoneEl = document.getElementById('juCustomerPhone');
            const nameEl = document.getElementById('juCustomerName');
            const oDateEl = document.getElementById('juOrderDate');
            const dDateEl = document.getElementById('juDeliveryDate');

            if (nameEl) {
                if (!nameEl.value.trim()) {
                    setInlineError(nameEl, 'Customer name is required.');
                    hasError = true;
                } else {
                    clearInlineError(nameEl, true);
                }
            }

            if (phoneEl) {
                const p = phoneEl.value.replace(/\D/g, '').slice(0, 10);
                phoneEl.value = p;
                if (!/^[6-9]\d{9}$/.test(p)) {
                    setInlineError(phoneEl, 'Please enter a valid 10-digit mobile number.');
                    hasError = true;
                } else {
                    clearInlineError(phoneEl, true);
                }
            }

            if (oDateEl && dDateEl && dDateEl.value && oDateEl.value && dDateEl.value < oDateEl.value) {
                setInlineError(dDateEl, 'Delivery date cannot be before order date.');
                hasError = true;
            } else if (dDateEl) {
                clearInlineError(dDateEl, false);
            }

            orderFormEl.querySelectorAll('.ju-item-block').forEach(function (block) {
                const purityEl = block.querySelector('.ju-purity-input');
                const qtyEl = block.querySelector('.ju-qty-input');
                const grossEl = block.querySelector('.ju-gross-input');
                const lessEl = block.querySelector('.ju-less-input');

                if (purityEl) {
                    const pv = parseFloat(purityEl.value || '0');
                    if (isNaN(pv) || pv < 0 || pv > 100) {
                        setInlineError(purityEl, 'Purity cannot exceed 100%.');
                        hasError = true;
                    } else clearInlineError(purityEl, false);
                }
                if (qtyEl) {
                    const qv = parseInt(qtyEl.value || '0', 10);
                    if (isNaN(qv) || qv < 1) {
                        setInlineError(qtyEl, 'Quantity must be greater than zero.');
                        hasError = true;
                    } else clearInlineError(qtyEl, false);
                }
                if (grossEl && lessEl) {
                    const gv = parseFloat(grossEl.value || '0');
                    const lv = parseFloat(lessEl.value || '0');
                    if (gv < 0) {
                        setInlineError(grossEl, 'Weight cannot be negative.');
                        hasError = true;
                    } else clearInlineError(grossEl, false);
                    if (lv < 0 || lv > gv) {
                        setInlineError(lessEl, 'Less weight cannot exceed gross weight.');
                        hasError = true;
                    } else clearInlineError(lessEl, false);
                }
            });

            orderFormEl.querySelectorAll('.ju-online-row').forEach(function (row) {
                const amtEl = row.querySelector('.ju-online-amount');
                const modeEl = row.querySelector('select[name$="[payment_mode]"]');
                const amt = parseFloat(amtEl?.value || '0') || 0;
                if (amt > 0 && modeEl && !modeEl.value.trim()) {
                    setInlineError(modeEl, 'Please select a valid bank account.');
                    hasError = true;
                } else if (modeEl) {
                    clearInlineError(modeEl, false);
                }
            });

            if (typeof commitActivePaneEntry === 'function' && !commitActivePaneEntry()) {
                e.preventDefault();
                return;
            }

            if (hasError) {
                e.preventDefault();
                return;
            }

            if (orderFormEl.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }

            orderFormEl.querySelectorAll('.ju-item-id, input[name^="online_advances"][name$="[id]"]').forEach(function (inp) {
                const parsed = parseInt(inp.value, 10);
                if (Number.isInteger(parsed) && parsed > 0) {
                    inp.value = String(parsed);
                    inp.disabled = false;
                } else {
                    inp.value = '';
                    inp.disabled = true;
                }
            });

            if (window.JU?.ajax) {
                e.preventDefault();
                orderFormEl.dataset.submitting = '1';
                const submitter = e.submitter;
                const formData = new FormData(orderFormEl);
                if (submitter && submitter.name) {
                    formData.set(submitter.name, submitter.value);
                }

                (async function () {
                    const res = await window.JU.ajax.post(orderFormEl.action, formData);
                    orderFormEl.dataset.submitting = '0';
                    if (res.ok && res.data?.success) {
                        window.JU.modal?.hide('orderFormModal');
                        window.JU.notify?.success(res.data.message || 'Order saved successfully.');
                        const printUrl = res.data?.data?.print_url;
                        if (printUrl) {
                            window.open(printUrl, '_blank');
                        }
                        await refreshOrderDashboard();
                    } else if (res.status === 422 && res.data?.errors) {
                        let firstInvalidEl = null;
                        Object.entries(res.data.errors).forEach(function ([field, msgs]) {
                            const msg = Array.isArray(msgs) ? msgs[0] : msgs;
                            const bracketName = field.replace(/\.(\d+|\w+)/g, '[$1]');
                            const el = orderFormEl.querySelector('[name="' + bracketName + '"]') || orderFormEl.querySelector('[name="' + field + '"]');
                            if (el) {
                                setInlineError(el, msg);
                                const collapseEl = el.closest('.accordion-collapse');
                                if (collapseEl && !collapseEl.classList.contains('show') && window.bootstrap?.Collapse) {
                                    window.bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false }).show();
                                }
                                if (!firstInvalidEl) firstInvalidEl = el;
                            }
                        });
                        if (firstInvalidEl && typeof firstInvalidEl.focus === 'function') {
                            firstInvalidEl.focus();
                        }
                        const firstMsg = Object.values(res.data.errors).flat()[0] || 'Validation failed.';
                        window.JU.notify?.error(firstMsg);
                    } else {
                        window.JU.notify?.error(res.data?.message || 'Unable to save order.');
                    }
                })();
                return;
            }

            orderFormEl.dataset.submitting = '1';
        });
    }

    // Dashboard table filter
    const searchInput = document.getElementById('dashboardTableSearch');
    const statusFilter = document.getElementById('dashboardStatusFilter');
    const tableBody = document.getElementById('dashboardTableBody');

    function filterDashboardTable() {
        if (!tableBody) return;
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const status = statusFilter ? statusFilter.value.trim().toLowerCase() : '';
        tableBody.querySelectorAll('tr[data-row="true"]').forEach(function (row) {
            const text = row.textContent.toLowerCase();
            const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
            row.style.display = (query === '' || text.includes(query)) && (status === '' || rowStatus === status) ? '' : 'none';
        });
    }
    if (searchInput) searchInput.addEventListener('input', filterDashboardTable);
    if (statusFilter) statusFilter.addEventListener('change', filterDashboardTable);

    // Centralized Order Management Dashboard Refresh (async/await + AbortController + Sequence ID)
    const tabButtons = document.querySelectorAll('.erp-tab-pill[data-erp-tab]');
    const orderSearchInput = document.getElementById('orderSearchInput');
    const filterForm = document.getElementById('ordersFilterForm');
    const activeTabInput = document.getElementById('ordersActiveTabInput');
    const tableContainer = document.getElementById('ordersTableContainer');

    let currentTab = activeTabInput?.value || 'all';
    tabButtons.forEach(function (btn) {
        if (btn.classList.contains('active')) {
            currentTab = btn.getAttribute('data-erp-tab') || 'all';
        }
    });

    const TAB_LABELS = {
        all: 'All Orders',
        karigar_work: 'Karigar Work',
        purchase_pending: 'Purchase Pending',
        ready_for_sale: 'Ready for Sale',
        delivery_completed: 'Delivered Orders',
    };

    let dashboardRefreshSeq = 0;
    let dashboardAbortCtrl = null;
    let filterSearchTimer = null;

    async function refreshOrderDashboard(overrides = {}) {
        const dashUrl = window.JU_ORDER_CONFIG?.dashboardDataUrl;
        if (!dashUrl || !tableContainer) return;

        const seq = ++dashboardRefreshSeq;
        if (dashboardAbortCtrl) dashboardAbortCtrl.abort();
        dashboardAbortCtrl = new AbortController();

        if (overrides.tab !== undefined) {
            currentTab = overrides.tab;
            if (activeTabInput) activeTabInput.value = currentTab;
            tabButtons.forEach(function (b) {
                b.classList.toggle('active', b.getAttribute('data-erp-tab') === currentTab);
            });
        }

        const params = new URLSearchParams();
        if (filterForm) {
            new FormData(filterForm).forEach(function (v, k) {
                if (String(v).trim() !== '') params.set(k, String(v));
            });
        }
        params.set('tab', currentTab);
        const perPageEl = tableContainer.querySelector('.ju-per-page-select');
        if (overrides.per_page) params.set('per_page', String(overrides.per_page));
        else if (perPageEl?.value) params.set('per_page', perPageEl.value);

        if (overrides.page) params.set('page', String(overrides.page));

        try {
            const resp = await fetch(dashUrl + '?' + params.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Cache-Control': 'no-cache',
                },
                signal: dashboardAbortCtrl.signal,
            });
            const json = await resp.json();
            if (seq !== dashboardRefreshSeq || !json?.success || !json?.data) return;

            const d = json.data;
            closeAllRowActionDropdowns();
            tableContainer.innerHTML = d.table_html || '';

            if (d.counts) {
                Object.entries(d.counts).forEach(function ([key, countVal]) {
                    const cardCount = document.querySelector('[data-summary-key="' + key + '"] .erp-summary-count');
                    if (cardCount) cardCount.textContent = String(countVal);
                    const tabSpan = document.querySelector('.erp-tab-pill[data-erp-tab="' + key + '"] span');
                    if (tabSpan && TAB_LABELS[key]) {
                        tabSpan.textContent = TAB_LABELS[key] + ' (' + countVal + ')';
                    }
                });
                const gSum = document.getElementById('globalSummaryCount');
                if (gSum && d.counts.all !== undefined) gSum.textContent = String(d.counts.all);
            }
            const gDel = document.getElementById('globalDeletedCount');
            if (gDel && d.deleted_count !== undefined) gDel.textContent = String(d.deleted_count);

            const cleanUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
            window.history.replaceState({}, '', cleanUrl);
        } catch (err) {
            if (err?.name !== 'AbortError') {
                window.JU?.notify?.error('Unable to refresh order dashboard.');
            }
        }
    }
    window.JU = window.JU || {};
    window.JU.refreshOrderDashboard = refreshOrderDashboard;

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const nextTab = btn.getAttribute('data-erp-tab') || 'all';
            const statusSel = filterForm?.querySelector('select[name="status"]');
            if (statusSel) statusSel.value = '';
            refreshOrderDashboard({ tab: nextTab, page: 1 });
        });
    });

    if (filterForm) {
        filterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            refreshOrderDashboard({ page: 1 });
        });
    }

    if (orderSearchInput) {
        orderSearchInput.addEventListener('input', function () {
            clearTimeout(filterSearchTimer);
            filterSearchTimer = setTimeout(function () {
                refreshOrderDashboard({ page: 1 });
            }, 250);
        });
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('#juEmptyClearFiltersBtn')) {
            if (filterForm) filterForm.reset();
            const statusSel = filterForm?.querySelector('select[name="status"]');
            if (statusSel) statusSel.value = '';
            refreshOrderDashboard({ tab: 'all', page: 1 });
        }
    });

    document.getElementById('ordersFilterResetBtn')?.addEventListener('click', function (e) {
        e.preventDefault();
        if (filterForm) filterForm.reset();
        const statusSel = filterForm?.querySelector('select[name="status"]');
        if (statusSel) statusSel.value = '';
        refreshOrderDashboard({ tab: 'all', page: 1 });
    });

    document.addEventListener('click', function (e) {
        const pageLink = e.target.closest('#ordersTableContainer .pagination a');
        if (!pageLink) return;
        e.preventDefault();
        try {
            const u = new URL(pageLink.href, window.location.origin);
            refreshOrderDashboard({ page: u.searchParams.get('page') || 1 });
        } catch (_) {}
    });

    document.addEventListener('change', function (e) {
        const perSel = e.target.closest('#ordersTableContainer .ju-per-page-select');
        if (!perSel) return;
        refreshOrderDashboard({ per_page: perSel.value, page: 1 });
    });

    // =========================================================================
    // JUST UDHARI CREATE / EDIT ORDER MODAL LOGIC
    // =========================================================================
    const cfg = window.JU_ORDER_CONFIG || { metalMasters: {}, customerBalances: {}, storeUrl: '/orders', nextOrderNo: 'ORD-0001' };
    const juForm = document.getElementById('juOrderForm');
    const itemsWrapper = document.getElementById('juOrderItemsWrapper');
    const customerIdInput = document.getElementById('juCustomerId');
    const customerNameInput = document.getElementById('juCustomerName');
    const customerPhoneInput = document.getElementById('juCustomerPhone');
    const customerDropdown = document.getElementById('juCustomerDropdown');
    const topAdvanceInput = document.getElementById('juTopAdvanceInput');
    const cashAdvanceInput = document.getElementById('juCashAdvance');
    const urgentBtn = document.getElementById('juUrgentToggleBtn');
    const urgentInput = document.getElementById('juIsUrgentInput');
    const onlineList = document.getElementById('juOnlinePaymentsList');
    let nextItemIdx = 1;
    let nextOnlineIdx = 1;

    function updateCustomerBalanceStrip(customerId) {
        const bal = (customerId && cfg.customerBalances[customerId]) ? cfg.customerBalances[customerId] : { cash: 0, gold: 0, silver: 0 };
        const cashEl = document.getElementById('juCustCashBal');
        const goldEl = document.getElementById('juCustGoldBal');
        const silverEl = document.getElementById('juCustSilverBal');
        if (cashEl) cashEl.textContent = '₹' + num(bal.cash).toLocaleString('en-IN', { maximumFractionDigits: 2 });
        if (goldEl) goldEl.textContent = num(bal.gold).toFixed(3);
        if (silverEl) silverEl.textContent = num(bal.silver).toFixed(3);
    }

    let custSearchTimer = null;
    let custSearchController = null;

    function hideCustomerDropdown() {
        if (customerDropdown) customerDropdown.classList.add('d-none');
    }

    function renderCustomerDropdown(customers, rawQuery) {
        if (!customerDropdown) return;
        const q = rawQuery.trim();
        let html = '';

        customers.forEach(function (c) {
            if (c.balances && cfg.customerBalances) {
                cfg.customerBalances[c.id] = c.balances;
            }
            html += '<div class="ju-cust-option" data-id="' + c.id + '" data-name="' + esc(c.name) + '" data-phone="' + esc(c.phone || '') + '">' +
                '<span class="fw-semibold text-dark">' + esc(c.name) + '</span>' +
                '<span class="text-muted small"><i class="bi bi-telephone me-1 text-warning"></i>' + esc(c.phone || '') + '</span>' +
                '</div>';
        });

        const exactMatch = customers.some(function (c) {
            return c.name.toLowerCase() === q.toLowerCase();
        });
        if (q !== '' && !exactMatch) {
            html += '<div class="ju-cust-add-card mt-1" data-add-name="' + esc(q) + '">' +
                '<span class="ju-cust-add-circle">+</span>' +
                '<div>' +
                '<div class="fw-bold text-dark" style="font-size:0.9rem;">Add &ldquo;' + esc(q) + '&rdquo;</div>' +
                '<div class="text-muted" style="font-size:0.76rem;">New customer &middot; then enter mobile number</div>' +
                '</div>' +
                '</div>';
        }

        if (!html) {
            hideCustomerDropdown();
            return;
        }

        customerDropdown.innerHTML = html;
        customerDropdown.classList.remove('d-none');

        customerDropdown.querySelectorAll('.ju-cust-option').forEach(function (opt) {
            opt.addEventListener('mousedown', function (ev) {
                ev.preventDefault();
                const cid = opt.getAttribute('data-id') || '';
                const cname = opt.getAttribute('data-name') || '';
                const cphone = opt.getAttribute('data-phone') || '';
                if (customerIdInput) customerIdInput.value = cid;
                if (customerNameInput) {
                    customerNameInput.value = cname;
                    clearInlineError(customerNameInput, true);
                }
                if (customerPhoneInput) {
                    customerPhoneInput.value = cphone;
                    if (cphone) clearInlineError(customerPhoneInput, true);
                }
                updateCustomerBalanceStrip(cid || null);
                hideCustomerDropdown();
            });
        });

        const addCard = customerDropdown.querySelector('.ju-cust-add-card');
        if (addCard) {
            addCard.addEventListener('mousedown', function (ev) {
                ev.preventDefault();
                const newName = addCard.getAttribute('data-add-name') || q;
                if (customerIdInput) customerIdInput.value = '';
                if (customerNameInput) {
                    customerNameInput.value = newName;
                    clearInlineError(customerNameInput, true);
                }
                if (customerPhoneInput) {
                    customerPhoneInput.value = '';
                    clearInlineError(customerPhoneInput, false);
                    customerPhoneInput.focus();
                }
                updateCustomerBalanceStrip(null);
                hideCustomerDropdown();
            });
        }
    }

    if (customerNameInput && customerDropdown) {
        customerNameInput.addEventListener('input', function () {
            const q = customerNameInput.value.trim();
            if (customerIdInput) customerIdInput.value = '';
            updateCustomerBalanceStrip(null);

            clearTimeout(custSearchTimer);
            if (q === '') {
                hideCustomerDropdown();
                return;
            }

            custSearchTimer = setTimeout(function () {
                if (custSearchController) custSearchController.abort();
                custSearchController = new AbortController();
                const url = (cfg.customerSearchUrl || '/orders/customers/search') + '?q=' + encodeURIComponent(q);
                fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: custSearchController.signal
                })
                    .then(function (r) { return r.json(); })
                    .then(function (json) {
                        const list = json?.data?.customers || [];
                        renderCustomerDropdown(list, q);
                    })
                    .catch(function () {});
            }, 180);
        });

        customerNameInput.addEventListener('blur', function () {
            setTimeout(hideCustomerDropdown, 180);
        });
    }

    if (topAdvanceInput && cashAdvanceInput) {
        topAdvanceInput.addEventListener('input', function () {
            cashAdvanceInput.value = topAdvanceInput.value || '0';
            recalculateOrderTotals();
        });
        cashAdvanceInput.addEventListener('input', function () {
            topAdvanceInput.value = cashAdvanceInput.value || '0';
        });
    }

    if (urgentBtn && urgentInput) {
        urgentBtn.addEventListener('click', function () {
            const nextVal = urgentInput.value === '1' ? '0' : '1';
            urgentInput.value = nextVal;
            urgentBtn.classList.toggle('active', nextVal === '1');
        });
    }

    function populateCaratOptions(block, metal, selectedCarat) {
        const caratSelect = block.querySelector('.ju-carat-select');
        const purityInput = block.querySelector('.ju-purity-input');
        const rateInput = block.querySelector('.ju-rate-input');
        const rateLabel = block.querySelector('.ju-rate-label');
        if (!caratSelect) return;

        const metalInfo = (cfg.metalMasters && cfg.metalMasters[metal]) ? cfg.metalMasters[metal] : null;
        const carats = metalInfo ? metalInfo.carats : {};
        caratSelect.innerHTML = '';

        if (metal === 'Silver') {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Not Applicable';
            caratSelect.appendChild(opt);
            caratSelect.value = '';
            caratSelect.disabled = true;
            caratSelect.removeAttribute('required');
            if (rateLabel) rateLabel.textContent = 'Silver rate :';
            const defSilver = carats['999'] || Object.values(carats)[0];
            if (defSilver) {
                if (purityInput) purityInput.value = Number(defSilver.purity).toFixed(2);
                if (rateInput) rateInput.value = Number(defSilver.rate).toFixed(2);
            }
            return;
        }

        caratSelect.disabled = false;
        caratSelect.setAttribute('required', 'required');
        if (rateLabel) rateLabel.textContent = metal === 'Gold' ? 'Gold rate :' : 'Rate :';

        Object.keys(carats).forEach(function (caratKey) {
            const opt = document.createElement('option');
            opt.value = caratKey;
            opt.textContent = caratKey;
            if (selectedCarat ? caratKey === selectedCarat : false) opt.selected = true;
            caratSelect.appendChild(opt);
        });

        const activeCarat = caratSelect.value || Object.keys(carats)[0];
        if (activeCarat && carats[activeCarat]) {
            if (purityInput) purityInput.value = Number(carats[activeCarat].purity).toFixed(2);
            if (rateInput) rateInput.value = Number(carats[activeCarat].rate).toFixed(2);
        }
    }

    // =========================================================================
    // METAL PAY DETAILS (Gold & Silver separate calculations)
    // =========================================================================
    const metalPanel = document.getElementById('juMetalPayDetailsPanel');
    const metalSummaryTrigger = document.getElementById('juMetalSummaryTrigger');
    const metalTypeSelect = document.getElementById('juMetalAdvanceType');
    const closeMetalBtn = document.getElementById('juCloseMetalPanelBtn');
    const metalDoneBtn = document.getElementById('juMetalDoneBtn');
    const metalTabs = document.querySelectorAll('.ju-metal-tab[data-metal-tab]');

    function switchMetalTab(metalKey) {
        metalTabs.forEach(function (t) {
            t.classList.toggle('active', t.getAttribute('data-metal-tab') === metalKey);
        });
        const goldPane = document.getElementById('juMetalPaneGold');
        const silverPane = document.getElementById('juMetalPaneSilver');
        if (goldPane) goldPane.classList.toggle('d-none', metalKey !== 'gold');
        if (silverPane) silverPane.classList.toggle('d-none', metalKey !== 'silver');
        if (metalTypeSelect) {
            metalTypeSelect.value = metalKey === 'silver' ? 'Silver' : 'Gold';
        }
    }

    function openMetalPanel(metalKey) {
        if (metalPanel) metalPanel.classList.remove('d-none');
        if (metalKey) switchMetalTab(metalKey);
    }

    if (metalSummaryTrigger) {
        metalSummaryTrigger.addEventListener('click', function () {
            if (!metalPanel) return;
            if (metalPanel.classList.contains('d-none')) {
                openMetalPanel((metalTypeSelect?.value || 'Gold').toLowerCase());
            } else {
                metalPanel.classList.add('d-none');
            }
        });
    }

    if (metalTypeSelect) {
        metalTypeSelect.addEventListener('change', function () {
            openMetalPanel(metalTypeSelect.value.toLowerCase());
        });
    }

    if (closeMetalBtn && metalPanel) {
        closeMetalBtn.addEventListener('click', function () {
            metalPanel.classList.add('d-none');
        });
    }

    metalTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            switchMetalTab(tab.getAttribute('data-metal-tab'));
        });
    });

    let metalEntries = [];
    let editingMetalIndex = -1;
    const metalEntriesList = document.getElementById('juMetalEntriesList');
    const metalHiddenInputs = document.getElementById('juMetalHiddenInputs');
    const addMetalEntryBtn = document.getElementById('juAddMetalEntryBtn');

    function getActiveMetalKey() {
        return (metalTypeSelect?.value || 'Gold').toLowerCase() === 'silver' ? 'silver' : 'gold';
    }

    function readPaneValues(mKey) {
        const pane = document.getElementById(mKey === 'gold' ? 'juMetalPaneGold' : 'juMetalPaneSilver');
        if (!pane) return null;
        const subType = pane.querySelector('select')?.value || 'Kacha';
        const jType = pane.querySelector('input[type="text"]:not([readonly])')?.value?.trim() || '';
        const grossEl = pane.querySelector('.ju-metal-gross');
        const netEl = pane.querySelector('.ju-metal-net');
        const tunchEl = pane.querySelector('.ju-metal-tunch');
        const rateEl = pane.querySelector('.ju-metal-rate');

        const gross = num(grossEl?.value, 0);
        const netRaw = netEl?.value === '' ? gross : num(netEl?.value, 0);
        const tunch = num(tunchEl?.value, 0);
        const rate = num(rateEl?.value, 0);

        return {
            mKey: mKey,
            metal: mKey === 'silver' ? 'Silver' : 'Gold',
            metal_sub_type: subType,
            jewellery_type: jType,
            gross_wt: gross,
            net_wt: netRaw,
            tunch: tunch,
            rate: rate,
            grossEl: grossEl,
            netEl: netEl,
            tunchEl: tunchEl,
            rateEl: rateEl,
            pane: pane,
        };
    }

    function validatePane(v) {
        if (!v) return false;
        let ok = true;
        if (v.gross_wt <= 0) {
            setInlineError(v.grossEl, 'Gross weight must be greater than zero.');
            ok = false;
        } else clearInlineError(v.grossEl, false);

        if (v.net_wt < 0 || v.net_wt > v.gross_wt) {
            setInlineError(v.netEl, 'Net weight cannot exceed gross weight.');
            ok = false;
        } else clearInlineError(v.netEl, false);

        if (v.tunch < 0 || v.tunch > 100) {
            setInlineError(v.tunchEl, 'Tunch cannot exceed 100%.');
            ok = false;
        } else clearInlineError(v.tunchEl, false);

        if (v.rate < 0) {
            setInlineError(v.rateEl, 'Please enter a valid rate.');
            ok = false;
        } else clearInlineError(v.rateEl, false);

        return ok;
    }

    function clearPaneInputs(mKey) {
        const pane = document.getElementById(mKey === 'gold' ? 'juMetalPaneGold' : 'juMetalPaneSilver');
        if (!pane) return;
        const jInput = pane.querySelector('input[type="text"]:not([readonly])');
        if (jInput) jInput.value = '';
        const grossEl = pane.querySelector('.ju-metal-gross');
        const netEl = pane.querySelector('.ju-metal-net');
        const tunchEl = pane.querySelector('.ju-metal-tunch');
        const fineEl = pane.querySelector('.ju-metal-fine');
        const amtEl = pane.querySelector('.ju-metal-amount');
        if (grossEl) { grossEl.value = ''; clearInlineError(grossEl, false); }
        if (netEl) { netEl.value = ''; clearInlineError(netEl, false); }
        if (tunchEl) { tunchEl.value = ''; clearInlineError(tunchEl, false); }
        if (fineEl) fineEl.value = '0.000';
        if (amtEl) amtEl.value = '';
    }

    function renderMetalEntries() {
        if (metalHiddenInputs) {
            metalHiddenInputs.innerHTML = metalEntries.map(function (ent, idx) {
                const parsedId = parseInt(ent.id, 10);
                const idInput = (Number.isInteger(parsedId) && parsedId > 0)
                    ? '<input type="hidden" name="metal_entries[' + idx + '][id]" value="' + parsedId + '">'
                    : '';
                return idInput +
                    '<input type="hidden" name="metal_entries[' + idx + '][metal]" value="' + esc(ent.metal) + '">' +
                    '<input type="hidden" name="metal_entries[' + idx + '][metal_sub_type]" value="' + esc(ent.metal_sub_type) + '">' +
                    '<input type="hidden" name="metal_entries[' + idx + '][jewellery_type]" value="' + esc(ent.jewellery_type) + '">' +
                    '<input type="hidden" name="metal_entries[' + idx + '][gross_wt]" value="' + ent.gross_wt.toFixed(3) + '">' +
                    '<input type="hidden" name="metal_entries[' + idx + '][net_wt]" value="' + ent.net_wt.toFixed(3) + '">' +
                    '<input type="hidden" name="metal_entries[' + idx + '][tunch]" value="' + ent.tunch.toFixed(3) + '">' +
                    '<input type="hidden" name="metal_entries[' + idx + '][rate]" value="' + ent.rate.toFixed(2) + '">';
            }).join('');
        }

        if (metalEntriesList) {
            metalEntriesList.innerHTML = metalEntries.map(function (ent, idx) {
                return '<div class="d-flex align-items-center justify-content-between bg-white border rounded-3 px-2 py-1 small">' +
                    '<div><strong>' + esc(ent.metal) + '</strong> (' + esc(ent.metal_sub_type) + (ent.jewellery_type ? ' · ' + esc(ent.jewellery_type) : '') + ') ' +
                    '— Fine: <strong>' + ent.fine_wt.toFixed(3) + ' g</strong> @ ₹' + ent.rate.toFixed(0) + ' = <strong class="text-success">₹' + ent.amount.toFixed(2) + '</strong></div>' +
                    '<div class="d-flex gap-1">' +
                    '<button type="button" class="btn btn-sm btn-link text-primary p-0 px-1 ju-edit-metal-entry" data-idx="' + idx + '" title="Edit"><i class="bi bi-pencil"></i></button>' +
                    '<button type="button" class="btn btn-sm btn-link text-danger p-0 px-1 ju-del-metal-entry" data-idx="' + idx + '" title="Remove"><i class="bi bi-trash"></i></button>' +
                    '</div></div>';
            }).join('');

            metalEntriesList.querySelectorAll('.ju-edit-metal-entry').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const idx = parseInt(btn.getAttribute('data-idx'), 10);
                    const ent = metalEntries[idx];
                    if (!ent) return;
                    editingMetalIndex = idx;
                    const mKey = ent.metal === 'Silver' ? 'silver' : 'gold';
                    switchMetalTab(mKey);
                    const pane = document.getElementById(mKey === 'gold' ? 'juMetalPaneGold' : 'juMetalPaneSilver');
                    if (pane) {
                        pane.querySelector('select').value = ent.metal_sub_type || 'Kacha';
                        const jInp = pane.querySelector('input[type="text"]:not([readonly])');
                        if (jInp) jInp.value = ent.jewellery_type || '';
                        pane.querySelector('.ju-metal-gross').value = ent.gross_wt;
                        pane.querySelector('.ju-metal-net').value = ent.net_wt;
                        pane.querySelector('.ju-metal-tunch').value = ent.tunch;
                        pane.querySelector('.ju-metal-rate').value = ent.rate;
                    }
                    recalculateOrderTotals();
                });
            });

            metalEntriesList.querySelectorAll('.ju-del-metal-entry').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const idx = parseInt(btn.getAttribute('data-idx'), 10);
                    metalEntries.splice(idx, 1);
                    if (editingMetalIndex === idx) editingMetalIndex = -1;
                    renderMetalEntries();
                    recalculateOrderTotals();
                });
            });
        }
    }

    function commitActivePaneEntry() {
        const mKey = getActiveMetalKey();
        const v = readPaneValues(mKey);
        if (!v || (v.gross_wt <= 0 && v.net_wt <= 0)) {
            return true;
        }
        if (!validatePane(v)) {
            return false;
        }

        const fine = (v.net_wt * (v.tunch / 100));
        const amt = fine * v.rate;

        // Prevent duplicate entry unless editing
        const dup = metalEntries.some(function (ent, idx) {
            return idx !== editingMetalIndex &&
                ent.metal === v.metal &&
                ent.metal_sub_type === v.metal_sub_type &&
                ent.jewellery_type === v.jewellery_type &&
                Math.abs(ent.gross_wt - v.gross_wt) < 0.001 &&
                Math.abs(ent.tunch - v.tunch) < 0.001;
        });
        if (dup) {
            window.JU?.notify?.warning('This metal payment entry is already added.');
            return false;
        }

        const entryObj = {
            id: editingMetalIndex >= 0 ? (metalEntries[editingMetalIndex]?.id || '') : '',
            metal: v.metal,
            metal_sub_type: v.metal_sub_type,
            jewellery_type: v.jewellery_type,
            gross_wt: v.gross_wt,
            net_wt: v.net_wt,
            tunch: v.tunch,
            rate: v.rate,
            fine_wt: fine,
            amount: amt,
        };

        if (editingMetalIndex >= 0) {
            metalEntries[editingMetalIndex] = entryObj;
            editingMetalIndex = -1;
        } else {
            metalEntries.push(entryObj);
        }

        clearPaneInputs(mKey);
        renderMetalEntries();
        return true;
    }

    if (addMetalEntryBtn) {
        addMetalEntryBtn.addEventListener('click', function () {
            if (commitActivePaneEntry()) {
                recalculateOrderTotals();
            }
        });
    }

    function computeMetalAdvanceTotals() {
        let goldFine = 0;
        let silverFine = 0;
        let totalMetalVal = 0;

        metalEntries.forEach(function (ent) {
            if (ent.metal === 'Silver') silverFine += ent.fine_wt;
            else goldFine += ent.fine_wt;
            totalMetalVal += ent.amount;
        });

        let draftMetalVal = 0;
        ['gold', 'silver'].forEach(function (mKey) {
            const pane = document.getElementById(mKey === 'gold' ? 'juMetalPaneGold' : 'juMetalPaneSilver');
            if (!pane) return;
            const grossEl = pane.querySelector('.ju-metal-gross');
            const netEl = pane.querySelector('.ju-metal-net');
            const tunchEl = pane.querySelector('.ju-metal-tunch');
            const fineEl = pane.querySelector('.ju-metal-fine');
            const rateEl = pane.querySelector('.ju-metal-rate');
            const amtEl = pane.querySelector('.ju-metal-amount');

            const gross = num(grossEl?.value, 0);
            const net = num(netEl?.value, 0) > 0 ? num(netEl?.value, 0) : gross;
            const tunch = Math.min(100, num(tunchEl?.value, 0));
            const fine = net * (tunch / 100);
            const rate = num(rateEl?.value, 0);
            const amt = fine * rate;

            if (fineEl) fineEl.value = fine.toFixed(3);
            if (amtEl) amtEl.value = amt > 0 ? amt.toFixed(2) : '';

            if (editingMetalIndex === -1 && fine > 0) {
                if (mKey === 'gold') goldFine += fine;
                else silverFine += fine;
                draftMetalVal += amt;
            }
        });

        const grandMetalVal = totalMetalVal + draftMetalVal;

        const preview = document.getElementById('juMetalAdvPreview');
        if (preview) {
            preview.innerHTML = '<span class="text-warning">G: ' + goldFine.toFixed(3) + '</span> &bull; <span class="text-muted">S: ' + silverFine.toFixed(3) + '</span>';
        }
        const totalMetalEl = document.getElementById('juTotalMetalValueDisplay');
        if (totalMetalEl) {
            totalMetalEl.textContent = '₹ ' + grandMetalVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        return grandMetalVal;
    }

    document.querySelectorAll('.ju-metal-gross, .ju-metal-net, .ju-metal-tunch, .ju-metal-rate').forEach(function (el) {
        el.addEventListener('input', function () {
            if (el.classList.contains('ju-metal-gross')) {
                const pane = el.closest('.ju-metal-pane');
                const netEl = pane?.querySelector('.ju-metal-net');
                if (netEl && (netEl.value === '' || num(netEl.value, 0) === 0)) {
                    netEl.value = el.value;
                }
            }
            recalculateOrderTotals();
        });
    });

    if (metalDoneBtn) {
        metalDoneBtn.addEventListener('click', function () {
            if (!commitActivePaneEntry()) {
                return;
            }
            recalculateOrderTotals();
            if (metalPanel) metalPanel.classList.add('d-none');
        });
    }

    function recalculateOrderTotals() {
        if (!itemsWrapper) return;
        let totalBillItems = 0;
        let totalPcs = 0;
        let totalNetWt = 0;
        let totalMakingAndLabour = 0;

        itemsWrapper.querySelectorAll('.ju-item-block').forEach(function (block) {
            const metal = block.querySelector('.ju-metal-select')?.value || 'Gold';
            const carat = block.querySelector('.ju-carat-select')?.value || '22K';
            const product = block.querySelector('.ju-product-select')?.value || '';
            const qty = Math.max(1, parseInt(block.querySelector('.ju-qty-input')?.value || '1', 10) || 1);
            const purity = Math.min(100, num(block.querySelector('.ju-purity-input')?.value, 0));
            const rate = num(block.querySelector('.ju-rate-input')?.value, 0);

            const gross = num(block.querySelector('.ju-gross-input')?.value, 0);
            let less = num(block.querySelector('.ju-less-input')?.value, 0);
            if (less > gross) {
                less = gross;
            }
            const net = Math.max(0, gross - less);
            const wastagePct = Math.min(100, num(block.querySelector('.ju-wastage-pct-input')?.value, 0));
            const wastageGm = net * (wastagePct / 100);
            const fine = (net * (purity / 100)) + wastageGm;

            const makingCharge = num(block.querySelector('.ju-making-input')?.value, 0);
            const makingUnit = block.querySelector('.ju-making-unit')?.value || 'per_gram';
            const labour = num(block.querySelector('.ju-labour-input')?.value, 0);

            let makingTotal = makingCharge;
            if (makingUnit === 'per_gram') makingTotal = makingCharge * net;
            else if (makingUnit === 'per_piece') makingTotal = makingCharge * qty;

            const metalValue = rate > 0 ? (net * rate) : 0;
            const itemTotal = metalValue + makingTotal + labour;

            const wastageDisplay = block.querySelector('.ju-wastage-gm-display');
            const netDisplay = block.querySelector('.ju-net-display');
            const fineDisplay = block.querySelector('.ju-fine-display');
            if (wastageDisplay && document.activeElement !== wastageDisplay) {
                wastageDisplay.value = wastageGm.toFixed(3);
            }
            if (netDisplay) netDisplay.value = net.toFixed(3);
            if (fineDisplay) fineDisplay.value = fine.toFixed(3);

            const detailsBadge = block.querySelector('.ju-details-summary');
            if (detailsBadge) {
                const caratLabel = (metal === 'Silver' || !carat) ? '' : (' ' + carat);
                detailsBadge.textContent = metal + caratLabel + ' · ' + (product || 'no product selected');
            }
            const weightBadge = block.querySelector('.ju-weight-summary');
            if (weightBadge) {
                weightBadge.textContent = gross > 0
                    ? ('Net: ' + net.toFixed(3) + ' gm · Fine: ' + fine.toFixed(3) + ' gm')
                    : 'Weight not entered yet';
            }

            totalBillItems += itemTotal;
            totalPcs += qty;
            totalNetWt += net;
            totalMakingAndLabour += (makingTotal + labour);
        });

        const others = num(document.getElementById('juOtherCharges')?.value, 0);
        const totalBill = totalBillItems + others;
        const cashAdv = num(document.getElementById('juCashAdvance')?.value, 0);

        let onlineAdv = 0;
        document.querySelectorAll('.ju-online-amount').forEach(function (inp) {
            onlineAdv += num(inp.value, 0);
        });

        const metalValueTotal = computeMetalAdvanceTotals();
        const paidTotal = cashAdv + onlineAdv + metalValueTotal;
        const balanceDue = Math.max(0, totalBill - paidTotal);

        const fmtINR = function (v) {
            return '₹' + Math.round(v).toLocaleString('en-IN');
        };

        const setEl = function (id, txt) {
            const el = document.getElementById(id);
            if (el) el.textContent = txt;
        };

        setEl('juSummaryBillChip', fmtINR(totalBill));
        setEl('juSummaryPcsChip', totalPcs + ' pcs');
        setEl('juSummaryWtChip', totalNetWt.toFixed(3) + ' gm');
        setEl('juSummaryMakingChip', fmtINR(totalMakingAndLabour));
        setEl('juStripTotalBill', fmtINR(totalBill));
        setEl('juStripPaidAmount', fmtINR(paidTotal));
        setEl('juStripBalanceDue', fmtINR(balanceDue));

        const totalAmtInput = document.getElementById('juTotalAmountDisplay');
        if (totalAmtInput) totalAmtInput.value = Math.round(totalBill).toLocaleString('en-IN');

        if (topAdvanceInput && document.activeElement !== topAdvanceInput) {
            topAdvanceInput.value = Math.round(paidTotal);
        }
    }

    function bindItemBlockEvents(block) {
        const metalSelect = block.querySelector('.ju-metal-select');
        const caratSelect = block.querySelector('.ju-carat-select');
        const toggleBtn = block.querySelector('.ju-toggle-fields-btn');
        const removeBtn = block.querySelector('.ju-remove-item-btn');

        if (metalSelect) {
            metalSelect.addEventListener('change', function () {
                populateCaratOptions(block, metalSelect.value, null);
                recalculateOrderTotals();
            });
        }

        if (caratSelect) {
            caratSelect.addEventListener('change', function () {
                const metal = metalSelect?.value || 'Gold';
                const carats = cfg.metalMasters?.[metal]?.carats || {};
                const info = carats[caratSelect.value];
                if (info) {
                    const p = block.querySelector('.ju-purity-input');
                    const r = block.querySelector('.ju-rate-input');
                    if (p) p.value = Number(info.purity).toFixed(2);
                    if (r) r.value = Number(info.rate).toFixed(2);
                }
                recalculateOrderTotals();
            });
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                block.querySelectorAll('.ju-optional-field').forEach(function (el) {
                    el.classList.toggle('d-none');
                });
            });
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                if (itemsWrapper.querySelectorAll('.ju-item-block').length > 1) {
                    block.remove();
                    recalculateOrderTotals();
                }
            });
        }

        const purityEl = block.querySelector('.ju-purity-input');
        if (purityEl) {
            purityEl.addEventListener('input', function () {
                const pv = parseFloat(purityEl.value);
                if (purityEl.value !== '' && (isNaN(pv) || pv < 0 || pv > 100)) {
                    setInlineError(purityEl, pv > 100 ? 'Purity cannot exceed 100%.' : 'Purity cannot be negative.');
                } else {
                    clearInlineError(purityEl, false);
                }
            });
        }

        const wastageGmEl = block.querySelector('.ju-wastage-gm-input');
        const wastagePctEl = block.querySelector('.ju-wastage-pct-input');
        if (wastageGmEl && wastagePctEl) {
            wastageGmEl.addEventListener('input', function () {
                const gross = num(block.querySelector('.ju-gross-input')?.value, 0);
                const less = Math.min(gross, num(block.querySelector('.ju-less-input')?.value, 0));
                const net = Math.max(0, gross - less);
                const wGm = Math.max(0, num(wastageGmEl.value, 0));
                const wPct = net > 0 ? Math.min(100, (wGm / net) * 100) : 0;
                wastagePctEl.value = wPct.toFixed(2);
                recalculateOrderTotals();
            });
        }

        block.querySelectorAll('input, select').forEach(function (el) {
            if (el === wastageGmEl) return;
            el.addEventListener('input', recalculateOrderTotals);
            el.addEventListener('change', recalculateOrderTotals);
        });
    }

    function createItemBlock(index) {
        const first = itemsWrapper.querySelector('.ju-item-block');
        const clone = first.cloneNode(true);
        clone.setAttribute('data-item-index', String(index));
        clone.setAttribute('data-client-key', 'item_tmp_' + index);

        clone.querySelectorAll('[name]').forEach(function (el) {
            el.name = el.name.replace(/items\[\d+\]/, 'items[' + index + ']');
            if (el.classList.contains('ju-item-id')) {
                el.value = '';
                el.disabled = true;
            }
            else if (el.classList.contains('ju-qty-input')) el.value = '1';
            else if (el.classList.contains('ju-gross-input') || el.classList.contains('ju-less-input')) el.value = '0.000';
            else if (el.classList.contains('ju-wastage-pct-input')) el.value = '0.00';
            else if (el.classList.contains('ju-making-input') || el.classList.contains('ju-labour-input')) el.value = '0';
            else if (el.tagName === 'INPUT' && el.type !== 'file') {
                if (!el.classList.contains('ju-purity-input') && !el.classList.contains('ju-rate-input')) {
                    el.value = '';
                }
            }
        });

        // Update collapse IDs so each item toggles independently
        const detailsId = 'juOrderDetailsCollapse_' + index;
        const weightId = 'juItemWeightCollapse_' + index;
        const attachId = 'juDesignAttachCollapse_' + index;
        const headers = clone.querySelectorAll('.ju-section-header');
        const bodies = clone.querySelectorAll('.ju-section-body');
        if (headers[0] && bodies[0]) {
            headers[0].setAttribute('data-bs-target', '#' + detailsId);
            bodies[0].id = detailsId;
        }
        if (headers[1] && bodies[1]) {
            headers[1].setAttribute('data-bs-target', '#' + weightId);
            bodies[1].id = weightId;
        }
        const attHdr = clone.querySelector('.ju-attach-header');
        const attBody = clone.querySelector('[id^="juDesignAttachCollapse_"]');
        if (attHdr && attBody) {
            attHdr.setAttribute('data-bs-target', '#' + attachId);
            attBody.id = attachId;
        }
        delete clone.dataset.attachBound;
        clone.querySelectorAll('input[type="file"]').forEach(function (inp) { inp.value = ''; });
        const clThumbs = clone.querySelector('.ju-image-thumbs');
        if (clThumbs) clThumbs.innerHTML = '';
        const clVoices = clone.querySelector('.ju-voice-list');
        if (clVoices) clVoices.innerHTML = '';
        const clExisting = clone.querySelector('.ju-existing-attachments');
        if (clExisting) clExisting.innerHTML = '';
        const clCount = clone.querySelector('.ju-attach-count');
        if (clCount) clCount.textContent = '0 files';

        const rmBtn = clone.querySelector('.ju-remove-item-btn');
        if (rmBtn) rmBtn.classList.remove('d-none');

        bindItemBlockEvents(clone);
        window.JU?.attachments?.bindItemAttachments(clone);
        return clone;
    }

    if (itemsWrapper) {
        const firstBlock = itemsWrapper.querySelector('.ju-item-block');
        if (firstBlock) {
            bindItemBlockEvents(firstBlock);
            window.JU?.attachments?.bindItemAttachments(firstBlock);
        }

        const addItemBtn = document.getElementById('juAddItemBtn');
        if (addItemBtn) {
            addItemBtn.addEventListener('click', function () {
                const newBlock = createItemBlock(nextItemIdx++);
                itemsWrapper.appendChild(newBlock);
                recalculateOrderTotals();
            });
        }
    }

    // Add Multiple Online Payments (from DB bank accounts + Ref No.)
    function setOptionalDbIdInput(inp, idVal) {
        if (!inp) return;
        const parsed = parseInt(idVal, 10);
        if (Number.isInteger(parsed) && parsed > 0) {
            inp.value = String(parsed);
            inp.disabled = false;
        } else {
            inp.value = '';
            inp.disabled = true;
        }
    }

    function addOnlinePaymentRow(prefill) {
        if (!onlineList) return;
        const idx = nextOnlineIdx++;
        const parsedId = parseInt(prefill?.id, 10);
        const hasValidId = Number.isInteger(parsedId) && parsedId > 0;
        const bankOpts = '<option value="">Bank</option>' + (cfg.bankAccounts && cfg.bankAccounts.length ? cfg.bankAccounts : ['Bank', 'UPI']).map(function (b) {
            const sel = prefill && prefill.payment_mode === b ? ' selected' : '';
            return '<option value="' + esc(b) + '"' + sel + '>' + esc(b) + '</option>';
        }).join('');
        const row = document.createElement('div');
        row.className = 'ju-inline-row ju-online-row ju-online-extra-row';
        row.setAttribute('data-client-key', 'oa_tmp_' + idx);
        row.innerHTML =
            '<label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-bank"></i></span>Online adv. (&#8377;) :</label>' +
            '<div class="d-flex gap-2 flex-grow-1">' +
            '<div class="ju-suffix-input flex-grow-1">' +
            (hasValidId ? '<input type="hidden" name="online_advances[' + idx + '][id]" class="ju-online-id" value="' + parsedId + '">' : '') +
            '<input type="number" step="0.01" min="0" name="online_advances[' + idx + '][amount]" class="form-control border-0 shadow-none p-0 ju-online-amount" value="' + esc(prefill?.amount || '0.00') + '">' +
            '<span class="text-muted small">&#8377;</span></div>' +
            '<select name="online_advances[' + idx + '][payment_mode]" class="form-select ju-rounded-input" style="max-width: 145px;">' + bankOpts + '</select>' +
            '<input type="text" name="online_advances[' + idx + '][reference_no]" class="form-control ju-rounded-input" style="max-width: 130px;" placeholder="Ref No." value="' + esc(prefill?.reference_no || '') + '">' +
            '<button type="button" class="btn btn-outline-danger rounded-3 ju-remove-online-btn">&times;</button>' +
            '</div>';
        onlineList.appendChild(row);
        row.querySelector('.ju-online-amount').addEventListener('input', recalculateOrderTotals);
        row.querySelector('.ju-remove-online-btn').addEventListener('click', function () {
            row.remove();
            recalculateOrderTotals();
        });
    }

    const addOnlineBtn = document.getElementById('juAddOnlinePaymentBtn');
    if (addOnlineBtn && onlineList) {
        addOnlineBtn.addEventListener('click', function () {
            addOnlinePaymentRow(null);
        });
    }

    ['juOtherCharges', 'juCashAdvance', 'juMetalAdvanceWt', 'juMetalAdvanceType'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', recalculateOrderTotals);
            el.addEventListener('change', recalculateOrderTotals);
        }
    });
    document.querySelectorAll('.ju-online-amount').forEach(function (el) {
        el.addEventListener('input', recalculateOrderTotals);
    });

    function collapseAllAccordions() {
        document.querySelectorAll('#orderFormModal .ju-section-body.collapse.show').forEach(function (el) {
            el.classList.remove('show');
        });
        document.querySelectorAll('#orderFormModal .ju-section-header').forEach(function (hdr) {
            hdr.classList.add('collapsed');
            hdr.setAttribute('aria-expanded', 'false');
        });
    }

    function resetOrderModalForNew() {
        if (!juForm) return;
        juForm.dataset.submitting = '0';
        const subTok = document.getElementById('juSubmissionToken');
        if (subTok) subTok.value = 'tok_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
        juForm.querySelectorAll('.ju-field-error').forEach(function (el) { el.remove(); });
        juForm.querySelectorAll('.ju-input-invalid, .ju-input-valid').forEach(function (el) {
            el.classList.remove('ju-input-invalid', 'ju-input-valid');
        });
        juForm.action = cfg.storeUrl;
        document.getElementById('juOrderFormMethod').value = 'POST';
        document.getElementById('juOrderModalTitle').textContent = 'Create new order';
        document.getElementById('juOrderIdDisplay').value = cfg.nextOrderNo;
        juForm.reset();
        if (customerIdInput) customerIdInput.value = '';
        if (urgentInput) urgentInput.value = '0';
        if (urgentBtn) urgentBtn.classList.remove('active');

        const extraBlocks = itemsWrapper.querySelectorAll('.ju-item-block');
        extraBlocks.forEach(function (b, idx) {
            if (idx > 0) b.remove();
        });
        const first = itemsWrapper.querySelector('.ju-item-block');
        if (first) {
            setOptionalDbIdInput(first.querySelector('.ju-item-id'), null);
            populateCaratOptions(first, 'Gold', '22K');
            if (typeof first._resetAttachments === 'function') first._resetAttachments();
        }
        juForm.querySelectorAll('input[name="removed_attachment_ids[]"]').forEach(function (el) { el.remove(); });
        juForm.querySelectorAll('.ju-online-extra-row').forEach(function (r) { r.remove(); });
        const firstOnlineId = juForm.querySelector('input[name="online_advances[0][id]"]');
        setOptionalDbIdInput(firstOnlineId, null);
        metalEntries = [];
        editingMetalIndex = -1;
        clearPaneInputs('gold');
        clearPaneInputs('silver');
        renderMetalEntries();
        if (metalPanel) metalPanel.classList.add('d-none');
        switchMetalTab('gold');
        collapseAllAccordions();
        updateCustomerBalanceStrip(null);
        recalculateOrderTotals();
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('#juOpenNewOrderBtn, .ju-open-new-order-empty')) {
            resetOrderModalForNew();
        }
    });

    // Edit Order -> Load into #orderFormModal (Event Delegated)
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-edit-order');
        if (!btn) return;
        const data = JSON.parse(btn.getAttribute('data-order') || '{}');
        if (!juForm || !data.update_url) return;

        resetOrderModalForNew();
        juForm.action = data.update_url;
        document.getElementById('juOrderFormMethod').value = 'PUT';
        document.getElementById('juOrderModalTitle').textContent = 'Edit order — ' + (data.order_no || '');
        document.getElementById('juOrderIdDisplay').value = data.order_no || '';
        document.getElementById('juOrderDate').value = data.order_date || '';
        document.getElementById('juDeliveryDate').value = data.due_date || '';
        document.getElementById('juMainRemark').value = data.notes || '';
        document.getElementById('juOtherCharges').value = data.other_charges || 0;
        if (cashAdvanceInput) cashAdvanceInput.value = data.cash_advance || 0;

        const onlineAdvs = data.online_advances || [];
        if (onlineAdvs.length > 0 && onlineList) {
            const firstRow = onlineList.querySelector('.ju-online-row');
            if (firstRow) {
                const idInp = firstRow.querySelector('input[name="online_advances[0][id]"]');
                const amtInp = firstRow.querySelector('input[name="online_advances[0][amount]"]');
                const modeSel = firstRow.querySelector('select[name="online_advances[0][payment_mode]"]');
                const refInp = firstRow.querySelector('input[name="online_advances[0][reference_no]"]');
                if (idInp) setOptionalDbIdInput(idInp, onlineAdvs[0].id);
                if (amtInp) amtInp.value = onlineAdvs[0].amount || '0.00';
                if (modeSel) modeSel.value = onlineAdvs[0].payment_mode || '';
                if (refInp) refInp.value = onlineAdvs[0].reference_no || '';
            }
            onlineAdvs.slice(1).forEach(function (oa) {
                addOnlinePaymentRow(oa);
            });
        }

        if (customerIdInput) customerIdInput.value = data.customer_id || '';
        if (customerNameInput) customerNameInput.value = data.customer_name || '';
        if (customerPhoneInput) customerPhoneInput.value = data.customer_phone || '';
        updateCustomerBalanceStrip(data.customer_id);

        metalEntries = (data.metal_entries || []).map(function (ent) {
            return {
                id: ent.id || '',
                metal: ent.metal || 'Gold',
                metal_sub_type: ent.metal_sub_type || 'Kacha',
                jewellery_type: ent.jewellery_type || '',
                gross_wt: parseFloat(ent.gross_wt || '0'),
                net_wt: parseFloat(ent.net_wt || '0'),
                tunch: parseFloat(ent.tunch || '0'),
                rate: parseFloat(ent.rate || '0'),
                fine_wt: parseFloat(ent.fine_wt || '0'),
                amount: parseFloat(ent.amount || '0'),
            };
        });
        renderMetalEntries();

        if (urgentInput) urgentInput.value = data.is_urgent ? '1' : '0';
        if (urgentBtn) urgentBtn.classList.toggle('active', Boolean(data.is_urgent));

        const items = data.items || [];
        items.forEach(function (it, idx) {
            let block = itemsWrapper.querySelectorAll('.ju-item-block')[idx];
            if (!block) {
                block = createItemBlock(nextItemIdx++);
                itemsWrapper.appendChild(block);
            }
            setOptionalDbIdInput(block.querySelector('.ju-item-id'), it.id);
            const metalSel = block.querySelector('.ju-metal-select');
            if (metalSel) {
                metalSel.value = it.metal || 'Gold';
                populateCaratOptions(block, metalSel.value, it.carat || '22K');
            }
            if (block.querySelector('.ju-purity-input')) block.querySelector('.ju-purity-input').value = it.purity_pct || 91.67;
            if (block.querySelector('.ju-rate-input')) block.querySelector('.ju-rate-input').value = it.gold_rate || 0;
            if (block.querySelector('.ju-type-select')) block.querySelector('.ju-type-select').value = it.jewellery_type || '';
            if (block.querySelector('.ju-product-select')) block.querySelector('.ju-product-select').value = it.item_name || '';
            if (block.querySelector('.ju-size-input')) block.querySelector('.ju-size-input').value = it.size || '';
            if (block.querySelector('.ju-qty-input')) block.querySelector('.ju-qty-input').value = it.qty || 1;
            if (block.querySelector('.ju-item-remark-input')) block.querySelector('.ju-item-remark-input').value = it.item_remark || '';
            if (block.querySelector('.ju-gross-input')) block.querySelector('.ju-gross-input').value = it.gross_wt || 0;
            if (block.querySelector('.ju-less-input')) block.querySelector('.ju-less-input').value = it.less_wt || 0;
            if (block.querySelector('.ju-wastage-pct-input')) block.querySelector('.ju-wastage-pct-input').value = it.wastage_pct || 0;
            if (block.querySelector('.ju-making-input')) block.querySelector('.ju-making-input').value = it.making_charges || 0;
            if (block.querySelector('.ju-making-unit')) block.querySelector('.ju-making-unit').value = it.making_unit || 'per_gram';
            if (block.querySelector('.ju-labour-input')) block.querySelector('.ju-labour-input').value = it.labour_amount || 0;
            window.JU?.attachments?.renderExistingForEdit(block, it.attachments || [], juForm);
        });

        recalculateOrderTotals();
    });

    recalculateOrderTotals();

    // =========================================================================
    // EXISTING WORKFLOW MODALS (Details, Karigar, Work Receipt, Delivery)
    // =========================================================================
    document.addEventListener('click', function (e) {
        const thumb = e.target.closest('.ju-table-thumb-zoom');
        if (thumb) {
            window.JU?.attachments?.openLightbox(thumb.src);
            return;
        }

        const btn = e.target.closest('.btn-order-details');
        if (!btn) return;
        const data = JSON.parse(btn.getAttribute('data-details') || '{}');
        const titleEl = document.getElementById('detailOrderNo');
        const bodyEl = document.getElementById('orderDetailsBody');
        const printBtn = document.getElementById('detailPrintBtn');
        if (printBtn && data.print_url) printBtn.href = data.print_url;
        if (titleEl) titleEl.textContent = data.order_no || '';
        if (!bodyEl) return;

        const onlineListHtml = (data.online_advances || []).map(function (oa) {
            return '<div>Online (' + esc(oa.mode) + (oa.ref ? ' · ' + esc(oa.ref) : '') + '): <strong>₹' + esc(oa.amount) + '</strong></div>';
        }).join('');
        const metalListHtml = (data.metal_advances || []).map(function (ma) {
            return '<div>' + esc(ma.metal) + ' (' + esc(ma.fine_wt) + ' g): <strong>₹' + esc(ma.amount) + '</strong></div>';
        }).join('');
        const paymentHtml =
            '<div>Cash: <strong>₹' + esc(data.cash_advance || '0.00') + '</strong></div>' +
            onlineListHtml +
            metalListHtml;

        const fields = [
            ['Customer', (data.customer_name || '') + ' (' + (data.customer_phone || '') + ')'],
            ['Status', (data.status || '') + (data.is_urgent ? ' · URGENT' : '')],
            ['Order Date', data.order_date_display || '—'],
            ['Delivery Date', data.due_date_display || '—'],
            ['Item & Metal', (data.item_name || '') + ' · ' + (data.metal || '') + ' ' + (data.carat && data.carat !== '—' ? data.carat : (data.purity_pct + '%'))],
            ['Qty Progress', 'Order: ' + data.qty + ' | Assigned: ' + data.assigned_qty + ' | Rec: ' + data.received_qty + ' | Pur: ' + data.purchased_qty + ' | Sold: ' + data.sold_qty + ' | Del: ' + data.delivered_qty],
            ['Weights (g)', 'Gross: ' + (data.gross_wt || '0.000') + ' | Fine: ' + (data.fine_wt || '0.000') + ' | Issued: ' + data.issued_gold_wt + ' | Rec: ' + data.received_wt],
            ['Karigar', data.karigar_name + ' (Job: ' + data.karigar_job_no + ')'],
            ['Total / Paid / Balance', 'Total: ₹' + (data.total_amount || '0.00') + ' | Paid: ₹' + (data.paid_amount || '0.00') + ' | Due: ₹' + (data.balance_due || '0.00')],
            ['Linked Bills', 'Purchase Bill: ' + data.purchase_bill_id + ' | Sell Bill: ' + data.sell_bill_id],
        ];

        const attList = data.attachments || [];
        const attHtml = attList.length
            ? '<div class="col-12"><div class="p-2 rounded border bg-light"><div class="text-muted mb-1" style="font-size:0.75rem;">Design Images &amp; Voice Notes</div><div class="d-flex flex-wrap gap-2 align-items-center">' +
                attList.map(function (a) {
                    return a.type === 'image'
                        ? '<img src="' + esc(a.url) + '" class="ju-detail-zoom" style="width:56px;height:56px;object-fit:cover;border-radius:8px;cursor:zoom-in;border:1px solid #ddd;">'
                        : '<audio controls src="' + esc(a.url) + '" style="height:30px;max-width:220px;"></audio>';
                }).join('') + '</div></div></div>'
            : '';

        const payCardHtml = '<div class="col-md-6"><div class="p-2 rounded border bg-light"><div class="text-muted" style="font-size:0.75rem;">Advance Payments</div>' + paymentHtml + '</div></div>';
        const notesCardHtml = '<div class="col-md-6"><div class="p-2 rounded border bg-light"><div class="text-muted" style="font-size:0.75rem;">Remarks</div><div class="fw-semibold">' + esc(data.notes || '—') + '</div></div></div>';

        bodyEl.innerHTML = fields.map(function (pair) {
            return '<div class="col-md-6"><div class="p-2 rounded border bg-light"><div class="text-muted" style="font-size:0.75rem;">' +
                esc(pair[0]) + '</div><div class="fw-semibold">' + esc(pair[1]) + '</div></div></div>';
        }).join('') + payCardHtml + notesCardHtml + attHtml;

        bodyEl.querySelectorAll('.ju-detail-zoom').forEach(function (img) {
            img.addEventListener('click', function () { window.JU?.attachments?.openLightbox(img.src); });
        });
    });

    const akSearchInput = document.getElementById('juKarigarSearchInput');
    const akDropdown = document.getElementById('juKarigarDropdown');
    const akIdInput = document.getElementById('assignKarigarId');
    const akNewNameInput = document.getElementById('assignNewKarigarName');
    const akPhoneInput = document.getElementById('assignKarigarPhone');
    const akQtyInput = document.getElementById('assignQtyInput');
    const akWtInput = document.getElementById('assignIssuedGoldWt');
    const akRateInput = document.getElementById('assignLabourRate');
    const akTypeSelect = document.getElementById('assignLabourType');
    const akTotalLabourInput = document.getElementById('assignTotalLabour');
    let akSearchTimer = null;
    let akSearchCtrl = null;

    function recalcKarigarLabour() {
        if (!akTotalLabourInput) return;
        const rate = parseFloat(akRateInput?.value || '0') || 0;
        const qty = parseInt(akQtyInput?.value || '0', 10) || 0;
        const wt = parseFloat(akWtInput?.value || '0') || 0;
        const lType = akTypeSelect?.value || 'per_gram';
        let total = rate;
        if (lType === 'per_gram') total = rate * wt;
        else if (lType === 'per_piece') total = rate * qty;
        akTotalLabourInput.value = (Number.isFinite(total) && total >= 0 ? total : 0).toFixed(2);
    }

    [akQtyInput, akWtInput, akRateInput, akTypeSelect].forEach(function (el) {
        if (el) {
            el.addEventListener('input', recalcKarigarLabour);
            el.addEventListener('change', recalcKarigarLabour);
        }
    });

    function renderKarigarDropdown(list, rawQ) {
        if (!akDropdown) return;
        const q = rawQ.trim();
        let html = '';
        list.forEach(function (k) {
            html += '<div class="ju-cust-option" data-id="' + k.id + '" data-name="' + esc(k.name) + '" data-phone="' + esc(k.phone || '') + '">' +
                '<span class="fw-semibold text-dark">' + esc(k.name) + '</span>' +
                '<span class="text-muted small"><i class="bi bi-telephone me-1 text-warning"></i>' + esc(k.phone || '—') + '</span>' +
                '</div>';
        });
        const exact = list.some(function (k) { return k.name.toLowerCase() === q.toLowerCase(); });
        if (q !== '' && !exact) {
            html += '<div class="ju-cust-add-card mt-1" data-add-name="' + esc(q) + '">' +
                '<span class="ju-cust-add-circle">+</span>' +
                '<div><div class="fw-bold text-dark" style="font-size:0.88rem;">Add New Karigar &ldquo;' + esc(q) + '&rdquo;</div>' +
                '<div class="text-muted" style="font-size:0.75rem;">Enter 10-digit mobile number</div></div></div>';
        }
        if (!html) {
            akDropdown.classList.add('d-none');
            return;
        }
        akDropdown.innerHTML = html;
        akDropdown.classList.remove('d-none');

        akDropdown.querySelectorAll('.ju-cust-option').forEach(function (opt) {
            opt.addEventListener('mousedown', function (ev) {
                ev.preventDefault();
                if (akIdInput) akIdInput.value = opt.getAttribute('data-id') || '';
                if (akNewNameInput) akNewNameInput.value = '';
                if (akSearchInput) akSearchInput.value = opt.getAttribute('data-name') || '';
                if (akPhoneInput) akPhoneInput.value = opt.getAttribute('data-phone') || '';
                akDropdown.classList.add('d-none');
            });
        });

        const addCard = akDropdown.querySelector('.ju-cust-add-card');
        if (addCard) {
            addCard.addEventListener('mousedown', function (ev) {
                ev.preventDefault();
                const nameVal = addCard.getAttribute('data-add-name') || q;
                if (akIdInput) akIdInput.value = '';
                if (akNewNameInput) akNewNameInput.value = nameVal;
                if (akSearchInput) akSearchInput.value = nameVal;
                if (akPhoneInput) {
                    akPhoneInput.value = '';
                    akPhoneInput.focus();
                }
                akDropdown.classList.add('d-none');
            });
        }
    }

    if (akSearchInput && akDropdown) {
        akSearchInput.addEventListener('input', function () {
            const q = akSearchInput.value.trim();
            if (akIdInput) akIdInput.value = '';
            if (akNewNameInput) akNewNameInput.value = q;
            clearTimeout(akSearchTimer);
            if (q === '') {
                akDropdown.classList.add('d-none');
                return;
            }
            akSearchTimer = setTimeout(function () {
                if (akSearchCtrl) akSearchCtrl.abort();
                akSearchCtrl = new AbortController();
                const url = (cfg.karigarSearchUrl || '/orders/karigars/search') + '?q=' + encodeURIComponent(q);
                fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: akSearchCtrl.signal })
                    .then(function (r) { return r.json(); })
                    .then(function (json) { renderKarigarDropdown(json?.data?.karigars || [], q); })
                    .catch(function () {});
            }, 180);
        });
        akSearchInput.addEventListener('blur', function () {
            setTimeout(function () { akDropdown.classList.add('d-none'); }, 180);
        });
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-assign-karigar');
        if (!btn) return;
        const remQty = btn.getAttribute('data-remaining-qty') || '1';
        const expWt = btn.getAttribute('data-expected-wt') || '0';
        document.getElementById('assignKarigarForm').setAttribute('action', btn.getAttribute('data-action'));
        document.getElementById('assignOrderNo').textContent = btn.getAttribute('data-order-no') || '—';
        const akUrgentBadge = document.getElementById('assignUrgentBadge');
        if (akUrgentBadge) akUrgentBadge.classList.toggle('d-none', btn.getAttribute('data-is-urgent') !== '1');
        const custEl = document.getElementById('assignCustomerName');
        if (custEl) custEl.textContent = btn.getAttribute('data-customer-name') || '—';
        document.getElementById('assignItemName').textContent = btn.getAttribute('data-item-name') || '—';
        const metalEl = document.getElementById('assignMetal');
        if (metalEl) metalEl.textContent = btn.getAttribute('data-metal') || '—';
        const purityEl = document.getElementById('assignPurity');
        if (purityEl) purityEl.textContent = btn.getAttribute('data-purity') || '—';
        document.getElementById('assignPendingQty').textContent = remQty;
        const wtEl = document.getElementById('assignOrderWt');
        if (wtEl) wtEl.textContent = Number(expWt).toFixed(3) + ' g';

        if (akIdInput) akIdInput.value = '';
        if (akNewNameInput) akNewNameInput.value = '';
        if (akSearchInput) akSearchInput.value = '';
        if (akPhoneInput) akPhoneInput.value = '';
        if (akRateInput) akRateInput.value = '';
        if (akQtyInput) {
            akQtyInput.value = remQty;
            akQtyInput.setAttribute('max', remQty);
        }
        if (akWtInput) akWtInput.value = expWt;
        recalcKarigarLabour();
    });

    // Event-Delegated Three-Dot Row Actions Dropdown (works after AJAX refresh, auto-flips up, never clipped)
    function closeAllRowActionDropdowns() {
        document.querySelectorAll('.erp-action-dropdown.show').forEach(function (m) {
            m.classList.remove('show');
            m.style.position = '';
            m.style.top = '';
            m.style.left = '';
            m.style.right = '';
            m.style.bottom = '';
            m.style.transform = '';
            const btn = m.closest('.ju-row-action-dropdown')?.querySelector('.erp-three-dot-btn');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        });
    }

    document.addEventListener('click', function (e) {
        const toggle = e.target.closest('.ju-row-action-dropdown .erp-three-dot-btn');
        if (toggle) {
            e.preventDefault();
            e.stopPropagation();
            const dd = toggle.closest('.ju-row-action-dropdown');
            const menu = dd?.querySelector('.erp-action-dropdown');
            if (!menu) return;

            const wasOpen = menu.classList.contains('show');
            closeAllRowActionDropdowns();
            if (wasOpen) return;

            menu.classList.add('show');
            toggle.setAttribute('aria-expanded', 'true');
            menu.style.position = 'fixed';
            menu.style.zIndex = '2050';
            menu.style.minWidth = '195px';

            const rect = toggle.getBoundingClientRect();
            const menuH = menu.offsetHeight || 220;
            const menuW = menu.offsetWidth || 195;
            const spaceBelow = window.innerHeight - rect.bottom;
            const topPos = spaceBelow >= menuH + 8
                ? rect.bottom + 4
                : Math.max(8, rect.top - menuH - 4);
            const leftPos = Math.max(8, Math.min(rect.right - menuW, window.innerWidth - menuW - 8));

            menu.style.top = topPos + 'px';
            menu.style.left = leftPos + 'px';
            menu.style.right = 'auto';
            menu.style.bottom = 'auto';
            menu.style.transform = 'none';
            return;
        }

        if (!e.target.closest('.erp-action-dropdown')) {
            closeAllRowActionDropdowns();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllRowActionDropdowns();
        }
    });

    window.addEventListener('scroll', closeAllRowActionDropdowns, true);

    // PDF Selection -> Close modal and let <a target="_blank"> open DOMPDF in a new tab
    document.querySelectorAll('.ju-pdf-category-link').forEach(function (lnk) {
        lnk.addEventListener('click', function () {
            setTimeout(function () { window.JU?.modal?.hide('pdfSelectModal'); }, 200);
        });
    });

    document.querySelectorAll('.ju-excel-category-link').forEach(function (lnk) {
        lnk.addEventListener('click', function () {
            setTimeout(function () { window.JU?.modal?.hide('excelSelectModal'); }, 250);
        });
    });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-view-karigar-jobs');
        if (!btn) return;
        document.getElementById('kjOrderNo').textContent = btn.getAttribute('data-order-no') || '';
        document.getElementById('kjItemName').textContent = btn.getAttribute('data-item-name') || '';
        const jobs = JSON.parse(btn.getAttribute('data-jobs') || '[]');
        const body = document.getElementById('karigarJobModalBody');
        if (!body) return;

        body.innerHTML = jobs.map(function (job) {
            const issuesHtml = (job.issues || []).map(function (m) {
                return '<tr><td>' + esc(m.date) + '</td><td>' + esc(m.type) + '</td><td>' + esc(m.material) +
                    '</td><td>' + esc(m.gross_wt) + 'g</td><td>' + esc(m.fine_wt) + 'g</td></tr>';
            }).join('') || '<tr><td colspan="5" class="text-muted text-center">No material issues</td></tr>';

            const receiptsHtml = (job.receipts || []).map(function (r) {
                return '<tr><td>' + esc(r.receipt_no) + '</td><td>' + esc(r.qty) + '</td><td>' + esc(r.net_wt) +
                    'g</td><td>' + esc(r.fine_wt) + 'g</td><td>' + esc(r.cd_wt) + 'g</td><td>&#8377;' + esc(r.labour) + '</td></tr>';
            }).join('') || '<tr><td colspan="6" class="text-muted text-center">No receipts yet</td></tr>';

            const completeBtn = job.remaining_qty === 0 && job.status !== 'Completed'
                ? '<form method="POST" action="' + esc(job.complete_url) + '" class="d-inline"><input type="hidden" name="_token" value="' + esc(csrfToken) + '"><button type="submit" class="btn btn-sm btn-success">Mark Job Complete</button></form>'
                : '';

            const jobAttHtml = (job.attachments && job.attachments.length)
                ? '<div class="mb-2 d-flex flex-wrap gap-2 align-items-center">' + job.attachments.map(function (a) {
                    return a.type === 'image'
                        ? '<img src="' + esc(a.url) + '" class="ju-kj-zoom" style="width:46px;height:46px;object-fit:cover;border-radius:6px;cursor:zoom-in;border:1px solid #ddd;">'
                        : '<audio controls src="' + esc(a.url) + '" style="height:26px;max-width:180px;"></audio>';
                }).join('') + '</div>'
                : '';

            return '<div class="border rounded-3 p-3 mb-3 bg-light">' +
                '<div class="d-flex justify-content-between align-items-center mb-2">' +
                '<div><strong>' + esc(job.job_no) + '</strong> &middot; ' + esc(job.karigar_name) + ' <span class="badge bg-secondary ms-1">' + esc(job.status) + '</span></div>' +
                completeBtn +
                '</div>' +
                '<div class="small text-muted mb-2">Assigned: ' + esc(job.assigned_qty) + ' | Received: ' + esc(job.received_qty) + ' | Issued Wt: ' + esc(job.issued_wt) + 'g | Labour: ' + esc(job.labour_details) + '</div>' +
                jobAttHtml +
                '<form method="POST" action="' + esc(job.issue_material_url) + '" class="row g-2 align-items-end mb-3 bg-white p-2 rounded border">' +
                '<input type="hidden" name="_token" value="' + esc(csrfToken) + '">' +
                '<div class="col-md-3"><label class="form-label small mb-1">Type</label><select name="issue_type" class="form-select form-select-sm"><option value="issue">Issue Gold</option><option value="return_scrap">Return Scrap</option><option value="return_unused">Return Unused</option></select></div>' +
                '<div class="col-md-3"><label class="form-label small mb-1">Material</label><input type="text" name="material_name" class="form-control form-control-sm" value="Gold" required></div>' +
                '<div class="col-md-2"><label class="form-label small mb-1">Wt (g)</label><input type="number" step="0.001" min="0.001" name="gross_wt" class="form-control form-control-sm" required></div>' +
                '<div class="col-md-2"><label class="form-label small mb-1">Purity %</label><input type="number" step="0.001" min="0.001" max="100" name="purity" class="form-control form-control-sm" value="91.600" required></div>' +
                '<input type="hidden" name="issue_date" value="' + new Date().toISOString().slice(0, 10) + '">' +
                '<div class="col-md-2"><button type="submit" class="btn btn-sm btn-erp-primary w-100">Save</button></div>' +
                '</form>' +
                '<div class="small fw-semibold mb-1">Material History</div>' +
                '<table class="table table-sm table-bordered bg-white mb-2 small"><thead><tr><th>Date</th><th>Type</th><th>Material</th><th>Gross</th><th>Fine</th></tr></thead><tbody>' + issuesHtml + '</tbody></table>' +
                '<div class="small fw-semibold mb-1">Work Receipts</div>' +
                '<table class="table table-sm table-bordered bg-white mb-0 small"><thead><tr><th>Receipt</th><th>Qty</th><th>Net</th><th>Fine</th><th>CD Wt</th><th>Labour</th></tr></thead><tbody>' + receiptsHtml + '</tbody></table>' +
                '</div>';
        }).join('');
    });

    const rwGross = document.getElementById('rwGrossWt');
    const rwStone = document.getElementById('rwStoneWt');
    const rwTunch = document.getElementById('rwTunch');
    const rwWastage = document.getElementById('rwWastagePct');
    const rwCdPurity = document.getElementById('rwCdPurity');
    const rwPreview = document.getElementById('rwCalcPreview');

    function updateRwPreview() {
        if (!rwPreview || !rwGross) return;
        const g = parseFloat(rwGross.value || '0');
        const s = parseFloat(rwStone?.value || '0');
        const t = parseFloat(rwTunch?.value || '0');
        const w = parseFloat(rwWastage?.value || '0');
        const cdP = parseFloat(rwCdPurity?.value || '91.6');
        const net = Math.max(0, g - s);
        const fine = net * ((t + w) / 100);
        const cdWt = cdP > 0 ? fine / (cdP / 100) : net;
        rwPreview.textContent = 'Net: ' + net.toFixed(3) + 'g | Fine: ' + fine.toFixed(3) + 'g | CD: ' + cdWt.toFixed(3) + 'g';
    }
    document.querySelectorAll('.rw-calc').forEach(function (el) {
        el.addEventListener('input', updateRwPreview);
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-receive-work');
        if (!btn) return;
        document.getElementById('receiveWorkForm').setAttribute('action', btn.getAttribute('data-action'));
        document.getElementById('receiveOrderNo').textContent = btn.getAttribute('data-order-no');
        document.getElementById('receiveItemName').textContent = btn.getAttribute('data-item-name');
        const jobs = JSON.parse(btn.getAttribute('data-jobs') || '[]');
        const select = document.getElementById('receiveJobSelect');
        select.innerHTML = '';
        jobs.filter(function (j) { return j.remaining_qty > 0; }).forEach(function (j) {
            const opt = document.createElement('option');
            opt.value = j.id;
            opt.textContent = j.job_no + ' - ' + j.karigar_name + ' (Pending: ' + j.remaining_qty + ')';
            select.appendChild(opt);
        });
        updateRwPreview();
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-confirm-delivery');
        if (!btn) return;
        document.getElementById('confirmDeliveryForm').setAttribute('action', btn.getAttribute('data-action'));
        document.getElementById('deliveryOrderNo').textContent = btn.getAttribute('data-order-no');
        document.getElementById('deliveryCustomer').textContent = btn.getAttribute('data-customer');
        document.getElementById('deliveryItemName').textContent = btn.getAttribute('data-item-name');
        document.getElementById('deliverySoldQty').textContent = btn.getAttribute('data-sold-qty');
        document.getElementById('deliveryDoneQty').textContent = btn.getAttribute('data-delivered-qty');
        const rem = btn.getAttribute('data-remaining-qty') || '1';
        document.getElementById('deliveryPendingQty').textContent = rem;
        const qtyInput = document.getElementById('deliveryQtyInput');
        qtyInput.value = rem;
        qtyInput.setAttribute('max', rem);
    });

    // Centralized async/await AJAX mutations -> wait for DB commit, then refreshOrderDashboard()
    async function submitWorkflowModalForm(formEl, modalId) {
        if (!formEl || !window.JU?.ajax) return;
        if (formEl.dataset.submitting === '1') return;
        formEl.dataset.submitting = '1';
        try {
            const res = await window.JU.ajax.post(formEl.action, new FormData(formEl));
            if (res.ok && res.data?.success) {
                if (modalId) window.JU.modal?.hide(modalId);
                window.JU.notify?.success(res.data.message || 'Updated successfully.');
                await refreshOrderDashboard();
            } else if (res.status === 422 && res.data?.errors) {
                const firstMsg = Object.values(res.data.errors).flat()[0] || 'Validation failed.';
                window.JU.notify?.error(firstMsg);
            } else {
                window.JU.notify?.error(res.data?.message || 'Operation failed.');
            }
        } finally {
            formEl.dataset.submitting = '0';
        }
    }

    document.getElementById('assignKarigarForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        submitWorkflowModalForm(this, 'assignKarigarModal');
    });
    document.getElementById('receiveWorkForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        submitWorkflowModalForm(this, 'receiveWorkModal');
    });
    document.getElementById('confirmDeliveryForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        submitWorkflowModalForm(this, 'confirmDeliveryModal');
    });

    document.addEventListener('submit', async function (e) {
        const delForm = e.target.closest('.ju-delete-order-form');
        if (!delForm || !window.JU?.ajax) return;
        e.preventDefault();
        const orderNo = delForm.getAttribute('data-order-no') || '';
        if (!confirm('Delete order ' + orderNo + '?')) return;
        const res = await window.JU.ajax.post(delForm.action, new FormData(delForm));
        if (res.ok && res.data?.success) {
            window.JU.notify?.success(res.data.message || 'Order deleted.');
            await refreshOrderDashboard();
        } else {
            window.JU.notify?.error(res.data?.message || 'Unable to delete order.');
        }
    });

    document.querySelectorAll('.btn-print-order').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });
});


// =========================================================================
// ORDER SUMMARY & DELETED ORDERS POPUPS
// =========================================================================
document.addEventListener('DOMContentLoaded', function () {
    const cfg = window.JU_ORDER_CONFIG || {};
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const escHtml = function (v) {
        const d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    };

    const fmtINR = function (v) {
        return '₹' + Math.round(Number(v || 0)).toLocaleString('en-IN');
    };

    // Order Summary Loader
    const sumModal = document.getElementById('orderSummaryModal');
    const sumUrgentBtn = document.getElementById('sumUrgentBtn');
    let sumUrgent = false;

    async function loadOrderSummary() {
        if (!cfg.summaryDataUrl) return;
        const params = new URLSearchParams({
            q: document.getElementById('sumSearchInput')?.value || '',
            date_range: document.getElementById('sumDateRange')?.value || 'all',
            metal: document.getElementById('sumMetalFilter')?.value || '',
            payment_type: document.getElementById('sumPaymentFilter')?.value || '',
            urgent_only: sumUrgent ? '1' : '0',
        });

        const res = await window.JU.ajax.get(cfg.summaryDataUrl + '?' + params.toString());
        if (!res.ok) return;
        const data = res.data;

        const setTxt = function (id, val) {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setTxt('sumHeaderDelCount', data.deleted_count ?? 0);
        setTxt('sumKpiTotalOrders', data.cards.total_orders);
        setTxt('sumKpiActiveDelivered', data.cards.active_orders + ' / ' + data.cards.delivered_orders);
        setTxt('sumKpiTotalValue', fmtINR(data.cards.total_value));
        setTxt('sumKpiReceived', fmtINR(data.cards.received_amount));
        setTxt('sumKpiPendingDue', fmtINR(data.cards.pending_due));

        setTxt('sumLiveActive', data.live_status.active_orders);
        setTxt('sumLiveUrgent', data.live_status.urgent_orders);
        setTxt('sumLiveDue3', data.live_status.due_in_3_days);
        setTxt('sumLiveGold', Number(data.live_status.gold_with_karigars).toFixed(3) + ' g');
        setTxt('sumLiveSilver', Number(data.live_status.silver_with_karigars).toFixed(3) + ' g');

        const stageBody = document.getElementById('sumStageTableBody');
        if (stageBody) {
            stageBody.innerHTML = (data.stage_wise || []).map(function (r) {
                return '<tr><td class="fw-semibold">' + escHtml(r.stage) + '</td><td>' + r.orders + '</td><td>' + r.items +
                    '</td><td>' + Number(r.gross).toFixed(3) + ' g</td><td class="text-success fw-semibold">' +
                    Number(r.fine).toFixed(3) + ' g</td><td>' + fmtINR(r.total) + '</td><td class="text-success">' +
                    fmtINR(r.paid) + '</td><td class="text-danger">' + fmtINR(r.balance) + '</td></tr>';
            }).join('');
        }

        const karigarBody = document.getElementById('sumKarigarTableBody');
        if (karigarBody) {
            karigarBody.innerHTML = (data.karigar_wise && data.karigar_wise.length)
                ? data.karigar_wise.map(function (k) {
                    return '<tr><td class="fw-semibold">' + escHtml(k.karigar) + '</td><td>' + k.pending_items +
                        '</td><td>' + k.received + '</td><td class="text-warning fw-semibold">' +
                        Number(k.fine_pending).toFixed(3) + ' g</td></tr>';
                }).join('')
                : '<tr><td colspan="4" class="text-center text-muted py-3">No karigar jobs yet</td></tr>';
        }

        const metalBody = document.getElementById('sumMetalTableBody');
        if (metalBody) {
            metalBody.innerHTML = (data.metal_wise || []).map(function (m) {
                return '<tr><td class="fw-semibold">' + escHtml(m.metal) + '</td><td>' + m.orders +
                    '</td><td class="text-success fw-semibold">' + Number(m.fine).toFixed(3) + ' g</td><td>' +
                    fmtINR(m.total) + '</td><td class="text-danger">' + fmtINR(m.balance) + '</td></tr>';
            }).join('');
        }
    }

    if (sumModal) {
        sumModal.addEventListener('shown.bs.modal', loadOrderSummary);
    }
    ['sumSearchInput', 'sumDateRange', 'sumMetalFilter', 'sumPaymentFilter'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener(id === 'sumSearchInput' ? 'input' : 'change', loadOrderSummary);
        }
    });
    if (sumUrgentBtn) {
        sumUrgentBtn.addEventListener('click', function () {
            sumUrgent = !sumUrgent;
            sumUrgentBtn.classList.toggle('active', sumUrgent);
            loadOrderSummary();
        });
    }

    // Deleted Orders Loader & Restore
    const delModal = document.getElementById('deletedOrdersModal');
    const delUrgentBtn = document.getElementById('delUrgentBtn');
    let delUrgent = false;
    let delPage = 1;
    let delLastPage = 1;

    async function loadDeletedOrders() {
        if (!cfg.deletedDataUrl) return;
        const params = new URLSearchParams({
            q: document.getElementById('delSearchInput')?.value || '',
            date_range: document.getElementById('delDateRange')?.value || 'all',
            metal: document.getElementById('delMetalFilter')?.value || '',
            payment_type: document.getElementById('delPaymentFilter')?.value || '',
            urgent_only: delUrgent ? '1' : '0',
            per_page: document.getElementById('delPerPage')?.value || '10',
            page: String(delPage),
        });

        const res = await window.JU.ajax.get(cfg.deletedDataUrl + '?' + params.toString());
        if (!res.ok) return;
        const data = res.data;

        const setTxt = function (id, val) {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setTxt('delHeaderCount', data.cards.deleted_orders);
        setTxt('delKpiCount', data.cards.deleted_orders);
        setTxt('delKpiTotalValue', fmtINR(data.cards.total_value));
        setTxt('delKpiAdvance', fmtINR(data.cards.advance_received));
        setTxt('delKpiFineWt', 'G ' + Number(data.cards.gold_fine).toFixed(3) + ' • S ' + Number(data.cards.silver_fine).toFixed(3));
        setTxt('delKpiUrgent', data.cards.urgent_orders);

        const body = document.getElementById('deletedOrdersTableBody');
        if (body) {
            if (!data.rows || !data.rows.length) {
                body.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-muted">No orders found</td></tr>';
            } else {
                body.innerHTML = data.rows.map(function (r) {
                    return '<tr>' +
                        '<td>' + r.sno + '</td>' +
                        '<td class="fw-bold">' + escHtml(r.order_no) + (r.is_urgent ? ' <span class="badge bg-danger">URGENT</span>' : '') + '</td>' +
                        '<td class="small text-muted">' + escHtml(r.deleted_on) + '</td>' +
                        '<td><div class="fw-semibold">' + escHtml(r.customer_name) + '</div><div class="small text-muted">' + escHtml(r.customer_phone) + '</div></td>' +
                        '<td>' + escHtml(r.product) + '</td>' +
                        '<td><span class="badge bg-light text-dark border">' + escHtml(r.was_in) + '</span></td>' +
                        '<td>' + escHtml(r.fine_wt) + '</td>' +
                        '<td>' + fmtINR(r.total) + '</td>' +
                        '<td class="text-success">' + fmtINR(r.advance) + '</td>' +
                        '<td>' + escHtml(r.status) + '</td>' +
                        '<td class="text-end"><button type="button" class="btn btn-sm btn-success btn-restore-order" data-url="' + escHtml(r.restore_url) + '" data-order="' + escHtml(r.order_no) + '"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore</button></td>' +
                        '</tr>';
                }).join('');

                body.querySelectorAll('.btn-restore-order').forEach(function (btn) {
                    btn.addEventListener('click', async function () {
                        const ordNo = btn.getAttribute('data-order');
                        if (!confirm('Restore order ' + ordNo + '?')) return;
                        const r = await fetch(btn.getAttribute('data-url'), {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                            },
                        });
                        if (r.ok) {
                            window.JU?.notify?.success('Order ' + ordNo + ' restored successfully.');
                            await loadDeletedOrders();
                            await window.JU?.refreshOrderDashboard?.();
                        } else {
                            window.JU?.notify?.error('Could not restore order ' + ordNo + '.');
                        }
                    });
                });
            }
        }

        const pg = data.pagination;
        delLastPage = pg.last_page || 1;
        setTxt('delPaginationInfo', 'Showing ' + pg.from + '–' + pg.to + ' of ' + pg.total + ' entries');
        setTxt('delCurrentPageBadge', String(pg.current_page));
        const prevBtn = document.getElementById('delPrevBtn');
        const nextBtn = document.getElementById('delNextBtn');
        if (prevBtn) prevBtn.disabled = pg.current_page <= 1;
        if (nextBtn) nextBtn.disabled = pg.current_page >= delLastPage;
    }

    if (delModal) {
        delModal.addEventListener('shown.bs.modal', function () {
            delPage = 1;
            loadDeletedOrders();
        });
    }
    ['delSearchInput', 'delDateRange', 'delMetalFilter', 'delPaymentFilter', 'delPerPage'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener(id === 'delSearchInput' ? 'input' : 'change', function () {
                delPage = 1;
                loadDeletedOrders();
            });
        }
    });
    if (delUrgentBtn) {
        delUrgentBtn.addEventListener('click', function () {
            delUrgent = !delUrgent;
            delUrgentBtn.classList.toggle('active', delUrgent);
            delPage = 1;
            loadDeletedOrders();
        });
    }
    document.getElementById('delPrevBtn')?.addEventListener('click', function () {
        if (delPage > 1) {
            delPage--;
            loadDeletedOrders();
        }
    });
    document.getElementById('delNextBtn')?.addEventListener('click', function () {
        if (delPage < delLastPage) {
            delPage++;
            loadDeletedOrders();
        }
    });
});
