{{-- Exact Just Udhari Style Create / Edit Order Popup --}}
<div class="modal fade" id="orderFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable ju-modal-dialog">
        <form id="juOrderForm"
              method="POST"
              action="{{ route('orders.store') }}"
              enctype="multipart/form-data"
              class="modal-content ju-order-modal">
            @csrf
            <input type="hidden" name="_method" id="juOrderFormMethod" value="POST">
            <input type="hidden" name="submission_token" id="juSubmissionToken" value="">
            <input type="hidden" name="customer_id" id="juCustomerId" value="{{ old('customer_id') }}">
            <input type="hidden" name="is_urgent" id="juIsUrgentInput" value="{{ old('is_urgent', '0') }}">

            {{-- Fixed Light Cream Header --}}
            <div class="ju-modal-header">
                <h5 class="fw-bold mb-0" id="juOrderModalTitle" style="color: #1F1F29; font-size: 1.15rem;">Create new order</h5>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="ju-top-meta">
                        <label class="ju-top-meta-label"><i class="bi bi-calendar3 text-warning me-1"></i>Order date</label>
                        <input type="date"
                               name="order_date"
                               id="juOrderDate"
                               class="form-control form-control-sm ju-meta-input"
                               value="{{ old('order_date', date('Y-m-d')) }}"
                               required>
                    </div>

                    <div class="ju-top-meta">
                        <label class="ju-top-meta-label"><i class="bi bi-calendar-check text-danger me-1"></i>Delivery date</label>
                        <input type="date"
                               name="due_date"
                               id="juDeliveryDate"
                               class="form-control form-control-sm ju-meta-input ju-date-highlight"
                               value="{{ old('due_date', date('Y-m-d', strtotime('+7 days'))) }}">
                    </div>

                    <div class="ju-top-meta">
                        <label class="ju-top-meta-label"><i class="bi bi-hash text-warning me-1"></i>Order ID</label>
                        <input type="text"
                               id="juOrderIdDisplay"
                               class="form-control form-control-sm ju-order-id-pill"
                               value="{{ $nextOrderNum }}"
                               readonly>
                    </div>

                    <button type="button" class="ju-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            {{-- Scrollable Body --}}
            <div class="modal-body ju-modal-body">
                {{-- Row 1: Customer Name & Phone Number --}}
                <div class="row g-2 mb-2">
                    <div class="col-md-6 position-relative">
                        <div class="ju-icon-input ju-icon-input-active">
                            <i class="bi bi-person text-warning"></i>
                            <input type="text"
                                   name="customer_name"
                                   id="juCustomerName"
                                   autocomplete="off"
                                   class="form-control border-0 shadow-none p-0"
                                   placeholder="Customer name"
                                   value="{{ old('customer_name') }}"
                                   required>
                        </div>
                        <div id="juCustomerDropdown" class="ju-customer-dropdown d-none"></div>
                    </div>
                    <div class="col-md-6">
                        <div class="ju-icon-input">
                            <i class="bi bi-telephone text-warning"></i>
                            <input type="tel"
                                   name="customer_phone"
                                   id="juCustomerPhone"
                                   maxlength="10"
                                   inputmode="numeric"
                                   autocomplete="tel-national"
                                   class="form-control border-0 shadow-none p-0 ju-phone-input"
                                   placeholder="Phone number"
                                   value="{{ old('customer_phone') }}"
                                   required>
                        </div>
                    </div>
                </div>

                {{-- Row 2: Remark --}}
                <div class="mb-2">
                    <label class="form-label ju-field-title">Remark</label>
                    <textarea name="notes"
                              id="juMainRemark"
                              rows="2"
                              class="form-control ju-rounded-input"
                              placeholder="Design details or customer notes...">{{ old('notes') }}</textarea>
                </div>

                {{-- Row 3: Advance (₹) --}}
                <div class="mb-3">
                    <label class="form-label ju-field-title">Advance (&#8377;)</label>
                    <div class="ju-suffix-input">
                        <input type="number"
                               step="0.01"
                               min="0"
                               id="juTopAdvanceInput"
                               class="form-control border-0 shadow-none p-0 bg-transparent"
                               value="0">
                        <span class="text-muted fw-semibold">&#8377;</span>
                    </div>
                </div>

                {{-- Items Container (Supports Multiple Items) --}}
                <div id="juOrderItemsWrapper">
                    <div class="ju-item-block mb-2" data-item-index="0">
                        <input type="hidden" name="items[0][id]" class="ju-item-id" value="" disabled>

                        {{-- Accordion 1: Order Details (Collapsed by default) --}}
                        <div class="ju-section-card mb-2">
                            <div class="ju-section-header collapsed"
                                 data-bs-toggle="collapse"
                                 data-bs-target="#juOrderDetailsCollapse_0"
                                 aria-expanded="false">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="ju-section-icon"><i class="bi bi-file-earmark-text"></i></span>
                                    <span class="ju-section-title">Order details</span>
                                    <span class="ju-section-badge ju-details-summary">Gold 22K &middot; no product selected</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-danger ju-remove-item-btn d-none">Remove</button>
                                    <i class="bi bi-chevron-down text-warning ju-chevron-icon"></i>
                                </div>
                            </div>

                            <div id="juOrderDetailsCollapse_0" class="collapse ju-section-body">
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-box"></i></span>Metal :</label>
                                            <select name="items[0][metal]" class="form-select ju-rounded-input ju-metal-select" required>
                                                @foreach (array_keys($metalMasters) as $metalName)
                                                    <option value="{{ $metalName }}" {{ $metalName === 'Gold' ? 'selected' : '' }}>{{ $metalName }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-star"></i></span>Carat :</label>
                                            <select name="items[0][carat]" class="form-select ju-rounded-input ju-carat-select" required>
                                                @foreach ($metalMasters['Gold']['carats'] as $caratKey => $caratInfo)
                                                    <option value="{{ $caratKey }}" {{ $caratKey === '22K' ? 'selected' : '' }}>{{ $caratKey }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-percent"></i></span>% Purity :</label>
                                            <input type="number" step="0.01" min="0.01" max="100" name="items[0][purity_pct]" class="form-control ju-rounded-input ju-purity-input fw-semibold text-warning" value="91.67" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-gem"></i></span><span class="ju-rate-label">Gold rate :</span></label>
                                            <div class="ju-suffix-input flex-grow-1">
                                                <input type="number" step="0.01" min="0" name="items[0][gold_rate]" class="form-control border-0 shadow-none p-0 ju-rate-input" value="15125.55">
                                                <span class="text-muted small">/gm</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-card-list"></i></span>Jewellery type :</label>
                                            <select name="items[0][jewellery_type]" class="form-select ju-rounded-input ju-type-select">
                                                <option value="">Choose type...</option>
                                                @foreach ($jewelleryTypes as $jType)
                                                    <option value="{{ $jType }}">{{ $jType }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-info-circle"></i></span>Product name :</label>
                                            <select name="items[0][item_name]" class="form-select ju-rounded-input ju-product-select">
                                                <option value="">Choose product...</option>
                                                @foreach ($productNames as $pName)
                                                    <option value="{{ $pName }}">{{ $pName }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-rulers"></i></span>Size :</label>
                                            <input type="text" name="items[0][size]" class="form-control ju-rounded-input ju-size-input" placeholder="e.g. 12, 2.4">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-layers"></i></span>Qty :</label>
                                            <input type="number" min="1" name="items[0][qty]" class="form-control ju-rounded-input ju-qty-input" value="1" required>
                                        </div>
                                    </div>

                                    <div class="col-md-12">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-chat-dots"></i></span>Remark :</label>
                                            <input type="text" name="items[0][item_remark]" class="form-control ju-rounded-input ju-item-remark-input" placeholder="Note for this item (design, size etc.)">
                                        </div>
                                    </div>

                                    {{-- Collapsible Design Attachments (Images + Voice Notes) --}}
                                    <div class="col-12">
                                        <div class="ju-attach-card">
                                            <div class="ju-attach-header collapsed"
                                                 data-bs-toggle="collapse"
                                                 data-bs-target="#juDesignAttachCollapse_0"
                                                 aria-expanded="false">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="ju-mini-ic"><i class="bi bi-paperclip"></i></span>
                                                    <span class="fw-semibold small" style="color: #D95B00;">Design Attachments</span>
                                                    <span class="badge bg-light text-dark border ju-attach-count" style="font-size: 0.7rem;">0 files</span>
                                                </div>
                                                <i class="bi bi-chevron-down text-warning ju-chevron-icon"></i>
                                            </div>
                                            <div id="juDesignAttachCollapse_0" class="collapse p-2 border-top bg-white">
                                                <div class="row g-2">
                                                    {{-- Multi Image Upload + Camera --}}
                                                    <div class="col-md-6">
                                                        <div class="ju-dropzone p-2 text-center">
                                                            <div class="small fw-semibold mb-1"><i class="bi bi-images text-warning me-1"></i>Design Images (JPG, PNG, WEBP &bull; max 5MB)</div>
                                                            <div class="d-flex justify-content-center gap-2 flex-wrap">
                                                                <label class="btn btn-sm btn-outline-warning mb-0">
                                                                    <i class="bi bi-folder2-open me-1"></i>Gallery
                                                                    <input type="file" name="items[0][images][]" accept=".jpg,.jpeg,.png,.webp" multiple class="d-none ju-item-images-input">
                                                                </label>
                                                                <label class="btn btn-sm btn-outline-secondary mb-0">
                                                                    <i class="bi bi-camera me-1"></i>Camera
                                                                    <input type="file" accept="image/*" capture="environment" class="d-none ju-item-camera-input">
                                                                </label>
                                                            </div>
                                                            <div class="ju-image-thumbs d-flex flex-wrap gap-2 mt-2 justify-content-start"></div>
                                                        </div>
                                                    </div>

                                                    {{-- Voice Recorder + Audio Upload --}}
                                                    <div class="col-md-6">
                                                        <div class="ju-dropzone p-2">
                                                            <div class="small fw-semibold mb-1 text-center"><i class="bi bi-mic text-warning me-1"></i>Voice Instructions (MP3, WAV, M4A, WEBM)</div>
                                                            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                                                                <button type="button" class="btn btn-sm btn-erp-primary ju-rec-start-btn">
                                                                    <i class="bi bi-record-circle me-1"></i>Start Recording
                                                                </button>
                                                                <button type="button" class="btn btn-sm btn-danger d-none ju-rec-stop-btn">
                                                                    <i class="bi bi-stop-circle me-1"></i>Stop (<span class="ju-rec-timer">00:00</span>)
                                                                </button>
                                                                <label class="btn btn-sm btn-outline-secondary mb-0">
                                                                    <i class="bi bi-upload me-1"></i>Audio File
                                                                    <input type="file" name="items[0][voices][]" accept=".mp3,.wav,.m4a,.webm,audio/*" multiple class="d-none ju-item-voices-input">
                                                                </label>
                                                            </div>
                                                            <div class="small text-muted text-center mt-1 ju-rec-status"></div>
                                                            <div class="ju-voice-list d-flex flex-column gap-1 mt-2"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="ju-existing-attachments d-flex flex-wrap gap-2 mt-2"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Accordion 2: Item Weight (Collapsed by default) --}}
                        <div class="ju-section-card">
                            <div class="ju-section-header collapsed"
                                 data-bs-toggle="collapse"
                                 data-bs-target="#juItemWeightCollapse_0"
                                 aria-expanded="false">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="ju-section-icon"><i class="bi bi-speedometer2"></i></span>
                                    <span class="ju-section-title">Item weight</span>
                                    <span class="ju-section-badge ju-weight-summary">Weight not entered yet</span>
                                </div>
                                <i class="bi bi-chevron-down text-warning ju-chevron-icon"></i>
                            </div>

                            <div id="juItemWeightCollapse_0" class="collapse ju-section-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <button type="button" id="juAddItemBtn" class="btn btn-sm btn-outline-warning fw-semibold rounded-pill px-3">
                                        <i class="bi bi-plus-lg me-1"></i> Add Item
                                    </button>
                                    <button type="button" class="btn btn-sm ju-toggle-fields-btn">
                                        <i class="bi bi-gear-fill text-primary me-1"></i> Show / hide fields
                                    </button>
                                </div>

                                <div class="row g-3 align-items-center">
                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-box-seam"></i></span>Gross (gm) :</label>
                                            <div class="ju-suffix-input flex-grow-1">
                                                <input type="number" step="0.001" min="0" name="items[0][gross_wt]" class="form-control border-0 shadow-none p-0 ju-gross-input" value="0.000" required>
                                                <span class="fw-semibold small">gm</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-dash-circle"></i></span>Less (gm) :</label>
                                            <div class="ju-suffix-input flex-grow-1">
                                                <input type="number" step="0.001" min="0" name="items[0][less_wt]" class="form-control border-0 shadow-none p-0 ju-less-input" value="0.000">
                                                <span class="fw-semibold small">gm</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6 ju-optional-field">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-fire"></i></span>Wastage (gm) :</label>
                                            <div class="ju-suffix-input flex-grow-1">
                                                <input type="number" step="0.001" min="0" class="form-control border-0 shadow-none p-0 bg-transparent ju-wastage-gm-display ju-wastage-gm-input" value="0.000">
                                                <span class="fw-semibold small">gm</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 ju-optional-field">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-percent"></i></span>Wastage (%) :</label>
                                            <input type="number" step="0.01" min="0" max="100" name="items[0][wastage_pct]" class="form-control ju-rounded-input ju-wastage-pct-input" value="0.00">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-sliders"></i></span>Net (gm) :</label>
                                            <div class="ju-suffix-input flex-grow-1 bg-light">
                                                <input type="number" step="0.001" class="form-control border-0 shadow-none p-0 bg-transparent fw-semibold ju-net-display" value="0.000" readonly>
                                                <span class="fw-semibold small">gm</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-check-circle"></i></span>Fine (gm) :</label>
                                            <div class="ju-suffix-input flex-grow-1 bg-light">
                                                <input type="number" step="0.001" class="form-control border-0 shadow-none p-0 bg-transparent fw-bold text-warning ju-fine-display" value="0.000" readonly>
                                                <span class="fw-semibold small">gm</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-hammer"></i></span>Making (&#8377;) :</label>
                                            <div class="d-flex gap-2 flex-grow-1">
                                                <div class="ju-suffix-input flex-grow-1">
                                                    <input type="number" step="0.01" min="0" name="items[0][making_charges]" class="form-control border-0 shadow-none p-0 ju-making-input" value="0">
                                                    <span class="text-muted small">&#8377;</span>
                                                </div>
                                                <select name="items[0][making_unit]" class="form-select ju-rounded-input ju-making-unit" style="max-width: 110px;">
                                                    <option value="per_gram">/gm</option>
                                                    <option value="per_piece">/pc</option>
                                                    <option value="fixed">Fixed</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 ju-optional-field">
                                        <div class="ju-inline-row">
                                            <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-tools"></i></span>Labour (&#8377;) :</label>
                                            <div class="ju-suffix-input flex-grow-1">
                                                <input type="number" step="0.01" min="0" name="items[0][labour_amount]" class="form-control border-0 shadow-none p-0 ju-labour-input" value="0">
                                                <span class="text-muted small">&#8377;</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Accordion 3: Payment Summary (Collapsed by default) --}}
                <div class="ju-section-card">
                    <div class="ju-section-header collapsed"
                         data-bs-toggle="collapse"
                         data-bs-target="#juPaymentSummaryCollapse"
                         aria-expanded="false">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="ju-section-icon"><i class="bi bi-credit-card"></i></span>
                            <span class="ju-section-title">Payment summary</span>
                            <span class="ju-pill-chip ju-pill-orange" id="juSummaryBillChip">&#8377;0</span>
                            <span class="ju-pill-chip" id="juSummaryPcsChip">0 pcs</span>
                            <span class="ju-pill-chip ju-pill-green" id="juSummaryWtChip">0.000 gm</span>
                            <span class="ju-pill-chip" id="juSummaryMakingChip">&#8377;0</span>
                        </div>
                        <i class="bi bi-chevron-down text-warning ju-chevron-icon"></i>
                    </div>

                    <div id="juPaymentSummaryCollapse" class="collapse ju-section-body">
                        <div class="row g-2 mb-3" style="max-width: 680px;">
                            <div class="col-12">
                                <div class="ju-inline-row">
                                    <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-plus-circle"></i></span>Others (&#8377;) :</label>
                                    <div class="ju-suffix-input flex-grow-1">
                                        <input type="number" step="0.01" min="0" name="other_charges" id="juOtherCharges" class="form-control border-0 shadow-none p-0" value="0">
                                        <span class="text-muted small">&#8377;</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="ju-inline-row">
                                    <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-receipt"></i></span>Total amount (&#8377;) :</label>
                                    <div class="ju-suffix-input flex-grow-1 bg-light">
                                        <input type="text" id="juTotalAmountDisplay" class="form-control border-0 shadow-none p-0 bg-transparent fw-bold text-warning" value="0" readonly>
                                        <span class="text-muted small">&#8377;</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="ju-inline-row">
                                    <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-wallet2"></i></span>Cash adv. (&#8377;) :</label>
                                    <div class="ju-suffix-input flex-grow-1">
                                        <input type="number" step="0.01" min="0" name="cash_advance" id="juCashAdvance" class="form-control border-0 shadow-none p-0" value="0.00">
                                        <span class="text-muted small">&#8377;</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div id="juOnlinePaymentsList" class="d-flex flex-column gap-2">
                                    <div class="ju-inline-row ju-online-row">
                                        <label class="ju-inline-label"><span class="ju-mini-ic"><i class="bi bi-bank"></i></span>Online adv. (&#8377;) :</label>
                                        <div class="d-flex gap-2 flex-grow-1">
                                            <div class="ju-suffix-input flex-grow-1">
                                                <input type="hidden" name="online_advances[0][id]" class="ju-online-id" value="" disabled>
                                                <input type="number" step="0.01" min="0" name="online_advances[0][amount]" class="form-control border-0 shadow-none p-0 ju-online-amount" value="0.00">
                                                <span class="text-muted small">&#8377;</span>
                                            </div>
                                            <select name="online_advances[0][payment_mode]" class="form-select ju-rounded-input ju-bank-select" style="max-width: 145px;">
                                                <option value="">Bank</option>
                                                @foreach ($bankAccounts as $bank)
                                                    <option value="{{ $bank->bank_name }}">{{ $bank->bank_name }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="online_advances[0][reference_no]" class="form-control ju-rounded-input" style="max-width: 130px;" placeholder="Ref No.">
                                            <button type="button" id="juAddOnlinePaymentBtn" class="btn btn-light border rounded-3" title="Add Multiple Payments">
                                                <i class="bi bi-plus-lg"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="ju-metal-adv-box mb-3">
                            <div class="d-flex flex-column flex-md-row align-items-md-center gap-2">
                                <label class="ju-inline-label mb-0"><span class="ju-mini-ic"><i class="bi bi-box"></i></span>Metal adv. (gm) :</label>
                                <div class="d-flex gap-2 flex-grow-1 align-items-center">
                                    <button type="button" id="juMetalSummaryTrigger" class="ju-metal-summary-pill flex-grow-1 text-start">
                                        <span class="small fw-semibold" id="juMetalAdvPreview">
                                            <span class="text-warning">G: 0.000</span> &bull; <span class="text-muted">S: 0.000</span>
                                        </span>
                                    </button>
                                    <select name="metal_advance_type" id="juMetalAdvanceType" class="form-select ju-rounded-input" style="max-width: 120px;">
                                        <option value="Gold">Gold</option>
                                        <option value="Silver">Silver</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Expandable Metal Pay Details Panel --}}
                            <div id="juMetalPayDetailsPanel" class="ju-metal-details-panel mt-3 d-none">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="ju-mini-ic"><i class="bi bi-box"></i></span>
                                        <span class="fw-bold small" style="color: #D95B00;">Metal pay details</span>
                                    </div>
                                    <button type="button" id="juCloseMetalPanelBtn" class="ju-metal-close-btn" aria-label="Close Metal Pay Details">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>

                                {{-- Gold & Silver Tabs --}}
                                <div class="ju-metal-tabs mb-3">
                                    <button type="button" class="ju-metal-tab active" data-metal-tab="gold">
                                        <span class="ju-metal-dot ju-dot-gold"></span> Gold
                                    </button>
                                    <button type="button" class="ju-metal-tab" data-metal-tab="silver">
                                        <span class="ju-metal-dot ju-dot-silver"></span> Silver
                                    </button>
                                </div>

                                {{-- Gold Pane --}}
                                <div id="juMetalPaneGold" class="ju-metal-pane">
                                    <div class="row g-2 mb-2">
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Metal type</label>
                                            <select id="juGoldSubType" class="form-select form-select-sm ju-rounded-input">
                                                <option value="Kacha">Kacha</option>
                                                <option value="Pakka">Pakka</option>
                                                <option value="Jewellery">Jewellery</option>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Gold jewellery type</label>
                                            <select id="juGoldJewelleryType" class="form-select form-select-sm ju-rounded-input">
                                                <option value="">Gold Jewellery Type...</option>
                                                @foreach ($jewelleryTypes as $jType)
                                                    <option value="{{ $jType }}">{{ $jType }}</option>
                                                @endforeach
                                                <option value="Old Gold">Old Gold</option>
                                                <option value="Gold Coin / Bar">Gold Coin / Bar</option>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Gross (gm)</label>
                                            <div class="ju-suffix-input ju-metal-input-sm">
                                                <input type="number" step="0.001" min="0" id="juGoldGross" class="form-control border-0 shadow-none p-0 ju-metal-gross" data-metal="gold" placeholder="Gross (gm)">
                                                <span class="small fw-semibold">gm</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Net (gm)</label>
                                            <div class="ju-suffix-input ju-metal-input-sm">
                                                <input type="number" step="0.001" min="0" id="juGoldNet" class="form-control border-0 shadow-none p-0 ju-metal-net" data-metal="gold" placeholder="Net (gm)">
                                                <span class="small fw-semibold">gm</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Tunch %</label>
                                            <input type="number" step="0.01" min="0" max="100" id="juGoldTunch" class="form-control form-control-sm ju-rounded-input ju-metal-tunch" data-metal="gold" placeholder="Tunch %">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Fine (gm)</label>
                                            <div class="ju-suffix-input ju-metal-input-sm bg-light">
                                                <input type="text" id="juGoldFine" class="form-control border-0 shadow-none p-0 bg-transparent fw-semibold ju-metal-fine" data-metal="gold" value="0.000" readonly>
                                                <span class="small fw-semibold">gm</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Rate (/1gm)</label>
                                            <input type="number" step="0.01" min="0" id="juGoldRate" class="form-control form-control-sm ju-rounded-input ju-metal-rate" data-metal="gold" value="{{ $metalMasters['Gold']['carats']['24K']['rate'] ?? 16500 }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Amount (&#8377;)</label>
                                            <div class="ju-suffix-input ju-metal-input-sm bg-light">
                                                <input type="text" id="juGoldAmount" class="form-control border-0 shadow-none p-0 bg-transparent fw-semibold ju-metal-amount" data-metal="gold" placeholder="Amount (₹)" readonly>
                                                <span class="small text-muted">&#8377;</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Silver Pane --}}
                                <div id="juMetalPaneSilver" class="ju-metal-pane d-none">
                                    <div class="row g-2 mb-2">
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Metal type</label>
                                            <select id="juSilverSubType" class="form-select form-select-sm ju-rounded-input">
                                                <option value="Kacha">Kacha</option>
                                                <option value="Pakka">Pakka</option>
                                                <option value="Jewellery">Jewellery</option>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Silver jewellery type</label>
                                            <select id="juSilverJewelleryType" class="form-select form-select-sm ju-rounded-input">
                                                <option value="">Silver Jewellery Type...</option>
                                                @foreach ($jewelleryTypes as $jType)
                                                    <option value="{{ $jType }}">{{ $jType }}</option>
                                                @endforeach
                                                <option value="Old Silver">Old Silver</option>
                                                <option value="Silver Coin / Bar">Silver Coin / Bar</option>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Gross (gm)</label>
                                            <div class="ju-suffix-input ju-metal-input-sm">
                                                <input type="number" step="0.001" min="0" id="juSilverGross" class="form-control border-0 shadow-none p-0 ju-metal-gross" data-metal="silver" placeholder="Gross (gm)">
                                                <span class="small fw-semibold">gm</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Net (gm)</label>
                                            <div class="ju-suffix-input ju-metal-input-sm">
                                                <input type="number" step="0.001" min="0" id="juSilverNet" class="form-control border-0 shadow-none p-0 ju-metal-net" data-metal="silver" placeholder="Net (gm)">
                                                <span class="small fw-semibold">gm</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Tunch %</label>
                                            <input type="number" step="0.01" min="0" max="100" id="juSilverTunch" class="form-control form-control-sm ju-rounded-input ju-metal-tunch" data-metal="silver" placeholder="Tunch %">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Fine (gm)</label>
                                            <div class="ju-suffix-input ju-metal-input-sm bg-light">
                                                <input type="text" id="juSilverFine" class="form-control border-0 shadow-none p-0 bg-transparent fw-semibold ju-metal-fine" data-metal="silver" value="0.000" readonly>
                                                <span class="small fw-semibold">gm</span>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Rate (/1gm)</label>
                                            <input type="number" step="0.01" min="0" id="juSilverRate" class="form-control form-control-sm ju-rounded-input ju-metal-rate" data-metal="silver" value="{{ $metalMasters['Silver']['carats']['999']['rate'] ?? 110 }}">
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="ju-metal-lbl">Amount (&#8377;)</label>
                                            <div class="ju-suffix-input ju-metal-input-sm bg-light">
                                                <input type="text" id="juSilverAmount" class="form-control border-0 shadow-none p-0 bg-transparent fw-semibold ju-metal-amount" data-metal="silver" placeholder="Amount (₹)" readonly>
                                                <span class="small text-muted">&#8377;</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Added Metal Entries List + Hidden Form Inputs --}}
                                <div id="juMetalEntriesList" class="d-flex flex-column gap-1 mb-2"></div>
                                <div id="juMetalHiddenInputs"></div>

                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="small fw-semibold text-muted">Total metal value</span>
                                        <button type="button" id="juAddMetalEntryBtn" class="btn btn-sm btn-outline-warning rounded-pill px-2 py-0" style="font-size: 0.74rem;">
                                            <i class="bi bi-plus-lg"></i> Add entry
                                        </button>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="fw-bold text-success fs-6" id="juTotalMetalValueDisplay">&#8377; 0.00</span>
                                        <button type="button" id="juMetalDoneBtn" class="btn ju-btn-metal-done">
                                            <i class="bi bi-check-lg me-1"></i> Done
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="ju-totals-strip mb-2">
                            <div class="ju-total-cell">
                                <div class="ju-total-caption">TOTAL BILL</div>
                                <div class="ju-total-figure text-dark" id="juStripTotalBill">&#8377;0</div>
                            </div>
                            <div class="ju-total-cell">
                                <div class="ju-total-caption">PAID AMOUNT</div>
                                <div class="ju-total-figure text-success" id="juStripPaidAmount">&#8377;0</div>
                            </div>
                            <div class="ju-total-cell border-start ps-3">
                                <div class="ju-total-caption text-danger">BALANCE DUE</div>
                                <div class="ju-total-figure text-danger" id="juStripBalanceDue">&#8377;0</div>
                            </div>
                        </div>

                        <div class="ju-customer-bal-strip">
                            <div class="fw-semibold text-warning small">Customer balance</div>
                            <div class="text-center">
                                <div class="text-muted" style="font-size: 0.72rem;">Cash</div>
                                <div class="fw-bold small" id="juCustCashBal">&#8377;0</div>
                            </div>
                            <div class="text-center">
                                <div class="text-muted" style="font-size: 0.72rem;">Gold</div>
                                <div class="fw-bold small" id="juCustGoldBal">0.000</div>
                            </div>
                            <div class="text-center">
                                <div class="text-muted" style="font-size: 0.72rem;">Silver</div>
                                <div class="fw-bold small" id="juCustSilverBal">0.000</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Fixed Centered Footer --}}
            <div class="modal-footer ju-modal-footer justify-content-center gap-2">
                <button type="button" id="juUrgentToggleBtn" class="btn ju-btn-urgent">
                    <i class="bi bi-lightning-fill me-1"></i> URGENT
                </button>
                <button type="submit" name="action_type" value="create_and_print" class="btn ju-btn-print">
                    <i class="bi bi-printer me-1"></i> Create &amp; print
                </button>
                <button type="submit" name="action_type" value="submit" class="btn ju-btn-create">
                    <i class="bi bi-check-lg me-1"></i> Create order
                </button>
            </div>
        </form>
    </div>
</div>
