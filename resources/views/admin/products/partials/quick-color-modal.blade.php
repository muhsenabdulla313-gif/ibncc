{{-- Quick Add New Colour Modal (triggered beside Colour dropdown in Variants) --}}
<div class="modal fade" id="quickColorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold mb-0"><i class="fa fa-palette text-primary me-1"></i> Add New Colour</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="quickColorErrors"></div>
                <div class="mb-3">
                    <label class="form-label small fw-bold" for="qc_label">Colour Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="qc_label" placeholder="e.g. Emerald Green">
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-bold" for="qc_hex">Colour Code (HEX)</label>
                    <div class="input-group input-group-sm">
                        <input type="color" class="form-control form-control-color" id="qc_picker" value="#1572e8" title="Pick colour">
                        <input type="text" class="form-control" id="qc_hex" value="#1572e8" placeholder="#1572e8" maxlength="20">
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary" id="btnSaveQuickColor">Save Colour</button>
            </div>
        </div>
    </div>
</div>
