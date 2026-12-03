{{-- Category-Specific Attributes (dynamically loaded when Category or Sale Type changes) --}}
<div class="card card-round mb-3" id="categoryAttributesCard" {{ empty($initialCategoryAttributes['details']) ? 'hidden' : '' }}>
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="card-title mb-0"><i class="fas fa-sliders-h text-primary me-2"></i>Category-Specific Attributes</h5>
            <small class="text-muted">Fields tailored to the selected category (specifications, weight, material, warranty, etc.).</small>
        </div>
        <span class="badge bg-light text-dark border" id="catAttrCountBadge">{{ count($initialCategoryAttributes['details'] ?? []) }} attribute(s)</span>
    </div>
    <div class="card-body">
        <div class="row g-3" id="categoryAttributesBody">
            @foreach(($initialCategoryAttributes['details'] ?? []) as $attr)
                @php
                    $aId = $attr['id'];
                    $oldVal = old("product_details.{$aId}", $attr['value'] ?? '');
                @endphp
                <div class="col-md-6">
                    <label class="form-label fw-semibold">
                        {{ $attr['name'] }}
                        @if(!empty($attr['unit'])) <small class="text-muted">({{ $attr['unit'] }})</small> @endif
                        @if(!empty($attr['is_required'])) <span class="text-danger">*</span> @endif
                    </label>
                    @if($attr['input_type'] === 'textarea')
                        <textarea name="product_details[{{ $aId }}]" rows="2" class="form-control">{{ is_scalar($oldVal) ? $oldVal : '' }}</textarea>
                    @elseif($attr['input_type'] === 'number')
                        <input type="number" step="any" name="product_details[{{ $aId }}]" class="form-control" value="{{ is_scalar($oldVal) ? $oldVal : '' }}">
                    @elseif($attr['input_type'] === 'date')
                        <input type="date" name="product_details[{{ $aId }}]" class="form-control" value="{{ is_scalar($oldVal) ? $oldVal : '' }}">
                    @elseif($attr['input_type'] === 'boolean')
                        <select name="product_details[{{ $aId }}]" class="form-select">
                            <option value="">— Select —</option>
                            <option value="1" @selected((string)$oldVal === '1')>Yes</option>
                            <option value="0" @selected((string)$oldVal === '0')>No</option>
                        </select>
                    @elseif(in_array($attr['input_type'], ['select', 'color']))
                        <select name="product_details[{{ $aId }}]" class="form-select js-searchable-select" data-placeholder="Select {{ $attr['name'] }}...">
                            <option value="">— Select —</option>
                            @foreach($attr['options'] as $opt)
                                <option value="{{ $opt['id'] }}" @selected((string)$oldVal === (string)$opt['id'])>{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                    @elseif($attr['input_type'] === 'multiselect')
                        @php $selArr = is_array($oldVal) ? array_map('intval', $oldVal) : []; @endphp
                        <select name="product_details[{{ $aId }}][]" class="form-select" multiple>
                            @foreach($attr['options'] as $opt)
                                <option value="{{ $opt['id'] }}" @selected(in_array((int)$opt['id'], $selArr, true))>{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" name="product_details[{{ $aId }}]" class="form-control" value="{{ is_scalar($oldVal) ? $oldVal : '' }}">
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
