@extends('layouts.app')

@section('title', 'Order Setting')

@section('content')
    @php
        $statusFormats = $setting->status_formats ?? \App\Services\OrderSettingService::DEFAULT_STATUS_FORMATS;
        $enabledCols = $setting->enabled_columns ?? \App\Services\OrderSettingService::DEFAULT_COLUMNS;
        $termsText = implode("\n", is_array($setting->terms_conditions) ? $setting->terms_conditions : []);
        $logoUrl = $setting->logo_path ? asset('storage/' . $setting->logo_path) : ($setting->logo_demo && isset(\App\Services\OrderSettingService::DEMO_ASSETS[$setting->logo_demo]) ? asset(\App\Services\OrderSettingService::DEMO_ASSETS[$setting->logo_demo]) : '');
        $sigUrl = $setting->signature_path ? asset('storage/' . $setting->signature_path) : ($setting->signature_demo && isset(\App\Services\OrderSettingService::DEMO_ASSETS[$setting->signature_demo]) ? asset(\App\Services\OrderSettingService::DEMO_ASSETS[$setting->signature_demo]) : '');
        $wmUrl = $setting->watermark_path ? asset('storage/' . $setting->watermark_path) : ($setting->watermark_demo && isset(\App\Services\OrderSettingService::DEMO_ASSETS[$setting->watermark_demo]) ? asset(\App\Services\OrderSettingService::DEMO_ASSETS[$setting->watermark_demo]) : '');
        $currentFyFull = app(\App\Services\OrderSettingService::class)->indianFinancialYear('full');
        $currentFyShort = app(\App\Services\OrderSettingService::class)->indianFinancialYear('short');
    @endphp

    {{-- Page Subheader --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="ju-os-dot"></span>
            <h1 class="h4 fw-bold mb-0" style="color: #C2410C;">Order Setting</h1>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('orders.index') }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> ORDERS
            </a>
            <button type="button" id="osTopPreviewBtn" class="btn btn-sm btn-outline-warning rounded-pill px-3 fw-semibold">
                <i class="bi bi-eye me-1"></i> Preview receipt
            </button>
        </div>
    </div>

    <form id="orderSettingsForm"
          method="POST"
          action="{{ route('orders.settings.update') }}"
          enctype="multipart/form-data"
          class="pb-5 mb-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="default_format" id="osDefaultFormatInput" value="{{ $setting->default_format }}">
        <input type="hidden" name="remove_logo" id="osRemoveLogoInput" value="0">
        <input type="hidden" name="logo_demo" id="osLogoDemoInput" value="{{ $setting->logo_demo ?? '' }}">
        <input type="hidden" name="remove_signature" id="osRemoveSigInput" value="0">
        <input type="hidden" name="signature_demo" id="osSigDemoInput" value="{{ $setting->signature_demo ?? '' }}">
        <input type="hidden" name="remove_watermark" id="osRemoveWmInput" value="0">
        <input type="hidden" name="watermark_demo" id="osWmDemoInput" value="{{ $setting->watermark_demo ?? '' }}">
        <input type="hidden" name="due_balance_format" id="osDueBalanceFmtInput" value="{{ $setting->due_balance_format ?: 'both' }}">

        <div class="row g-3 align-items-start">
            {{-- Left Categories --}}
            <div class="col-lg-3 col-xl-2">
                <div class="ju-os-sidebar-card">
                    <div class="small fw-bold text-muted text-uppercase px-2 mb-2" style="font-size:0.7rem;letter-spacing:0.05em;">Categories</div>
                    <button type="button" class="ju-os-cat-btn active" data-os-cat="bill_format">
                        <span class="ju-os-cat-ic"><i class="bi bi-receipt"></i></span>
                        <span>Bill format</span>
                    </button>
                    <button type="button" class="ju-os-cat-btn" data-os-cat="branding">
                        <span class="ju-os-cat-ic"><i class="bi bi-image"></i></span>
                        <span>Logo and branding</span>
                    </button>
                    <button type="button" class="ju-os-cat-btn" data-os-cat="numbering">
                        <span class="ju-os-cat-ic"><i class="bi bi-hash"></i></span>
                        <span>Order numbering</span>
                    </button>
                    <button type="button" class="ju-os-cat-btn" data-os-cat="terms">
                        <span class="ju-os-cat-ic"><i class="bi bi-file-text"></i></span>
                        <span>Terms and due balance</span>
                    </button>
                </div>
            </div>

            {{-- Center Configuration --}}
            <div class="col-lg-5 col-xl-6" id="osCenterColumn">
                <div class="ju-os-main-card">
                    {{-- CATEGORY 1: Bill Format --}}
                    <div class="ju-os-pane" data-os-pane="bill_format">
                        <div class="mb-3">
                            <h5 class="fw-bold mb-0">Bill format</h5>
                            <div class="small text-muted">Pick how the order receipt looks. Click a design to select it.</div>
                        </div>

                        <div class="small fw-bold text-muted text-uppercase mb-2" style="font-size:0.72rem;">Receipt Design</div>
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <div class="ju-os-format-card {{ $setting->default_format === 'a4' ? 'selected' : '' }}" data-format-card="a4">
                                    <span class="ju-os-selected-badge {{ $setting->default_format === 'a4' ? '' : 'd-none' }}">&#10003; Selected</span>
                                    <div class="ju-os-format-icon"><i class="bi bi-file-earmark-text"></i></div>
                                    <div class="fw-bold text-dark">A4 Sheet / Voucher</div>
                                    <div class="small text-muted mt-1">Standard full page receipt with shop header, customer details, items table, advance &amp; balance.</div>
                                    <span class="badge bg-light text-dark border mt-2">A4</span>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="ju-os-format-card {{ $setting->default_format === 'thermal' ? 'selected' : '' }}" data-format-card="thermal">
                                    <span class="ju-os-selected-badge {{ $setting->default_format === 'thermal' ? '' : 'd-none' }}">&#10003; Selected</span>
                                    <div class="ju-os-format-icon"><i class="bi bi-printer"></i></div>
                                    <div class="fw-bold text-dark">Thermal (80mm)</div>
                                    <div class="small text-muted mt-1">Narrow roll receipt for counter POS thermal printers.</div>
                                    <span class="badge bg-light text-dark border mt-2">80mm</span>
                                </div>
                            </div>
                        </div>

                        <div class="small fw-bold text-muted text-uppercase mb-2" style="font-size:0.72rem;">Print Format by Order Status</div>
                        <div class="d-flex flex-column gap-2 mb-4">
                            @php
                                $statusRows = [
                                    'pending' => ['Pending / All Orders', 'Print format when order is pending or partially assigned'],
                                    'karigar_work' => ['In Process / Karigar Assign', 'Print format for karigar assignment slips and in-process orders'],
                                    'purchase_pending' => ['Purchase Pending', 'Print format when order is awaiting purchase'],
                                    'ready_for_sale' => ['Ready / Billing', 'Print format when order is ready for billing'],
                                    'delivery_completed' => ['Delivered', 'Print format when order is delivered'],
                                ];
                            @endphp
                            @foreach ($statusRows as $sKey => [$sTitle, $sDesc])
                                <div class="ju-os-row-card">
                                    <div>
                                        <div class="fw-semibold text-dark small">{{ $sTitle }}</div>
                                        <div class="text-muted" style="font-size:0.75rem;">{{ $sDesc }}</div>
                                    </div>
                                    <select name="status_formats[{{ $sKey }}]" class="form-select form-select-sm ju-os-watch" style="max-width: 210px;">
                                        <option value="default" {{ ($statusFormats[$sKey] ?? 'default') === 'default' ? 'selected' : '' }}>Follow Default Bill Format</option>
                                        <option value="a4" {{ ($statusFormats[$sKey] ?? '') === 'a4' ? 'selected' : '' }}>A4 Sheet / Voucher</option>
                                        <option value="thermal" {{ ($statusFormats[$sKey] ?? '') === 'thermal' ? 'selected' : '' }}>Thermal (80mm)</option>
                                    </select>
                                </div>
                            @endforeach
                        </div>

                        {{-- Accordion: Receipt details --}}
                        <div class="ju-section-card mb-3">
                            <div class="ju-section-header" data-bs-toggle="collapse" data-bs-target="#osReceiptDetailsCollapse" aria-expanded="true">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="ju-section-icon"><i class="bi bi-file-text"></i></span>
                                    <div>
                                        <div class="ju-section-title">Receipt details</div>
                                        <div class="text-muted" style="font-size:0.74rem;">Title, header, remark, payment, signature</div>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-down text-warning ju-chevron-icon"></i>
                            </div>
                            <div id="osReceiptDetailsCollapse" class="collapse show ju-section-body">
                                <div class="ju-os-toggle-row">
                                    <div>
                                        <div class="fw-semibold small">Receipt title</div>
                                        <div class="text-muted" style="font-size:0.74rem;">Shown at the top of the receipt</div>
                                    </div>
                                    <input type="text" name="receipt_title" id="osReceiptTitle" class="form-control form-control-sm ju-os-watch" style="max-width: 210px;" value="{{ $setting->receipt_title }}" required>
                                </div>
                                @php
                                    $detailToggles = [
                                        'show_shop_header' => ['Shop name header', 'Your shop name at the top', $setting->show_shop_header],
                                        'show_order_remark' => ['Order remark', 'Remark and description of the order', $setting->show_order_remark],
                                        'show_advance_balance' => ['Advance and balance', 'Total, advance and balance box', $setting->show_advance_balance],
                                        'show_signature_lines' => ['Signature lines', 'Customer and authorised signature', $setting->show_signature_lines],
                                        'show_urgent_tag' => ['Urgent tag', 'Mark urgent orders on the receipt', $setting->show_urgent_tag],
                                    ];
                                @endphp
                                @foreach ($detailToggles as $tName => [$tTitle, $tDesc, $tVal])
                                    <div class="ju-os-toggle-row">
                                        <div>
                                            <div class="fw-semibold small">{{ $tTitle }}</div>
                                            <div class="text-muted" style="font-size:0.74rem;">{{ $tDesc }}</div>
                                        </div>
                                        <label class="ju-switch">
                                            <input type="checkbox" name="{{ $tName }}" value="1" class="ju-os-watch ju-os-switch-input" {{ $tVal ? 'checked' : '' }}>
                                            <span class="ju-switch-slider"></span>
                                            <span class="ju-switch-label">{{ $tVal ? 'On' : 'Off' }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Accordion: Columns on the receipt --}}
                        <div class="ju-section-card">
                            <div class="ju-section-header" data-bs-toggle="collapse" data-bs-target="#osColumnsCollapse" aria-expanded="true">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="ju-section-icon"><i class="bi bi-layout-three-columns"></i></span>
                                    <div>
                                        <div class="ju-section-title">Columns on the receipt</div>
                                        <div class="text-muted" style="font-size:0.74rem;" id="osColCountSummary">{{ count($enabledCols) }} of 13 columns on &middot; up to 12</div>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-down text-warning ju-chevron-icon"></i>
                            </div>
                            <div id="osColumnsCollapse" class="collapse show ju-section-body">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                    <span class="small text-muted fw-semibold">Quick pick:</span>
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 ju-quick-pick" data-pick="simple">Simple</button>
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 ju-quick-pick" data-pick="detailed">Detailed</button>
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 ju-quick-pick" data-pick="karigar">Karigar copy</button>
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 ju-quick-pick" data-pick="clear">Clear all</button>
                                </div>
                                <div id="osColumnsError" class="text-danger small mb-2 d-none">Please enable at least one column.</div>
                                <div class="row g-2">
                                    @foreach ($allColumns as $cKey => $cMeta)
                                        @php $isChecked = in_array($cKey, $enabledCols, true); @endphp
                                        <div class="col-md-6">
                                            <div class="ju-os-col-card">
                                                <div>
                                                    <div class="fw-semibold small">{{ $cMeta['label'] }}</div>
                                                    <div class="text-muted" style="font-size:0.72rem;">{{ $cMeta['desc'] }}</div>
                                                </div>
                                                <label class="ju-switch">
                                                    <input type="checkbox" name="enabled_columns[]" value="{{ $cKey }}" class="ju-os-col-check ju-os-watch ju-os-switch-input" {{ $isChecked ? 'checked' : '' }}>
                                                    <span class="ju-switch-slider"></span>
                                                    <span class="ju-switch-label">{{ $isChecked ? 'On' : 'Off' }}</span>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- CATEGORY 2: Logo and Branding (Exact Reference Image 1) --}}
                    <div class="ju-os-pane d-none" data-os-pane="branding">
                        <div class="mb-3">
                            <h5 class="fw-bold mb-0">Logo and branding</h5>
                            <div class="small text-muted">Add your shop logo, signature or seal, bill watermark and tagline. Try the demo images to see how the bill looks.</div>
                        </div>

                        <div class="row g-3 mb-3">
                            {{-- Shop Logo Card --}}
                            <div class="col-md-6">
                                <div class="ju-os-subcard h-100">
                                    <div class="d-flex align-items-start gap-2 mb-3">
                                        <span class="ju-os-mini-ic"><i class="bi bi-tag-fill"></i></span>
                                        <div>
                                            <div class="fw-bold small">Shop logo</div>
                                            <div class="text-muted" style="font-size:0.74rem;">Shown at the top of printed bills. PNG, JPG or SVG.</div>
                                        </div>
                                    </div>
                                    <div class="ju-os-file-bar mb-2">
                                        <span id="osLogoFileName" class="small text-muted text-truncate">{{ $setting->logo_path ? basename($setting->logo_path) : ($setting->logo_demo ? ucfirst(str_replace('_', ' ', $setting->logo_demo)) . ' (demo)' : 'Choose logo file') }}</span>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button" id="osRemoveLogoBtn" class="btn btn-sm btn-link text-danger p-0 px-1 {{ $logoUrl ? '' : 'd-none' }}" title="Remove logo"><i class="bi bi-x-lg"></i></button>
                                            <label class="btn btn-sm btn-erp-primary px-3 mb-0">
                                                Browse <input type="file" name="logo" id="osLogoFileInput" accept=".png,.jpg,.jpeg,.svg,.webp" class="d-none">
                                            </label>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                        <span class="small text-muted me-1">Try a demo:</span>
                                        <button type="button" class="ju-os-demo-pill {{ $setting->logo_demo === 'gold_ring' ? 'active' : '' }}" data-demo-target="logo" data-demo-key="gold_ring">
                                            <img src="{{ asset('images/order-demos/gold-ring.svg') }}" alt=""> Gold ring
                                        </button>
                                        <button type="button" class="ju-os-demo-pill {{ $setting->logo_demo === 'monogram' ? 'active' : '' }}" data-demo-target="logo" data-demo-key="monogram">
                                            <img src="{{ asset('images/order-demos/monogram.svg') }}" alt=""> Monogram
                                        </button>
                                        <button type="button" class="ju-os-demo-pill {{ $setting->logo_demo === 'diamond' ? 'active' : '' }}" data-demo-target="logo" data-demo-key="diamond">
                                            <img src="{{ asset('images/order-demos/diamond.svg') }}" alt=""> Diamond
                                        </button>
                                    </div>
                                    <div id="osLogoThumbWrap" class="mt-2 {{ $logoUrl ? '' : 'd-none' }}">
                                        <img id="osLogoThumbImg" src="{{ $logoUrl }}" alt="Logo Preview" style="max-height:36px;border-radius:6px;border:1px solid #EAEAEA;padding:2px;">
                                    </div>
                                </div>
                            </div>

                            {{-- Authorised Signature / Seal Card --}}
                            <div class="col-md-6">
                                <div class="ju-os-subcard h-100">
                                    <div class="d-flex align-items-start gap-2 mb-3">
                                        <span class="ju-os-mini-ic"><i class="bi bi-pen-fill"></i></span>
                                        <div>
                                            <div class="fw-bold small">Authorised signature / seal</div>
                                            <div class="text-muted" style="font-size:0.74rem;">Shown above the authorised signature line at the bottom of the bill.</div>
                                        </div>
                                    </div>
                                    <div class="ju-os-file-bar mb-2">
                                        <span id="osSigFileName" class="small text-muted text-truncate">{{ $setting->signature_path ? basename($setting->signature_path) : ($setting->signature_demo ? ucfirst(str_replace('_', ' ', $setting->signature_demo)) . ' (sample)' : 'Choose signature file') }}</span>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button" id="osRemoveSigBtn" class="btn btn-sm btn-link text-danger p-0 px-1 {{ $sigUrl ? '' : 'd-none' }}" title="Remove signature"><i class="bi bi-x-lg"></i></button>
                                            <label class="btn btn-sm btn-erp-primary px-3 mb-0">
                                                Browse <input type="file" name="signature" id="osSigFileInput" accept=".png,.jpg,.jpeg,.svg,.webp" class="d-none">
                                            </label>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                        <span class="small text-muted me-1">Try a demo:</span>
                                        <button type="button" class="ju-os-demo-pill {{ $setting->signature_demo === 'signature' ? 'active' : '' }}" data-demo-target="signature" data-demo-key="signature">
                                            <img src="{{ asset('images/order-demos/signature-sample.svg') }}" alt=""> Signature
                                        </button>
                                        <button type="button" class="ju-os-demo-pill {{ $setting->signature_demo === 'round_seal' ? 'active' : '' }}" data-demo-target="signature" data-demo-key="round_seal">
                                            <img src="{{ asset('images/order-demos/round-seal-sample.svg') }}" alt=""> Round seal
                                        </button>
                                    </div>
                                    <div id="osSigThumbWrap" class="mt-2 {{ $sigUrl ? '' : 'd-none' }}">
                                        <img id="osSigThumbImg" src="{{ $sigUrl }}" alt="Signature Preview" style="max-height:36px;border-radius:6px;border:1px solid #EAEAEA;padding:2px;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Full-Width Bill Watermark Card --}}
                        <div class="ju-os-subcard mb-3">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-8">
                                    <div class="d-flex align-items-start gap-2 mb-3">
                                        <span class="ju-os-mini-ic"><i class="bi bi-droplet-fill"></i></span>
                                        <div>
                                            <div class="fw-bold small">Bill watermark</div>
                                            <div class="text-muted" style="font-size:0.74rem;">Faint image in the centre of printed A4 bills.</div>
                                        </div>
                                    </div>
                                    <div class="ju-os-file-bar mb-2">
                                        <span id="osWmFileName" class="small text-muted text-truncate">{{ $setting->watermark_path ? basename($setting->watermark_path) : ($setting->watermark_demo ? ucfirst(str_replace('_', ' ', $setting->watermark_demo)) . ' (demo)' : 'Choose watermark file') }}</span>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button" id="osRemoveWmBtn" class="btn btn-sm btn-link text-danger p-0 px-1 {{ $wmUrl ? '' : 'd-none' }}" title="Remove watermark"><i class="bi bi-x-lg"></i></button>
                                            <label class="btn btn-sm btn-erp-primary px-3 mb-0">
                                                Browse <input type="file" name="watermark" id="osWmFileInput" accept=".png,.jpg,.jpeg,.svg,.webp" class="d-none">
                                            </label>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mb-3">
                                        <span class="small text-muted me-1">Try a demo:</span>
                                        <button type="button" class="ju-os-demo-pill {{ $setting->watermark_demo === 'gold_ring' ? 'active' : '' }}" data-demo-target="watermark" data-demo-key="gold_ring">
                                            <img src="{{ asset('images/order-demos/gold-ring.svg') }}" alt=""> Gold ring
                                        </button>
                                        <button type="button" class="ju-os-demo-pill {{ $setting->watermark_demo === 'monogram' ? 'active' : '' }}" data-demo-target="watermark" data-demo-key="monogram">
                                            <img src="{{ asset('images/order-demos/monogram.svg') }}" alt=""> Monogram
                                        </button>
                                        <button type="button" class="ju-os-demo-pill {{ $setting->watermark_demo === 'diamond' ? 'active' : '' }}" data-demo-target="watermark" data-demo-key="diamond">
                                            <img src="{{ asset('images/order-demos/diamond.svg') }}" alt=""> Diamond
                                        </button>
                                    </div>

                                    <div class="p-2 rounded-3 border bg-light">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <span class="fw-semibold small">Watermark opacity</span>
                                            <span class="badge bg-warning text-white px-2" id="osWmOpacityBadge">{{ $setting->watermark_opacity ?? 6 }}%</span>
                                        </div>
                                        <input type="range"
                                               name="watermark_opacity"
                                               id="osWmOpacitySlider"
                                               min="1"
                                               max="100"
                                               value="{{ $setting->watermark_opacity ?? 6 }}"
                                               class="form-range ju-os-range ju-os-watch">
                                        <div class="d-flex justify-content-between" style="font-size:0.7rem;">
                                            <span class="text-muted">Light (1%)</span>
                                            <span class="fw-semibold text-warning">Default 6%</span>
                                            <span class="text-muted">Dark (100%)</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="small fw-bold text-muted text-uppercase text-center mb-1" style="font-size:0.68rem;">Watermark Preview</div>
                                    <div class="ju-os-wm-preview-box" id="osWmPreviewBox">
                                        @if ($wmUrl)
                                            <img src="{{ $wmUrl }}" alt="Watermark" style="max-width:75%;max-height:75%;opacity:{{ ($setting->watermark_opacity ?? 6) / 100 }};">
                                        @else
                                            <span class="text-muted small"><i class="bi bi-info-circle me-1"></i>No watermark added yet</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Shop Tagline Card --}}
                        <div class="ju-os-subcard">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="ju-os-mini-ic"><i class="bi bi-bookmark-fill"></i></span>
                                    <div>
                                        <div class="fw-bold small">Shop tagline</div>
                                        <div class="text-muted" style="font-size:0.74rem;">Short line under your shop name (e.g. &ldquo;Purity is our motto&rdquo;)</div>
                                    </div>
                                </div>
                                <span class="badge bg-light text-muted border" id="osTaglineWordCount">0 / 5 words</span>
                            </div>
                            <input type="text"
                                   name="shop_tagline"
                                   id="osTaglineInput"
                                   class="form-control ju-rounded-input ju-os-watch"
                                   placeholder="Purity is our motto"
                                   value="{{ $setting->shop_tagline }}">
                        </div>
                    </div>

                    {{-- CATEGORY 3: Order Numbering (Exact Reference Image 2 - Full Width) --}}
                    <div class="ju-os-pane d-none" data-os-pane="numbering">
                        <div class="mb-3">
                            <h5 class="fw-bold mb-0">Order numbering</h5>
                            <div class="small text-muted">Order ID prefixes and number formatting</div>
                        </div>

                        <div class="ju-os-subcard">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="fw-bold text-warning fs-5">#</span>
                                    <div>
                                        <div class="fw-bold">Order Number Structure</div>
                                        <div class="text-muted small">Select how jewelry order ID numbers are automatically generated and formatted across all receipts, forms and exports.</div>
                                    </div>
                                </div>
                                <span class="badge bg-light text-muted border px-2 py-1">Automatic Sequencing</span>
                            </div>

                            @php $numMode = $setting->numbering_mode ?: 'simple'; @endphp
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="ju-os-radio-card {{ $numMode === 'numeric' ? 'selected' : '' }}">
                                        <input type="radio" name="numbering_mode" value="numeric" class="ju-os-watch" {{ $numMode === 'numeric' ? 'checked' : '' }}>
                                        <div>
                                            <div class="fw-bold small text-dark">Numeric Only</div>
                                            <span class="ju-os-code-pill">00001</span>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="ju-os-radio-card {{ $numMode === 'simple' ? 'selected' : '' }}">
                                        <input type="radio" name="numbering_mode" value="simple" class="ju-os-watch" {{ $numMode === 'simple' ? 'checked' : '' }}>
                                        <div>
                                            <div class="fw-bold small text-dark">Simple Prefix</div>
                                            <span class="ju-os-code-pill">ORD-00001</span>
                                        </div>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <label class="ju-os-radio-card {{ $numMode === 'financial_year' ? 'selected' : '' }}">
                                        <input type="radio" name="numbering_mode" value="financial_year" class="ju-os-watch" {{ $numMode === 'financial_year' ? 'checked' : '' }}>
                                        <div>
                                            <div class="fw-bold small text-dark">Financial Year</div>
                                            <span class="ju-os-code-pill">ORD/{{ $currentFyFull }}/00001</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Order Prefix</label>
                                    <input type="text" name="order_prefix" id="osPrefixInput" class="form-control ju-rounded-input ju-os-watch" value="{{ $setting->order_prefix ?: 'ORD' }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Delimiter</label>
                                    <select name="number_separator" id="osSeparatorInput" class="form-select ju-rounded-input ju-os-watch">
                                        <option value="-" {{ $setting->number_separator === '-' ? 'selected' : '' }}>Dash (-)</option>
                                        <option value="/" {{ $setting->number_separator === '/' ? 'selected' : '' }}>Slash (/)</option>
                                        <option value="_" {{ $setting->number_separator === '_' ? 'selected' : '' }}>Underscore (_)</option>
                                        <option value="" {{ $setting->number_separator === '' ? 'selected' : '' }}>No Separator</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Padding Digits</label>
                                    <select name="number_padding" id="osPaddingInput" class="form-select ju-rounded-input ju-os-watch">
                                        <option value="3" {{ (int) $setting->number_padding === 3 ? 'selected' : '' }}>3 Digits (001)</option>
                                        <option value="4" {{ (int) $setting->number_padding === 4 ? 'selected' : '' }}>4 Digits (0001)</option>
                                        <option value="5" {{ (int) $setting->number_padding === 5 ? 'selected' : '' }}>5 Digits (00001)</option>
                                        <option value="6" {{ (int) $setting->number_padding === 6 ? 'selected' : '' }}>6 Digits (000001)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Starting Sequence Number</label>
                                    <input type="number" name="next_order_number" id="osNextNumInput" min="1" step="1" class="form-control ju-rounded-input ju-os-watch" value="{{ $setting->next_order_number ?: 1 }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Financial Year Format</label>
                                    <select name="fy_format" id="osFyFormatInput" class="form-select ju-rounded-input ju-os-watch">
                                        <option value="full" {{ ($setting->fy_format ?: 'full') === 'full' ? 'selected' : '' }}>Full ({{ $currentFyFull }})</option>
                                        <option value="short" {{ $setting->fy_format === 'short' ? 'selected' : '' }}>Short ({{ $currentFyShort }})</option>
                                    </select>
                                </div>
                            </div>

                            <div class="ju-os-num-preview-box">
                                <div class="small fw-bold text-muted text-uppercase mb-1" style="font-size:0.7rem;letter-spacing:0.06em;">
                                    <i class="bi bi-eye text-success me-1"></i> LIVE ORDER NUMBER PREVIEW
                                </div>
                                <div class="fw-bold fs-4 font-monospace text-dark" id="osOrderNumberPreview">{{ $nextOrderPreview }}</div>
                            </div>
                        </div>
                    </div>

                    {{-- CATEGORY 4: Terms and Due Balance (Exact Reference Image 3 - Full Width) --}}
                    <div class="ju-os-pane d-none" data-os-pane="terms">
                        <div class="mb-3">
                            <h5 class="fw-bold mb-0">Terms and due balance</h5>
                            <div class="small text-muted">Customer pending balance, invoice terms &amp; disclaimer</div>
                        </div>

                        {{-- 1. Due Balance Display in Bill & PDF --}}
                        <div class="ju-os-accent-card ju-os-accent-green mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="ju-os-mini-ic" style="background:#DCFCE7;color:#15803D;"><i class="bi bi-scale"></i></span>
                                    <span class="fw-bold">1. Due Balance Display in Bill &amp; PDF</span>
                                </div>
                                <span class="badge rounded-pill" style="background:#ECFDF5;color:#15803D;border:1px solid #86EFAC;">Customer Pending Balance</span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="ju-os-mini-ic" style="background:#ECFDF5;color:#15803D;"><i class="bi bi-eye"></i></span>
                                    <div>
                                        <div class="fw-bold small">Customer Pending Balance Format</div>
                                        <div class="small text-muted">
                                            Bill Preview: <span class="ju-os-bill-preview-pill" id="osDueBalancePreview">10.000 gm Gold Due (&#8377;1,00,000.00)</span>
                                        </div>
                                    </div>
                                </div>
                                @php $balFmt = $setting->due_balance_format ?: 'both'; @endphp
                                <div class="ju-os-segmented">
                                    <button type="button" class="ju-os-seg-btn {{ $balFmt === 'both' ? 'active' : '' }}" data-bal-fmt="both">Metal + &#8377; (Both)</button>
                                    <button type="button" class="ju-os-seg-btn {{ $balFmt === 'metal_only' ? 'active' : '' }}" data-bal-fmt="metal_only">Metal Only</button>
                                    <button type="button" class="ju-os-seg-btn {{ $balFmt === 'rupee_only' ? 'active' : '' }}" data-bal-fmt="rupee_only">&#8377; Only</button>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            {{-- 2. Invoice Terms & Conditions --}}
                            <div class="col-md-7">
                                <div class="ju-os-accent-card ju-os-accent-orange h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="ju-os-mini-ic"><i class="bi bi-hammer"></i></span>
                                            <span class="fw-bold">2. Invoice Terms &amp; Conditions</span>
                                        </div>
                                        <span class="badge rounded-pill" style="background:#FFF3E6;color:#C2410C;border:1px solid #FDBA74;">One Rule Per Line</span>
                                    </div>
                                    <textarea name="terms_conditions" rows="6" class="form-control ju-rounded-input ju-os-watch" placeholder="1. Goods once sold will not be taken back or exchanged.">{{ $termsText }}</textarea>
                                </div>
                            </div>

                            {{-- 3. Legal Disclaimer --}}
                            <div class="col-md-5">
                                <div class="ju-os-accent-card ju-os-accent-purple h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="ju-os-mini-ic" style="background:#EEF2FF;color:#4F46E5;"><i class="bi bi-shield-check"></i></span>
                                            <span class="fw-bold">3. Legal Disclaimer</span>
                                        </div>
                                        <span class="badge rounded-pill" style="background:#EEF2FF;color:#4F46E5;border:1px solid #C7D2FE;">Footer Note</span>
                                    </div>
                                    <textarea name="declaration_text" rows="6" class="form-control ju-rounded-input ju-os-watch" placeholder="Subjected to Jurisdiction only&#10;E &amp; O.E">{{ $setting->declaration_text }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Live Preview --}}
            <div class="col-lg-4" id="osLivePreviewColumn">
                <div class="ju-os-preview-card sticky-top" style="top: 84px;">
                    <div class="small fw-bold text-muted text-uppercase mb-2" style="font-size:0.72rem;letter-spacing:0.05em;">Live Preview</div>
                    <div id="osLivePreviewSheet" class="ju-os-preview-sheet"></div>
                    <div class="text-center mt-2">
                        <button type="button" id="osBottomPreviewBtn" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
                            <i class="bi bi-zoom-in me-1 text-warning"></i> Click to open
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Fixed Bottom Save Bar --}}
        <div class="ju-os-save-bar">
            <div class="d-flex align-items-center gap-2">
                <span id="osSaveStateText" class="small fw-semibold text-success">All changes saved</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" id="osDiscardBtn" class="btn btn-light border px-3">Discard</button>
                <button type="submit" id="osSaveBtn" class="btn btn-erp-primary px-4" disabled>
                <i class="bi bi-save me-1"></i> Save settings
            </button>
        </div>
        </div>
    </form>

    {{-- Confirm Security MPIN Modal (Matches Reference Image 2) --}}
    <div class="modal fade" id="osMpinModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
            <div class="modal-content ju-mpin-modal border-0 shadow-lg overflow-hidden">
                <div class="ju-mpin-top-bar"></div>
                <div class="modal-body p-4 text-center position-relative">
                    <button type="button" class="ju-close-btn position-absolute" style="top: 14px; right: 14px;" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>

                    <div class="ju-mpin-lock-box mx-auto mb-3">
                        <i class="bi bi-lock-fill"></i>
                    </div>

                    <h5 class="fw-bold mb-1" id="osMpinTitle" style="color: #1F2937;">
                        {{ $hasMpin ? 'Confirm Security MPIN' : 'Set Up Security MPIN' }}
                    </h5>
                    <p class="small text-muted mb-4" id="osMpinDesc">
                        {{ $hasMpin ? 'Enter your 4-digit Security MPIN to apply and save your order settings.' : 'Create a 4-digit Security MPIN to protect and save your order settings.' }}
                    </p>

                    <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                        <span class="small fw-bold text-muted text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                            <i class="bi bi-key-fill text-warning me-1"></i>4-DIGIT MPIN
                        </span>
                        <button type="button" id="osMpinToggleBtn" class="btn btn-sm btn-light border rounded-pill px-2 py-0" style="font-size: 0.74rem;">
                            <i class="bi bi-eye me-1"></i><span>Show MPIN</span>
                        </button>
                    </div>

                    <div class="d-flex justify-content-center gap-3 mb-2" id="osMpinBoxes">
                        <input type="password" inputmode="numeric" maxlength="1" autocomplete="one-time-code" class="ju-mpin-box" aria-label="MPIN digit 1">
                        <input type="password" inputmode="numeric" maxlength="1" autocomplete="off" class="ju-mpin-box" aria-label="MPIN digit 2">
                        <input type="password" inputmode="numeric" maxlength="1" autocomplete="off" class="ju-mpin-box" aria-label="MPIN digit 3">
                        <input type="password" inputmode="numeric" maxlength="1" autocomplete="off" class="ju-mpin-box" aria-label="MPIN digit 4">
                    </div>

                    <div id="osMpinError" class="text-danger small fw-semibold mb-3 d-none"></div>

                    <button type="button" id="osMpinVerifyBtn" class="btn btn-erp-primary w-100 py-2 fw-semibold rounded-3 mt-2" disabled>
                        <i class="bi bi-check-circle me-1"></i> Verify &amp; Save Settings
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    window.JU_ORDER_SETTING_CONFIG = {
        previewUrl: @json(route('orders.settings.preview')),
        allColumns: @json($allColumns),
        hasMpin: @json($hasMpin),
        initialLogoUrl: @json($logoUrl),
        initialSigUrl: @json($sigUrl),
        initialWmUrl: @json($wmUrl),
        fyFull: @json($currentFyFull),
        fyShort: @json($currentFyShort),
        demoAssets: {
            gold_ring: @json(asset('images/order-demos/gold-ring.svg')),
            monogram: @json(asset('images/order-demos/monogram.svg')),
            diamond: @json(asset('images/order-demos/diamond.svg')),
            signature: @json(asset('images/order-demos/signature-sample.svg')),
            round_seal: @json(asset('images/order-demos/round-seal-sample.svg'))
        }
    };
</script>
<script src="{{ asset('js/order-settings.js') }}?v={{ filemtime(public_path('js/order-settings.js')) }}"></script>
@endpush
