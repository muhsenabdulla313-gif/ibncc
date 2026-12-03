{{-- Centralized SweetAlert2 Notification & Flash Bridge (loaded once per layout) --}}
@once
<style>
    .ibncc-swal-popup {
        border-radius: 16px !important;
        padding: 1.75rem 1.5rem !important;
        font-family: inherit !important;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.16) !important;
    }
    .ibncc-swal-toast {
        border-radius: 12px !important;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14) !important;
        font-family: inherit !important;
    }
    .ibncc-swal-btn-confirm,
    .ibncc-swal-btn-cancel {
        border-radius: 10px !important;
        font-weight: 600 !important;
        padding: 0.625rem 1.5rem !important;
        font-size: 0.92rem !important;
    }
    .ibncc-swal-reg-popup {
        max-width: 460px !important;
    }
    .ibncc-swal-reg-title {
        color: #0b2a4a !important;
        font-weight: 700 !important;
        font-size: 1.45rem !important;
    }
    .ibncc-reg-popup-body {
        text-align: center;
        margin-top: 0.25rem;
    }
    .ibncc-reg-msg {
        color: #334155;
        font-size: 0.96rem;
        line-height: 1.55;
        margin: 0 0 1rem;
    }
    .ibncc-reg-status-wrap {
        margin: 0.85rem 0 1rem;
    }
    .ibncc-reg-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #fffbeb;
        color: #92400e;
        border: 1px solid #fcd34d;
        font-weight: 700;
        font-size: 0.88rem;
        padding: 0.45rem 1rem;
        border-radius: 999px;
        letter-spacing: 0.01em;
    }
    .ibncc-reg-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #d97706;
        display: inline-block;
    }
    .ibncc-reg-desc {
        color: #64748b;
        font-size: 0.88rem;
        line-height: 1.55;
        margin: 0;
    }
    .swal2-container {
        z-index: 99999 !important;
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/ibncc-notify.js') }}"></script>
@php
    $__flashPayload = [
        'success' => session('success'),
        'error'   => session('error'),
        'warning' => session('warning'),
        'info'    => session('info'),
        'status'  => session('status'),
        'popup'   => session('swal_popup'),
    ];
@endphp
@if(collect($__flashPayload)->filter()->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.IBNCCNotify) return;
    const flash = @json($__flashPayload);

    if (flash.popup && typeof flash.popup === 'object') {
        window.IBNCCNotify.popup(
            flash.popup.type || 'success',
            flash.popup.title || 'Done',
            flash.popup.message || ''
        );
        return;
    }

    if (flash.success) {
        window.IBNCCNotify.toast('success', flash.success);
    } else if (flash.error) {
        window.IBNCCNotify.toast('error', flash.error);
    } else if (flash.warning) {
        window.IBNCCNotify.toast('warning', flash.warning);
    } else if (flash.info) {
        window.IBNCCNotify.toast('info', flash.info);
    } else if (flash.status) {
        window.IBNCCNotify.toast('info', flash.status);
    }
});
</script>
@endif
@endonce
