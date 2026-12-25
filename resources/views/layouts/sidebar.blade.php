<aside id="erpSidebar" class="erp-sidebar" aria-label="Primary Navigation">
    <div>
        <button type="button"
                id="erpDesktopSidebarToggle"
                class="erp-sidebar-toggle-btn d-none d-lg-flex"
                title="Collapse Menu"
                aria-expanded="true">
            <i class="bi bi-layout-sidebar-inset"></i>
            <span class="erp-side-label">Collapse Menu</span>
        </button>

        <nav class="erp-sidebar-nav">
            <a href="{{ route('dashboard') }}"
               class="erp-side-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}"
               title="Dashboard"
               data-tooltip="Dashboard">
                <i class="bi bi-house-door"></i>
                <span class="erp-side-label">Dashboard</span>
            </a>

            <a href="{{ route('orders.index') }}"
               class="erp-side-link {{ request()->routeIs('orders.*') ? 'active' : '' }}"
               title="Orders"
               data-tooltip="Orders">
                <i class="bi bi-cart3"></i>
                <span class="erp-side-label">Orders</span>
            </a>

            <a href="{{ route('sales.create') }}"
               class="erp-side-link {{ request()->routeIs('sales.*') ? 'active' : '' }}"
               title="Sell Bill"
               data-tooltip="Sell Bill">
                <i class="bi bi-receipt"></i>
                <span class="erp-side-label">Sell Bill</span>
            </a>

            <a href="{{ route('purchases.create') }}"
               class="erp-side-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}"
               title="Purchase"
               data-tooltip="Purchase">
                <i class="bi bi-bag-check"></i>
                <span class="erp-side-label">Purchase</span>
            </a>

            @php
                $karigarActive = request()->routeIs('karigar.*');
                $workJobsActive = request()->routeIs('karigar.index');
                $issueWorkActive = request()->routeIs('karigar.issue-work');
                $advEmergencyActive = request()->routeIs('karigar.advance-emergency');
                $karigarReportActive = request()->routeIs('karigar.report-page');
            @endphp

            <div class="erp-side-group {{ $karigarActive ? 'is-open' : '' }}" id="erpKarigarMenuGroup">
                <button type="button"
                        class="erp-side-link erp-side-parent w-100 text-start border-0 {{ $karigarActive ? 'is-parent-active' : '' }}"
                        id="erpKarigarMenuToggle"
                        aria-expanded="{{ $karigarActive ? 'true' : 'false' }}"
                        title="Karigar Work"
                        data-tooltip="Karigar Work">
                    <i class="bi bi-wrench"></i>
                    <span class="erp-side-label flex-grow-1">Karigar Work</span>
                    <i class="bi bi-chevron-down erp-side-chevron ms-auto"></i>
                </button>

                <div class="erp-side-submenu" id="erpKarigarSubmenu">
                    <a href="{{ route('karigar.index') }}"
                       class="erp-sub-link {{ $workJobsActive ? 'active' : '' }}">
                        <span class="erp-sub-dot"></span>
                        <span>Work Jobs</span>
                    </a>
                    <a href="{{ route('karigar.issue-work') }}"
                       class="erp-sub-link {{ $issueWorkActive ? 'active' : '' }}">
                        <span class="erp-sub-dot"></span>
                        <span>Issue Work</span>
                    </a>
                    <a href="{{ route('karigar.advance-emergency') }}"
                       class="erp-sub-link {{ $advEmergencyActive ? 'active' : '' }}">
                        <span class="erp-sub-dot"></span>
                        <span>Advance &amp; Emergency</span>
                    </a>
                    <a href="{{ route('karigar.report-page') }}"
                       class="erp-sub-link {{ $karigarReportActive ? 'active' : '' }}">
                        <span class="erp-sub-dot"></span>
                        <span>Karigar Report</span>
                    </a>
                </div>
            </div>

            <span class="erp-side-link disabled" title="Inventory (Coming Soon)" data-tooltip="Inventory" aria-disabled="true">
                <i class="bi bi-box-seam"></i>
                <span class="erp-side-label">Inventory</span>
            </span>

            <span class="erp-side-link disabled" title="Reports (Coming Soon)" data-tooltip="Reports" aria-disabled="true">
                <i class="bi bi-bar-chart-line"></i>
                <span class="erp-side-label">Reports</span>
            </span>

            <span class="erp-side-link disabled" title="Settings (Coming Soon)" data-tooltip="Settings" aria-disabled="true">
                <i class="bi bi-gear"></i>
                <span class="erp-side-label">Settings</span>
            </span>
        </nav>
    </div>

    <div class="erp-sidebar-bottom d-none d-lg-flex">
        <i class="bi bi-gem"></i>
    </div>
</aside>

<script>
    (function () {
        var sb = document.getElementById('erpSidebar');
        if (window.innerWidth >= 992 && localStorage.getItem('ju_sidebar_collapsed') === '1') {
            if (sb) sb.classList.add('collapsed');
        }

        var grp = document.getElementById('erpKarigarMenuGroup');
        var tog = document.getElementById('erpKarigarMenuToggle');
        if (grp && tog) {
            if (!grp.classList.contains('is-open') && localStorage.getItem('ju_karigar_menu_open') === '1') {
                grp.classList.add('is-open');
                tog.setAttribute('aria-expanded', 'true');
            }
            tog.addEventListener('click', function () {
                if (sb && sb.classList.contains('collapsed') && window.innerWidth >= 992) {
                    window.location.href = @json(route('karigar.index'));
                    return;
                }
                var open = grp.classList.toggle('is-open');
                tog.setAttribute('aria-expanded', open ? 'true' : 'false');
                localStorage.setItem('ju_karigar_menu_open', open ? '1' : '0');
            });
        }
    })();
</script>
