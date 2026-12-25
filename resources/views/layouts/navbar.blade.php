<header class="erp-navbar">
    <div class="d-flex align-items-center justify-content-between gap-3 w-100">
        <div class="d-flex align-items-center gap-3">
            <button id="erpSidebarToggle"
                    type="button"
                    class="btn btn-light border d-lg-none"
                    aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
            </button>

            <a href="{{ route('dashboard') }}" class="ju-brand-link" title="Go to Dashboard">
                <span class="ju-logo-halo">
                    <span class="ju-logo-box">JU</span>
                </span>
                <span class="lh-1">
                    <span class="ju-brand-text d-block">JUST UDHARI</span>
                    <span class="text-muted" style="font-size: 0.7rem; font-weight: 500;">Jewellery ERP</span>
                </span>
            </a>
        </div>

        <form action="{{ route('orders.index') }}" method="GET" class="erp-global-search d-none d-md-flex">
            <i class="bi bi-search text-muted"></i>
            <input type="text"
                   id="erpGlobalSearchInput"
                   name="q"
                   value="{{ request('q') }}"
                   class="form-control border-0 bg-transparent shadow-none p-0"
                   placeholder="Search order, customer, mobile, item, karigar...">
            <span class="ju-kbd-pill d-none d-lg-inline-block">Ctrl + /</span>
            @if (request('q'))
                <a href="{{ route('orders.index') }}" class="text-muted small text-decoration-none" title="Clear">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </form>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="erp-icon-circle position-relative" title="Notifications">
                <i class="bi bi-bell"></i>
                <span class="erp-notif-dot"></span>
            </button>
            <button type="button" class="erp-icon-circle" title="Help">
                <i class="bi bi-question-circle"></i>
            </button>

            <div class="dropdown">
                <button class="btn p-0 border-0 d-flex align-items-center gap-2 dropdown-toggle erp-profile-btn"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    <span class="erp-avatar">JU</span>
                    <span class="text-start d-none d-sm-block lh-sm">
                        <span class="d-block fw-semibold text-dark" style="font-size: 0.85rem;">Admin</span>
                        <span class="d-block text-muted" style="font-size: 0.72rem;">Jewellery ERP</span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                    <li><a class="dropdown-item small" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                    <li><a class="dropdown-item small" href="{{ route('orders.index') }}"><i class="bi bi-box-seam me-2"></i>Order Management</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>
