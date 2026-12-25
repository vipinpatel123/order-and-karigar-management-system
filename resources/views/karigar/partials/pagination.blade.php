<div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
    <div class="text-muted small">
        Showing {{ $jobs->firstItem() ?? 0 }} to {{ $jobs->lastItem() ?? 0 }} of {{ $jobs->total() }} jobs
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="d-flex align-items-center gap-2 small text-muted">
            <span class="text-nowrap">Rows per page:</span>
            <select id="kjPerPageSelect" class="form-select form-select-sm rounded-3" style="width: 72px;">
                @foreach ([10, 25, 50, 100] as $sz)
                    <option value="{{ $sz }}" {{ (int) $jobs->perPage() === $sz ? 'selected' : '' }}>{{ $sz }}</option>
                @endforeach
            </select>
        </div>
        <div>
            {{ $jobs->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
