<style>
.adm-dropzone {
    border: 2px dashed #cbd5e1;
    border-radius: 10px;
    padding: 18px 14px;
    text-align: center;
    background: #f8fafc;
    cursor: pointer;
    transition: border-color .15s ease, background-color .15s ease;
}
.adm-dropzone:hover,
.adm-dropzone.is-dragover {
    border-color: #1572e8;
    background: #eff6ff;
}
.adm-img-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(112px, 1fr));
    gap: 10px;
    margin-top: 12px;
}
.adm-img-card {
    position: relative;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 6px;
    background: #fff;
    text-align: center;
    transition: border-color .15s ease, opacity .15s ease;
}
.adm-img-card.is-primary {
    border-color: #1572e8;
    box-shadow: 0 0 0 2px rgba(21, 114, 232, 0.15);
}
.adm-img-card.is-removed {
    opacity: 0.42;
    border-color: #dc3545;
}
.adm-img-card img {
    width: 100%;
    height: 86px;
    object-fit: contain;
    border-radius: 6px;
    background: #f8fafc;
}
.adm-img-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 4px;
    margin-top: 6px;
    font-size: 11px;
}
.adm-img-badge {
    position: absolute;
    top: 8px;
    left: 8px;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 4px;
    background: #1572e8;
    color: #fff;
    font-weight: 600;
}
.adm-color-swatch {
    display: inline-block;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 1px solid rgba(0, 0, 0, 0.2);
    vertical-align: middle;
}
</style>

<script>
(function () {
    /**
     * Reusable multi-file uploader with drag-and-drop, incremental batching,
     * live previews, individual removal, and primary-image radio selection.
     */
    window.initAdminMultiUploader = function (container) {
        if (!container || container.dataset.uploaderReady) return;
        container.dataset.uploaderReady = '1';

        const input = container.querySelector('.adm-file-input');
        const dropzone = container.querySelector('.adm-dropzone');
        const previewGrid = container.querySelector('.adm-new-preview-grid');
        const primaryNewInput = container.querySelector('.adm-primary-new-index');
        const radioName = container.dataset.primaryRadio || 'primary_choice';
        const existingGrid = container.querySelector('.adm-existing-grid');

        if (!input || !dropzone || !previewGrid) return;

        let dt = new DataTransfer();

        function syncInputFiles() {
            try {
                input.files = dt.files;
            } catch (e) {
                // Fallback for older browsers
            }
        }

        function renderPreviews() {
            previewGrid.innerHTML = '';
            const files = Array.from(dt.files);
            const hasExistingUnremoved = existingGrid
                ? Array.from(existingGrid.querySelectorAll('.adm-img-card:not(.is-removed)')).length > 0
                : false;

            if (primaryNewInput && primaryNewInput.value === '' && !hasExistingUnremoved && files.length > 0) {
                primaryNewInput.value = '0';
            }

            files.forEach((file, idx) => {
                const card = document.createElement('div');
                const isPrim = primaryNewInput && String(primaryNewInput.value) === String(idx);
                card.className = 'adm-img-card' + (isPrim ? ' is-primary' : '');

                const reader = new FileReader();
                reader.onload = function (ev) {
                    const imgEl = card.querySelector('img');
                    if (imgEl) imgEl.src = ev.target.result;
                };
                reader.readAsDataURL(file);

                card.innerHTML = `
                    ${isPrim ? '<span class="adm-img-badge">Primary</span>' : ''}
                    <img src="" alt="Preview">
                    <div class="adm-img-actions">
                        <label class="mb-0 d-flex align-items-center gap-1" style="cursor:pointer;">
                            <input type="radio" name="${radioName}" class="adm-new-primary-radio" value="${idx}" ${isPrim ? 'checked' : ''}>
                            <span>Main</span>
                        </label>
                        <button type="button" class="btn btn-xs btn-outline-danger py-0 px-1 adm-remove-new" data-idx="${idx}" title="Remove">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                `;
                previewGrid.appendChild(card);
            });
        }

        function appendFiles(fileList) {
            const incoming = Array.from(fileList || []);
            incoming.forEach(file => {
                if (!file.type || !file.type.startsWith('image/')) return;
                const duplicate = Array.from(dt.files).some(f => f.name === file.name && f.size === file.size);
                if (!duplicate) {
                    dt.items.add(file);
                }
            });
            syncInputFiles();
            renderPreviews();
        }

        dropzone.addEventListener('click', () => input.click());
        input.addEventListener('change', () => appendFiles(input.files));

        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('is-dragover');
        });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
            if (e.dataTransfer && e.dataTransfer.files) {
                appendFiles(e.dataTransfer.files);
            }
        });

        previewGrid.addEventListener('click', (e) => {
            const remBtn = e.target.closest('.adm-remove-new');
            if (remBtn) {
                const idxToRemove = Number(remBtn.dataset.idx);
                const nextDt = new DataTransfer();
                Array.from(dt.files).forEach((f, i) => {
                    if (i !== idxToRemove) nextDt.items.add(f);
                });
                dt = nextDt;
                if (primaryNewInput && primaryNewInput.value !== '') {
                    const curPrim = Number(primaryNewInput.value);
                    if (curPrim === idxToRemove) {
                        primaryNewInput.value = dt.files.length > 0 ? '0' : '';
                    } else if (curPrim > idxToRemove) {
                        primaryNewInput.value = String(curPrim - 1);
                    }
                }
                syncInputFiles();
                renderPreviews();
                return;
            }
        });

        previewGrid.addEventListener('change', (e) => {
            if (e.target.classList.contains('adm-new-primary-radio')) {
                if (primaryNewInput) primaryNewInput.value = e.target.value;
                if (existingGrid) {
                    existingGrid.querySelectorAll('.adm-img-card').forEach(c => {
                        c.classList.remove('is-primary');
                        const b = c.querySelector('.adm-img-badge');
                        if (b) b.remove();
                    });
                }
                renderPreviews();
            }
        });

        if (existingGrid) {
            existingGrid.addEventListener('change', (e) => {
                if (e.target.classList.contains('adm-existing-primary-radio')) {
                    if (primaryNewInput) primaryNewInput.value = '';
                    existingGrid.querySelectorAll('.adm-img-card').forEach(c => {
                        c.classList.remove('is-primary');
                        const b = c.querySelector('.adm-img-badge');
                        if (b) b.remove();
                    });
                    const card = e.target.closest('.adm-img-card');
                    if (card) {
                        card.classList.add('is-primary');
                        card.insertAdjacentHTML('afterbegin', '<span class="adm-img-badge">Primary</span>');
                    }
                    renderPreviews();
                }

                if (e.target.classList.contains('adm-remove-existing-chk')) {
                    const card = e.target.closest('.adm-img-card');
                    if (card) {
                        card.classList.toggle('is-removed', e.target.checked);
                    }
                }
            });
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.adm-uploader-box').forEach(window.initAdminMultiUploader);
    });
})();
</script>
