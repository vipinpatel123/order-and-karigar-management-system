@extends('layouts.app')

@section('title', 'Karigar Work Settings')

@section('content')
<div class="d-flex flex-column" style="min-height: calc(100vh - 108px);">
    {{-- Compact Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
            <span style="width:7px;height:7px;border-radius:50%;background:#FF7900;display:inline-block;"></span>
            <h1 class="h5 fw-bold mb-0" style="color: var(--erp-text);">Karigar Work Settings</h1>
        </div>
        <a href="{{ route('karigar.index') }}" class="btn btn-sm bg-white border rounded-pill px-3 fw-semibold text-dark">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>

    <div id="ksAlertBox" class="alert d-none small rounded-3 mb-3"></div>

    <form id="karigarSettingsForm" enctype="multipart/form-data" class="d-flex flex-column flex-grow-1">
        <input type="hidden" name="security_mpin" id="ksMpinHidden">

        <div class="row g-3 flex-grow-1 align-items-start pb-3">
            {{-- 4-Tab Navigation (Horizontal on Mobile, Vertical on Desktop) --}}
            <div class="col-12 col-lg-3">
                <div class="bg-white rounded-4 border p-2">
                    <div class="d-flex d-lg-block flex-nowrap overflow-auto gap-1" id="ksTabNav">
                        @foreach ([
                            'general' => ['icon' => 'bi-sliders', 'label' => 'General Settings'],
                            'numbering' => ['icon' => 'bi-hash', 'label' => 'Job & Voucher Numbering'],
                            'print' => ['icon' => 'bi-printer', 'label' => 'PDF & Print Settings'],
                            'branding' => ['icon' => 'bi-image', 'label' => 'Logo & Branding / Terms'],
                        ] as $tKey => $tMeta)
                            <button type="button"
                                    class="btn btn-sm text-start text-nowrap rounded-3 px-3 py-2 fw-semibold w-lg-100 ks-tab-btn {{ $tKey === 'general' ? 'active' : '' }}"
                                    data-tab="{{ $tKey }}"
                                    style="{{ $tKey === 'general' ? 'background:#FFF4EB;color:#FF7900;' : 'background:transparent;color:#475569;' }}">
                                <i class="bi {{ $tMeta['icon'] }} me-2"></i>{{ $tMeta['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Clean White Content Area --}}
            <div class="col-12 col-lg-9">
                {{-- 1. General Settings --}}
                <div class="bg-white rounded-4 border p-4 ks-tab-pane" data-pane="general">
                    <h6 class="fw-bold mb-3 text-dark">General Settings</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Default CD Purity</label>
                            <select name="default_cd_purity" class="form-select form-select-sm rounded-3">
                                @foreach (['99.50', '99.90', '99.99'] as $cp)
                                    <option value="{{ $cp }}" {{ number_format((float) $setting->default_cd_purity, 2, '.', '') === $cp ? 'selected' : '' }}>{{ $cp }}%</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Default Stock Source</label>
                            <select name="default_stock_source" class="form-select form-select-sm rounded-3">
                                <option value="bullion" {{ $setting->default_stock_source === 'bullion' ? 'selected' : '' }}>Bullion Gold</option>
                                <option value="kacha" {{ $setting->default_stock_source === 'kacha' ? 'selected' : '' }}>Kacha Gold</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Default Expected Delivery Days</label>
                            <input type="number" min="0" max="365" name="default_delivery_days" class="form-control form-control-sm rounded-3" value="{{ $setting->default_delivery_days }}">
                        </div>

                        <div class="col-12 pt-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="deduct_shop_stock_default" value="1" id="ksDeductDef" {{ $setting->deduct_shop_stock_default ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="ksDeductDef">Deduct Metal from Shop Stock by Default</label>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Job & Voucher Numbering --}}
                <div class="bg-white rounded-4 border p-4 ks-tab-pane d-none" data-pane="numbering">
                    <h6 class="fw-bold mb-3 text-dark">Job &amp; Voucher Numbering</h6>
                    @php
                        $jobNum = $setting->numbering_config['job'] ?? \App\Services\KarigarSettingService::DEFAULT_NUMBERING['job'];
                        $vchNum = $setting->numbering_config['voucher'] ?? \App\Services\KarigarSettingService::DEFAULT_NUMBERING['voucher'];
                        $recNum = $setting->numbering_config['recovery'] ?? \App\Services\KarigarSettingService::DEFAULT_NUMBERING['recovery'];
                        $pad = (int) ($jobNum['padding'] ?? 4);
                    @endphp
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Work Job Prefix</label>
                            <input type="text" name="job_prefix" id="ksJobPrefix" class="form-control form-control-sm rounded-3 ks-num-inp" value="{{ $jobNum['prefix'] }}" maxlength="10" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Advance Voucher Prefix</label>
                            <input type="text" name="voucher_prefix" id="ksVoucherPrefix" class="form-control form-control-sm rounded-3 ks-num-inp" value="{{ $vchNum['prefix'] }}" maxlength="10" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Recovery Voucher Prefix</label>
                            <input type="text" name="recovery_prefix" id="ksRecoveryPrefix" class="form-control form-control-sm rounded-3 ks-num-inp" value="{{ $recNum['prefix'] }}" maxlength="10" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Number Padding</label>
                            <input type="number" min="2" max="8" name="number_padding" id="ksNumPadding" class="form-control form-control-sm rounded-3 ks-num-inp" value="{{ $pad }}" required>
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded-3 border bg-light">
                                <div class="small fw-semibold text-muted mb-2">Live Number Preview</div>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge bg-white text-dark border px-3 py-2">Work Job: <strong style="color:#FF7900;" id="ksPrevJob">{{ $numberingPreviews['job'] ?? 'KW-0001' }}</strong></span>
                                    <span class="badge bg-white text-dark border px-3 py-2">Advance Voucher: <strong style="color:#FF7900;" id="ksPrevVoucher">{{ $numberingPreviews['voucher'] ?? 'KAV-0001' }}</strong></span>
                                    <span class="badge bg-white text-dark border px-3 py-2">Recovery Voucher: <strong style="color:#FF7900;" id="ksPrevRecovery">{{ $numberingPreviews['recovery'] ?? 'KAR-0001' }}</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. PDF & Print Settings --}}
                <div class="bg-white rounded-4 border p-4 ks-tab-pane d-none" data-pane="print">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold mb-0 text-dark">PDF &amp; Print Settings</h6>
                        <div class="d-flex gap-2">
                            <a href="{{ route('karigar.settings.preview-pdf') }}" target="_blank" id="ksPreviewPdfBtn" class="btn btn-sm btn-outline-danger rounded-3 fw-semibold">
                                <i class="bi bi-eye me-1"></i> Preview PDF
                            </a>
                            <a href="{{ route('karigar.settings.preview-pdf', ['download' => 1]) }}" id="ksDownloadPdfBtn" class="btn btn-sm btn-outline-success rounded-3 fw-semibold">
                                <i class="bi bi-download me-1"></i> Download PDF
                            </a>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Document Type</label>
                            <select id="ksPreviewDocType" class="form-select form-select-sm rounded-3">
                                @foreach ($documentTypes as $dk => $dl)
                                    <option value="{{ $dk }}">{{ $dl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Paper Format</label>
                            <select id="ksPaperFormatSelect" class="form-select form-select-sm rounded-3">
                                <option value="a4_portrait">A4</option>
                                <option value="thermal_80mm">80mm Thermal</option>
                            </select>
                            @foreach ($documentTypes as $docKey => $docLabel)
                                @php $curFmt = ($setting->print_formats[$docKey] ?? 'a4_portrait') === 'thermal_80mm' ? 'thermal_80mm' : 'a4_portrait'; @endphp
                                <input type="hidden" name="print_formats[{{ $docKey }}]" class="ks-doc-fmt-hidden" data-doc="{{ $docKey }}" value="{{ $curFmt }}">
                            @endforeach
                        </div>
                    </div>

                    <div class="row g-2 mb-3 pt-2 border-top">
                        @foreach ([
                            'shop_logo' => 'Show Shop Logo',
                            'karigar_name_mobile' => 'Show Karigar Details',
                            'remarks' => 'Show Remarks',
                            'signature' => 'Show Signature',
                            'terms_conditions' => 'Show Terms & Conditions',
                        ] as $fKey => $fLabel)
                            @php $checked = ($setting->print_fields[$fKey] ?? true); @endphp
                            <div class="col-md-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="print_fields[{{ $fKey }}]" value="1" id="ksPf_{{ $fKey }}" {{ $checked ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold" for="ksPf_{{ $fKey }}">{{ $fLabel }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="border rounded-3 p-2 bg-light">
                        <div class="small fw-semibold text-muted mb-1">Live PDF Preview</div>
                        <iframe id="ksPreviewFrame" src="{{ route('karigar.settings.preview-pdf') }}" style="width: 100%; height: 280px; border: 1px solid #e5e7eb; background: #fff;"></iframe>
                    </div>
                </div>

                {{-- 4. Logo & Branding / Terms --}}
                <div class="bg-white rounded-4 border p-4 ks-tab-pane d-none" data-pane="branding">
                    <h6 class="fw-bold mb-3 text-dark">Logo &amp; Branding / Terms</h6>
                    <div class="row g-3">
                        @foreach ([
                            'logo' => ['label' => 'Shop Logo', 'path' => $setting->logo_path],
                            'signature' => ['label' => 'Authorized Signature', 'path' => $setting->signature_path],
                            'seal' => ['label' => 'Shop Stamp', 'path' => $setting->seal_path],
                        ] as $imgKey => $imgMeta)
                            <div class="col-md-4">
                                <div class="p-3 rounded-3 border bg-light h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-bold">{{ $imgMeta['label'] }}</span>
                                        <label class="small text-danger mb-0">
                                            <input type="checkbox" name="remove_{{ $imgKey }}" value="1"> Remove
                                        </label>
                                    </div>
                                    <input type="file" name="{{ $imgKey }}" class="form-control form-control-sm ks-img-input" data-preview="ksPrev_{{ $imgKey }}" accept=".jpg,.jpeg,.png,.webp">
                                    <div class="mt-2">
                                        <img id="ksPrev_{{ $imgKey }}"
                                             src="{{ $imgMeta['path'] ? asset('storage/' . $imgMeta['path']) : '' }}"
                                             class="rounded border {{ $imgMeta['path'] ? '' : 'd-none' }}"
                                             style="max-height: 52px;" alt="">
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Terms &amp; Conditions</label>
                            <textarea name="terms_work_issue" rows="4" class="form-control form-control-sm rounded-3" placeholder="Enter terms &amp; conditions printed on Karigar slips...">{{ $setting->terms_work_issue }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sticky Bottom Footer (Cancel & Save Settings only) --}}
        <div class="bg-white border-top px-3 py-2 mt-auto d-flex justify-content-end align-items-center gap-2 rounded-3"
             style="position: sticky; bottom: 0; z-index: 20;">
            <a href="{{ route('karigar.index') }}" class="btn btn-sm btn-light border rounded-3 px-4 fw-semibold">Cancel</a>
            <button type="button" id="ksSaveTriggerBtn" class="btn btn-sm btn-erp-primary rounded-3 px-4 fw-semibold">
                <i class="bi bi-check-lg me-1"></i> Save Settings
            </button>
        </div>
    </form>
</div>

    {{-- Security MPIN Verification Modal --}}
    <div class="modal fade" id="ksMpinModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 rounded-4 shadow-lg">
                <div class="modal-header border-bottom" style="background: #FFF8F2;">
                    <h6 class="modal-title fw-bold text-dark"><i class="bi bi-shield-lock text-warning me-2"></i>Verify Security MPIN</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div id="ksMpinError" class="alert alert-danger d-none small mb-2"></div>
                    <label class="form-label small fw-semibold">Enter 4-digit MPIN *</label>
                    <input type="password" id="ksMpinInput" maxlength="4" inputmode="numeric" class="form-control text-center fw-bold fs-5" placeholder="••••">
                    @if (! $hasMpin)
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">No MPIN set yet; entering 4 digits will initialize it.</div>
                    @endif
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="ksConfirmMpinBtn" class="btn btn-sm btn-erp-primary px-3">Verify &amp; Save</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.KARIGAR_SETTINGS_CONFIG = {
            updateUrl: @json(route('karigar.settings.update')),
            previewPdfUrl: @json(route('karigar.settings.preview-pdf')),
        };
    </script>
    <script src="{{ asset('js/karigar-settings.js') }}?v={{ filemtime(public_path('js/karigar-settings.js')) }}"></script>
@endpush
