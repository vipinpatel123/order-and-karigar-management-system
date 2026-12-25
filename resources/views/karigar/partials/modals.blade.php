{{-- 1. Add Karigar Modal --}}
<div class="modal fade" id="addKarigarModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3" style="background: #FFF8F2; border-radius: 16px 16px 0 0;">
                <h5 class="modal-title fw-bold text-dark mb-0" style="font-size: 1.05rem;">
                    <i class="bi bi-person-plus me-2" style="color: #FF7900;"></i>Add New Karigar
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addKarigarForm" novalidate>
                <div class="modal-body p-4">
                    <div id="addKarigarAlert" class="alert alert-danger d-none small mb-3"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Karigar ID <span class="text-danger">*</span></label>
                            <input type="text" id="akKarigarCode" class="form-control form-control-sm rounded-3 fw-bold bg-light" value="{{ $nextKarigarCode ?? 'KAR-0001' }}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Karigar Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="akNameInput" class="form-control form-control-sm rounded-3" required placeholder="Enter karigar name">
                            <div class="invalid-feedback">Karigar name is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Mobile Number <span class="text-danger">*</span></label>
                            <input type="text" name="phone" id="akPhoneInput" class="form-control form-control-sm rounded-3 ju-phone-input" maxlength="10" inputmode="numeric" required placeholder="Enter 10 digit mobile">
                            <div class="invalid-feedback">Enter valid 10-digit Indian mobile starting with 6-9.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Alternate Mobile</label>
                            <input type="text" name="alternate_phone" id="akAltPhoneInput" class="form-control form-control-sm rounded-3 ju-phone-input" maxlength="10" inputmode="numeric" placeholder="Enter 10 digit mobile">
                            <div class="invalid-feedback">Enter valid 10-digit Indian mobile starting with 6-9.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Address</label>
                            <textarea name="address" id="akAddressInput" rows="2" class="form-control form-control-sm rounded-3" placeholder="Enter address"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Specialization / Work Type</label>
                            <select name="specialty" id="akSpecialtySelect" class="form-select form-select-sm rounded-3">
                                <option value="">-- Select Work Type --</option>
                                <option value="Gold Jewellery">Gold Jewellery</option>
                                <option value="Silver Jewellery">Silver Jewellery</option>
                                <option value="Ring Making">Ring Making</option>
                                <option value="Chain Making">Chain Making</option>
                                <option value="Bangle Making">Bangle Making</option>
                                <option value="Stone Setting">Stone Setting</option>
                                <option value="Polishing">Polishing</option>
                                <option value="Jewellery Repair">Jewellery Repair</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Remarks</label>
                            <input type="text" name="remarks" id="akRemarksInput" class="form-control form-control-sm rounded-3" placeholder="Enter remarks (optional)">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-sm btn-light border rounded-3 px-3 fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-erp-primary rounded-3 px-4 fw-semibold" id="saveKarigarBtn">
                        <i class="bi bi-check-lg me-1"></i> Save Karigar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 2. Direct Assign Karigar / Edit Job Modal --}}
<div class="modal fade" id="directJobModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; max-height: 92vh;">
            <form id="directJobForm" enctype="multipart/form-data">
                <input type="hidden" id="djJobId" name="job_id" value="">
                <input type="hidden" id="djIsUrgentInput" name="is_urgent" value="0">

                {{-- Fixed Header --}}
                <div class="modal-header border-bottom px-4 py-3" style="background: #FFF8F2; border-radius: 20px 20px 0 0;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between w-100 gap-2">
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="djModalTitle">Direct Assign Karigar</h5>
                            <div class="small text-muted">Assign independent manufacturing work without a customer order</div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div>
                                <label class="form-label mb-0 text-muted" style="font-size:0.7rem;">Issue Date</label>
                                <input type="date" name="issue_date" id="djIssueDate" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div>
                                <label class="form-label mb-0 text-muted" style="font-size:0.7rem;">Expected Date</label>
                                <input type="date" name="expected_completion_date" id="djExpectedDate" class="form-control form-control-sm">
                            </div>
                            <div>
                                <label class="form-label mb-0 text-muted" style="font-size:0.7rem;">Job ID</label>
                                <input type="text" id="djJobNo" class="form-control form-control-sm fw-bold bg-white" value="{{ $nextJobNo }}" readonly style="width: 155px;">
                            </div>
                            <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                    </div>
                </div>

                {{-- Scrollable Body --}}
                <div class="modal-body p-4" style="overflow-y: auto; max-height: calc(92vh - 145px);">
                    <div id="djFormErrors" class="alert alert-danger d-none small mb-3"></div>

                    {{-- Karigar Selection --}}
                    <div class="row g-3 mb-3">
                        <div class="col-md-5 position-relative">
                            <label class="form-label small fw-semibold">Karigar Name *</label>
                            <input type="hidden" name="karigar_id" id="djKarigarId">
                            <input type="text" name="karigar_name" id="djKarigarSearch" class="form-control" autocomplete="off" placeholder="Search Karigar by name or mobile..." required>
                            <div id="djKarigarDropdown" class="list-group position-absolute w-100 shadow-lg d-none" style="z-index: 1060; max-height: 220px; overflow-y: auto;"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Karigar Mobile *</label>
                            <input type="text" name="karigar_phone" id="djKarigarPhone" class="form-control ju-phone-input" maxlength="10" inputmode="numeric" placeholder="10-digit mobile" required>
                            <div class="invalid-feedback">Enter valid 10-digit mobile starting with 6-9.</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Karigar Balance</label>
                            <div id="djKarigarBalanceBox" class="form-control bg-light text-muted small" style="font-size: 0.78rem;">Select karigar</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Job Remarks / Instructions</label>
                            <textarea name="remarks" id="djRemarks" rows="2" class="form-control" placeholder="General instructions for karigar..."></textarea>
                        </div>
                    </div>

                    {{-- Collapsible Accordions --}}
                    <div class="accordion" id="djAccordion">
                        {{-- Section 1: Jewellery Items & Weight --}}
                        <div class="accordion-item border rounded-3 mb-3 overflow-hidden">
                            <h2 class="accordion-header">
                                <button class="accordion-button fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#djItemsCollapse" style="background: #FFF8F2;">
                                    <i class="bi bi-gem text-warning me-2"></i> Jewellery Items &amp; Weight Details
                                    <span class="badge bg-warning text-dark ms-2" id="djItemsSummaryBadge">1 Item</span>
                                </button>
                            </h2>
                            <div id="djItemsCollapse" class="accordion-collapse collapse show">
                                <div class="accordion-body p-3">
                                    <div id="djItemsContainer"></div>
                                    <button type="button" class="btn btn-sm btn-outline-warning fw-semibold mt-2" id="djAddItemBtn">
                                        <i class="bi bi-plus-circle me-1"></i> Add Another Item
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Section 2: Design Attachments (Images & Voice) --}}
                        <div class="accordion-item border rounded-3 mb-3 overflow-hidden">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#djAttachmentsCollapse" style="background: #FFF8F2;">
                                    <i class="bi bi-paperclip text-warning me-2"></i> Design Attachments (Images &amp; Voice)
                                    <span class="badge bg-light text-dark border ms-2" id="djAttachSummaryBadge">0 files</span>
                                </button>
                            </h2>
                            <div id="djAttachmentsCollapse" class="accordion-collapse collapse">
                                <div class="accordion-body p-3">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Design Images (JPG, PNG, WEBP, max 5MB)</label>
                                            <input type="file" id="djImageInput" name="images[]" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" multiple>
                                            <div id="djImagePreviewList" class="d-flex flex-wrap gap-2 mt-2"></div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold">Voice Instructions (Record or Upload MP3/WAV/M4A/WEBM)</label>
                                            <div class="d-flex flex-wrap gap-2 mb-2">
                                                <button type="button" class="btn btn-sm btn-outline-danger" id="djStartRecordBtn">
                                                    <i class="bi bi-mic-fill me-1"></i> Start Recording
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger d-none" id="djStopRecordBtn">
                                                    <i class="bi bi-stop-circle-fill me-1"></i> Stop (<span id="djRecordTimer">00:00</span>)
                                                </button>
                                                <input type="file" id="djVoiceInput" name="voices[]" class="form-control form-control-sm" accept=".mp3,.wav,.m4a,.webm,.ogg" multiple style="max-width: 220px;">
                                            </div>
                                            <div id="djVoicePreviewList" class="d-flex flex-column gap-2"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Section 3: Payment & Metal Advance --}}
                        <div class="accordion-item border rounded-3 overflow-hidden">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#djPaymentCollapse" style="background: #FFF8F2;">
                                    <i class="bi bi-wallet2 text-warning me-2"></i> Payment &amp; Metal Advance Summary
                                    <span class="badge bg-light text-dark border ms-2" id="djPaySummaryBadge">Total: &#8377;0.00</span>
                                </button>
                            </h2>
                            <div id="djPaymentCollapse" class="accordion-collapse collapse">
                                <div class="accordion-body p-3">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold">Other Charges (&#8377;)</label>
                                            <input type="number" step="0.01" min="0" name="other_charges" id="djOtherCharges" class="form-control form-control-sm dj-recalc" value="0">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold">Cash Advance (&#8377;)</label>
                                            <input type="number" step="0.01" min="0" name="cash_advance" id="djCashAdvance" class="form-control form-control-sm dj-recalc" value="0">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold">Total Estimated (&#8377;)</label>
                                            <input type="text" id="djTotalEstimated" class="form-control form-control-sm fw-bold bg-light" value="0.00" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small fw-semibold">Total Paid / Advance (&#8377;)</label>
                                            <input type="text" id="djTotalPaid" class="form-control form-control-sm fw-bold text-success bg-light" value="0.00" readonly>
                                        </div>
                                    </div>

                                    {{-- Online Advances --}}
                                    <div class="mt-3 pt-3 border-top">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small fw-bold text-dark">Bank / Online Advances</span>
                                            <button type="button" class="btn btn-xs btn-outline-warning" id="djAddOnlineBtn">
                                                <i class="bi bi-plus"></i> Add Online Payment
                                            </button>
                                        </div>
                                        <div id="djOnlineContainer"></div>
                                    </div>

                                    {{-- Metal Advances --}}
                                    <div class="mt-3 pt-3 border-top">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small fw-bold text-dark">Gold / Silver Metal Advance</span>
                                            <button type="button" class="btn btn-xs btn-outline-warning" id="djAddMetalAdvBtn">
                                                <i class="bi bi-plus"></i> Add Metal Advance
                                            </button>
                                        </div>
                                        <div id="djMetalAdvContainer"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Fixed Footer --}}
                <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between" style="background: #fff; border-radius: 0 0 20px 20px;">
                    <button type="button" id="djUrgentToggleBtn" class="btn btn-outline-danger fw-semibold">
                        <i class="bi bi-lightning-fill me-1"></i> URGENT: <span id="djUrgentLabel">OFF</span>
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-erp-primary px-4 fw-semibold" id="djSaveBtn">
                            <i class="bi bi-check-circle me-1"></i> Save Karigar Job
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 3. Receive Work Modal --}}
<div class="modal fade" id="receiveWorkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-box-arrow-in-down text-success me-2"></i>Receive Karigar Work (<span id="rwJobNo"></span>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="receiveWorkForm">
                <input type="hidden" id="rwJobId">
                <div class="modal-body p-4">
                    <div id="rwErrors" class="alert alert-danger d-none small"></div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Select Job Item *</label>
                            <select name="karigar_job_item_id" id="rwItemSelect" class="form-select" required></select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Receive Qty * <span class="text-muted" id="rwMaxQtyHint"></span></label>
                            <input type="number" name="received_qty" id="rwQty" min="1" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Gross Wt (g) *</label>
                            <input type="number" step="0.001" min="0.001" name="gross_wt" id="rwGross" class="form-control rw-calc" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Stone / Less Wt (g)</label>
                            <input type="number" step="0.001" min="0" name="stone_wt" id="rwStone" class="form-control rw-calc" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Net Wt (g)</label>
                            <input type="text" id="rwNet" class="form-control bg-light fw-bold" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Tunch (%) *</label>
                            <input type="number" step="0.01" min="0" max="100" name="tunch" id="rwTunch" class="form-control rw-calc ju-pct-input" value="91.67" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Wastage (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="wastage_pct" id="rwWastage" class="form-control rw-calc ju-pct-input" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Fine Wt (g)</label>
                            <input type="text" id="rwFine" class="form-control bg-light fw-bold text-primary" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Unused Metal (g)</label>
                            <input type="number" step="0.001" min="0" name="unused_metal_wt" id="rwUnused" class="form-control" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Scrap Returned (g)</label>
                            <input type="number" step="0.001" min="0" name="scrap_wt" id="rwScrap" class="form-control" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Labour (&#8377;)</label>
                            <input type="number" step="0.01" min="0" name="labour_amount" id="rwLabour" class="form-control" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Receipt Date *</label>
                            <input type="date" name="receipt_date" id="rwDate" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <input type="text" name="remarks" class="form-control" placeholder="Work quality or receipt remarks">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="bi bi-check2-circle me-1"></i> Save Work Receipt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 4. View Job Details Modal --}}
<div class="modal fade" id="viewJobModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-badge text-warning me-2"></i>Karigar Job Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="viewJobBody">
                <div class="text-center py-4 text-muted">Loading...</div>
            </div>
            <div class="modal-footer border-top">
                <a href="#" target="_blank" id="viewJobPrintBtn" class="btn btn-outline-danger"><i class="bi bi-printer me-1"></i> Print Job Slip</a>
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- 5. Karigar Ledger & Settlement Modal --}}
<div class="modal fade" id="karigarLedgerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-journal-text text-warning me-2"></i>Karigar Ledger &amp; Settlement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Select Karigar</label>
                        <select id="ledgerKarigarSelect" class="form-select form-select-sm">
                            @foreach ($karigars as $k)
                                <option value="{{ $k->id }}">{{ $k->name }} ({{ $k->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <div class="row g-2" id="ledgerSummaryCards"></div>
                    </div>
                </div>

                <form id="ledgerSettleForm" class="row g-2 p-3 rounded-3 border bg-light mb-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Direction</label>
                        <select name="direction" class="form-select form-select-sm">
                            <option value="credit">Return / Credit</option>
                            <option value="debit">Issue / Debit</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Metal</label>
                        <select name="metal" class="form-select form-select-sm">
                            <option value="">Cash Only</option>
                            <option value="Gold">Gold</option>
                            <option value="Silver">Silver</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Fine Wt (g)</label>
                        <input type="number" step="0.001" min="0" name="fine_wt" class="form-control form-control-sm" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Cash (&#8377;)</label>
                        <input type="number" step="0.01" min="0" name="cash_amount" class="form-control form-control-sm" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Date</label>
                        <input type="date" name="entry_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-erp-primary w-100">Record</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Job</th>
                                <th>Metal</th>
                                <th class="text-end">Fine Wt (g)</th>
                                <th class="text-end">Cash (&#8377;)</th>
                                <th>Direction</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody id="ledgerTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 6. Deleted Jobs Modal --}}
<div class="modal fade" id="deletedJobsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-trash text-danger me-2"></i>Deleted Karigar Jobs</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="deletedJobsBody">Loading...</div>
        </div>
    </div>
</div>

{{-- 7. Delete Job Confirmation Modal --}}
<div class="modal fade" id="deleteJobConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h6 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Confirm Delete</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 small">
                Are you sure you want to delete Karigar Job <strong id="delJobNoLabel"></strong>?
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-danger" id="confirmDeleteJobBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

{{-- 8. Gold Settlement Modal --}}
<div class="modal fade" id="goldSettlementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-coin text-warning me-2"></i>Gold Settlement (<span id="gsJobNo"></span>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="goldSettlementForm">
                <input type="hidden" id="gsJobId">
                <div class="modal-body p-4">
                    <div id="gsErrors" class="alert alert-danger d-none small"></div>
                    <div class="row g-2 mb-3" id="gsSummaryGrid"></div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Settlement Date *</label>
                            <input type="date" name="settlement_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">CD Purity *</label>
                            <select name="cd_purity" id="gsCdPurity" class="form-select form-select-sm">
                                <option value="99.50">99.50%</option>
                                <option value="99.90">99.90%</option>
                                <option value="99.99">99.99%</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Agreed Wastage (g)</label>
                            <input type="number" step="0.001" min="0" name="agreed_wastage_wt" id="gsAgreedWastage" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Mode *</label>
                            <select name="settlement_mode" class="form-select form-select-sm">
                                <option value="metal">Metal</option>
                                <option value="cash">Cash</option>
                                <option value="both">Metal + Cash</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Cash Equivalent (&#8377;)</label>
                            <input type="number" step="0.01" min="0" name="cash_equivalent" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Settlement notes">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-erp-primary px-4">Save Gold Settlement</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 9. Labour Settlement Modal --}}
<div class="modal fade" id="labourSettlementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-cash-coin text-success me-2"></i>Labour Settlement (<span id="lsJobNo"></span>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="labourSettlementForm">
                <input type="hidden" id="lsJobId">
                <div class="modal-body p-4">
                    <div id="lsErrors" class="alert alert-danger d-none small"></div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Calc Basis *</label>
                            <select name="calc_basis" class="form-select form-select-sm">
                                <option value="per_gram">Per Gram</option>
                                <option value="per_piece">Per Piece</option>
                                <option value="fixed">Fixed Amount</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Total Labour (&#8377;) *</label>
                            <input type="number" step="0.01" min="0" name="total_labour" id="lsTotalLabour" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Other Charges (&#8377;)</label>
                            <input type="number" step="0.01" min="0" name="other_charges" id="lsOtherCharges" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Previously Paid (&#8377;)</label>
                            <input type="text" id="lsPrevPaid" class="form-control form-control-sm bg-light" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Recover From Voucher</label>
                            <select name="voucher_id" id="lsVoucherSelect" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Advance Recovery (&#8377;)</label>
                            <input type="number" step="0.01" min="0" name="advance_recovery" id="lsAdvRecovery" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Paid Amount (&#8377;) *</label>
                            <input type="number" step="0.01" min="0" name="paid_amount" id="lsPaidAmount" class="form-control form-control-sm" value="0" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Payment Date *</label>
                            <input type="date" name="payment_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Payment Mode *</label>
                            <select name="payment_mode" class="form-select form-select-sm">
                                <option value="Cash">Cash</option>
                                <option value="Bank">Bank</option>
                                <option value="UPI">UPI</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Bank Account</label>
                            <select name="bank_account_id" class="form-select form-select-sm">
                                <option value="">None</option>
                                @foreach ($bankAccounts as $bank)
                                    <option value="{{ $bank->id }}">{{ $bank->bank_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Reference No</label>
                            <input type="text" name="reference_no" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success px-4">Save Labour Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 10. Advance Vouchers & Recovery Modal --}}
<div class="modal fade" id="advanceVouchersModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-cash-stack text-primary me-2"></i>Regular Advance &amp; Emergency Fund Vouchers</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="avErrors" class="alert alert-danger d-none small"></div>
                <form id="advanceVoucherForm" class="row g-2 p-3 rounded-3 border bg-light mb-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Karigar *</label>
                        <select name="karigar_id" id="avKarigarSelect" class="form-select form-select-sm" required>
                            @foreach ($karigars as $k)
                                <option value="{{ $k->id }}">{{ $k->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Voucher Type *</label>
                        <select name="voucher_type" class="form-select form-select-sm">
                            <option value="regular_advance">Regular Advance</option>
                            <option value="emergency_fund">Emergency Fund</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Date *</label>
                        <input type="date" name="voucher_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Amount (&#8377;) *</label>
                        <input type="number" step="0.01" min="1" name="amount" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Mode *</label>
                        <select name="payment_mode" class="form-select form-select-sm">
                            <option value="Cash">Cash</option>
                            <option value="Bank">Bank</option>
                            <option value="UPI">UPI</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Bank</label>
                        <select name="bank_account_id" class="form-select form-select-sm">
                            <option value="">None</option>
                            @foreach ($bankAccounts as $bank)
                                <option value="{{ $bank->id }}">{{ $bank->bank_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-10">
                        <label class="form-label small fw-semibold">Mandatory Narration *</label>
                        <input type="text" name="narration" class="form-control form-control-sm" required placeholder="Reason for advance / emergency fund">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-erp-primary w-100">Issue Voucher</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Voucher No</th>
                                <th>Date</th>
                                <th>Karigar</th>
                                <th>Type</th>
                                <th class="text-end">Issued</th>
                                <th class="text-end">Recovered</th>
                                <th class="text-end">Outstanding</th>
                                <th>Status</th>
                                <th class="text-end">Recover</th>
                            </tr>
                        </thead>
                        <tbody id="avTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 11. Karigar Account (3 Tabs) Modal --}}
<div class="modal fade" id="karigarAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-person-lines-fill text-info me-2"></i>Karigar Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Karigar</label>
                        <select id="kaKarigarSelect" class="form-select form-select-sm">
                            @foreach ($karigars as $k)
                                <option value="{{ $k->id }}">{{ $k->name }} ({{ $k->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">From Date</label>
                        <input type="date" id="kaFromDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Till Date</label>
                        <input type="date" id="kaTillDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <button type="button" id="kaLoadBtn" class="btn btn-sm btn-erp-primary w-100">Apply</button>
                    </div>
                </div>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#kaTabJobs" type="button">Job History</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#kaTabGold" type="button">Gold Settlement</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#kaTabAdv" type="button">Advance Ledger</button></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="kaTabJobs"></div>
                    <div class="tab-pane fade" id="kaTabGold"></div>
                    <div class="tab-pane fade" id="kaTabAdv"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 12. Karigar Reports Modal --}}
<div class="modal fade" id="karigarReportsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom" style="background: #FFF8F2;">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-bar-chart-line text-danger me-2"></i>Karigar Reports</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Report Type</label>
                        <select id="krTypeSelect" class="form-select form-select-sm">
                            <option value="job_summary">Karigar-wise Job Summary</option>
                            <option value="issued_material">Issued Material Report</option>
                            <option value="received_material">Received Material Report</option>
                            <option value="pending_work">Pending Work Report</option>
                            <option value="gold_settlement">Gold Settlement Report</option>
                            <option value="loss_wastage">Actual Loss &amp; Wastage Report</option>
                            <option value="advance_vouchers">Advance Voucher Report</option>
                            <option value="emergency_fund">Emergency Fund Report</option>
                            <option value="outstanding_advance">Outstanding Advance Report</option>
                            <option value="labour_payments">Labour Payment Report</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Karigar</label>
                        <select id="krKarigarSelect" class="form-select form-select-sm">
                            <option value="">All</option>
                            @foreach ($karigars as $k)
                                <option value="{{ $k->id }}">{{ $k->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">From Date</label>
                        <input type="date" id="krFromDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Till Date</label>
                        <input type="date" id="krTillDate" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <button type="button" id="krLoadBtn" class="btn btn-sm btn-erp-primary w-100">Generate</button>
                    </div>
                </div>
                <div id="krReportBody" class="small text-muted">Select a report and click Generate.</div>
            </div>
        </div>
    </div>
</div>
