@extends('layouts.admin')

@section('body')
<div class="page-inner">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-1">{{ $staff ? 'Edit Approval Staff — ' . $staff->name : 'Create Approval Staff' }}</h3>
            <p class="text-muted mb-0">Configure staff credentials and assign the parishes this staff member is responsible for verifying.</p>
        </div>
        <a href="{{ route('admin.verification.staff.index') }}" class="btn btn-light btn-round">
            <i class="fa fa-arrow-left me-1"></i> Back to Staff List
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ $staff ? route('admin.verification.staff.update', $staff) : route('admin.verification.staff.store') }}">
        @csrf
        @if($staff) @method('PUT') @endif

        <div class="row">
            {{-- Left Column: Staff Account Info --}}
            <div class="col-md-5">
                <div class="card card-round mb-3">
                    <div class="card-header"><h5 class="card-title mb-0">Staff Account Details</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $staff?->name) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $staff?->email) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $staff?->phone) }}" placeholder="10-digit mobile number" required>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-bold mb-0">
                                    {{ $staff ? 'Reset Password (leave blank to keep current)' : 'Password *' }}
                                </label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btnGenPass">
                                    <i class="fa fa-key me-1"></i>Generate Secure Password
                                </button>
                            </div>
                            <input type="text" name="password" id="staffPassword" class="form-control" {{ $staff ? '' : 'required' }} minlength="8" placeholder="Minimum 8 characters">
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="staffActive" {{ old('is_active', $staff ? $staff->is_active : true) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="staffActive">Active Account (can log in and review applications)</label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Dependent Church Hierarchy Parish Selector --}}
            <div class="col-md-7">
                <div class="card card-round mb-3">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-church text-primary me-1"></i> Parish Assignment Selector</h5>
                        <small class="text-muted">Select Rite &rarr; Diocese &rarr; Forane &rarr; Parishes, then click "Add Selected Parishes". Staff will only see applications from their assigned parishes.</small>
                    </div>
                    <div class="card-body">
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">1. Rite</label>
                                <select id="selRite" class="form-select form-select-sm">
                                    <option value="">Select Rite...</option>
                                    @foreach($rites as $r)
                                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">2. Diocese</label>
                                <select id="selDiocese" class="form-select form-select-sm" disabled>
                                    <option value="">Select Diocese...</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">3. Forane</label>
                                <select id="selForane" class="form-select form-select-sm" disabled>
                                    <option value="">Select Forane...</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold mb-0">4. Select Parishes (hold Ctrl/Cmd for multiple)</label>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="btnSelectAllParishes" disabled>Select All in Forane</button>
                            </div>
                            <select id="selParishes" class="form-select form-select-sm" multiple size="6" disabled></select>
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddParishes" disabled>
                                    <i class="fa fa-plus me-1"></i> Add Selected Parish(es)
                                </button>
                                <span id="parishLoadStatus" class="small text-muted ms-2"></span>
                            </div>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold mb-0">Assigned Parishes (<span id="assignedCount">{{ $assignedParishes->count() }}</span>)</h6>
                            <button type="button" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" id="btnClearParishes">Clear All</button>
                        </div>
                        <div id="assignedParishList" class="d-flex flex-wrap gap-2"></div>
                        <div id="assignedParishEmpty" class="text-muted small py-2" {{ $assignedParishes->isNotEmpty() ? 'hidden' : '' }}>
                            No parishes assigned yet. Use the hierarchy selector above to assign parishes.
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('admin.verification.staff.index') }}" class="btn btn-light">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save me-1"></i> {{ $staff ? 'Update Staff & Assignments' : 'Create Approval Staff' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
   @php
    $initialAssigned = $assignedParishes->map(function ($p) {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'chain' => collect([
                $p->forane?->name,
                $p->forane?->diocese?->name,
            ])->filter()->implode(' › '),
        ];
    })->values();
@endphp
const initialAssigned = {{ Illuminate\Support\Js::from($initialAssigned) }};
    const assignedMap = new Map();
    initialAssigned.forEach(p => assignedMap.set(Number(p.id), p));

    const listEl = document.getElementById('assignedParishList');
    const emptyEl = document.getElementById('assignedParishEmpty');
    const countEl = document.getElementById('assignedCount');
    const riteEl = document.getElementById('selRite');
    const dioceseEl = document.getElementById('selDiocese');
    const foraneEl = document.getElementById('selForane');
    const parishesEl = document.getElementById('selParishes');
    const btnAdd = document.getElementById('btnAddParishes');
    const btnSelAll = document.getElementById('btnSelectAllParishes');
    const statusEl = document.getElementById('parishLoadStatus');

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function renderAssigned() {
        listEl.innerHTML = '';
        assignedMap.forEach((p, id) => {
            const chip = document.createElement('div');
            chip.className = 'badge bg-light text-dark border d-inline-flex align-items-center gap-2 py-2 px-3';
            chip.innerHTML = `
                <input type="hidden" name="parish_ids[]" value="${id}">
                <span><strong>${esc(p.name)}</strong>${p.chain ? ` <small class="text-muted">(${esc(p.chain)})</small>` : ''}</span>
                <button type="button" class="btn-close btn-close-sm" style="font-size:0.65rem;" data-remove-parish="${id}" aria-label="Remove"></button>
            `;
            listEl.appendChild(chip);
        });
        countEl.textContent = String(assignedMap.size);
        emptyEl.hidden = assignedMap.size > 0;
    }

    listEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-remove-parish]');
        if (!btn) return;
        assignedMap.delete(Number(btn.dataset.removeParish));
        renderAssigned();
    });

    document.getElementById('btnClearParishes')?.addEventListener('click', () => {
        assignedMap.clear();
        renderAssigned();
    });

    document.getElementById('btnGenPass')?.addEventListener('click', () => {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
        let out = '';
        for (let i = 0; i < 12; i++) out += chars[Math.floor(Math.random() * chars.length)];
        document.getElementById('staffPassword').value = out;
    });

    async function loadOptions(url, target, placeholder) {
        statusEl.textContent = 'Loading...';
        target.disabled = true;
        target.innerHTML = `<option value="">Loading...</option>`;
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            target.innerHTML = placeholder ? `<option value="">${placeholder}</option>` : '';
            data.forEach(item => target.appendChild(new Option(item.name, String(item.id))));
            target.disabled = false;
            statusEl.textContent = '';
            return data;
        } catch (err) {
            target.innerHTML = placeholder ? `<option value="">${placeholder}</option>` : '';
            statusEl.textContent = 'Failed to load list.';
            return [];
        }
    }

    riteEl.addEventListener('change', async () => {
        dioceseEl.innerHTML = '<option value="">Select Diocese...</option>';
        dioceseEl.disabled = true;
        foraneEl.innerHTML = '<option value="">Select Forane...</option>';
        foraneEl.disabled = true;
        parishesEl.innerHTML = '';
        parishesEl.disabled = true;
        btnAdd.disabled = true;
        btnSelAll.disabled = true;
        if (riteEl.value) {
            await loadOptions(`/lookups/dioceses/${riteEl.value}`, dioceseEl, 'Select Diocese...');
        }
    });

    dioceseEl.addEventListener('change', async () => {
        foraneEl.innerHTML = '<option value="">Select Forane...</option>';
        foraneEl.disabled = true;
        parishesEl.innerHTML = '';
        parishesEl.disabled = true;
        btnAdd.disabled = true;
        btnSelAll.disabled = true;
        if (dioceseEl.value) {
            await loadOptions(`/lookups/foranes/${dioceseEl.value}`, foraneEl, 'Select Forane...');
        }
    });

    foraneEl.addEventListener('change', async () => {
        parishesEl.innerHTML = '';
        parishesEl.disabled = true;
        btnAdd.disabled = true;
        btnSelAll.disabled = true;
        if (foraneEl.value) {
            const list = await loadOptions(`/lookups/parishes/${foraneEl.value}`, parishesEl, null);
            btnAdd.disabled = list.length === 0;
            btnSelAll.disabled = list.length === 0;
        }
    });

    btnSelAll.addEventListener('click', () => {
        Array.from(parishesEl.options).forEach(o => o.selected = true);
    });

    btnAdd.addEventListener('click', () => {
        const dioceseName = dioceseEl.selectedOptions[0]?.textContent || '';
        const foraneName = foraneEl.selectedOptions[0]?.textContent || '';
        const chain = [foraneName, dioceseName].filter(Boolean).join(' › ');
        Array.from(parishesEl.selectedOptions).forEach(opt => {
            const id = Number(opt.value);
            if (id > 0 && !assignedMap.has(id)) {
                assignedMap.set(id, { id, name: opt.textContent, chain });
            }
        });
        renderAssigned();
    });

    renderAssigned();
});
</script>
@endpush
