/**
 * IBNCC Centralized Notification & Alert System (SweetAlert2)
 * Reusable across Public, Networking, Trading, Admin, Seller, and Approval Staff modules.
 */
(function (window, document) {
    'use strict';

    if (window.IBNCCNotify) {
        return;
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function hasSwal() {
        return typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function';
    }

    const THEME = {
        primary: '#1572e8',
        navy: '#0b2a4a',
        success: '#059669',
        warning: '#d97706',
        danger: '#dc2626',
        cancel: '#64748b',
    };

    const IBNCCNotify = {
        /**
         * Small, non-blocking top-right toast for routine actions
         * (cart updated, wishlist toggled, profile saved, data saved, etc.).
         */
        toast(type, message, title) {
            const icon = ['success', 'error', 'warning', 'info', 'question'].includes(type) ? type : 'info';
            const text = String(message ?? '').trim();
            if (!text && !title) return Promise.resolve();

            if (!hasSwal()) {
                return Promise.resolve();
            }

            const Toast = window.Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                showCloseButton: true,
                timer: icon === 'error' ? 4800 : 3500,
                timerProgressBar: true,
                customClass: {
                    popup: 'ibncc-swal-toast',
                },
                didOpen: function (el) {
                    el.addEventListener('mouseenter', window.Swal.stopTimer);
                    el.addEventListener('mouseleave', window.Swal.resumeTimer);
                },
            });

            return Toast.fire({
                icon: icon,
                title: title ? String(title) : text,
                text: title ? text : undefined,
            });
        },

        /**
         * Centered animated popup for important outcomes (success, error, warning, info).
         */
        popup(type, title, message, options) {
            const icon = ['success', 'error', 'warning', 'info', 'question'].includes(type) ? type : 'info';
            const opts = options || {};

            if (!hasSwal()) {
                window.alert((title ? title + '\n' : '') + (message || ''));
                return Promise.resolve({ isConfirmed: true });
            }

            return window.Swal.fire(Object.assign({
                icon: icon,
                title: String(title || ''),
                text: message ? String(message) : undefined,
                confirmButtonText: opts.confirmText || 'Okay',
                confirmButtonColor: opts.confirmColor || (icon === 'error' ? THEME.danger : (icon === 'warning' ? THEME.warning : THEME.primary)),
                customClass: {
                    popup: 'ibncc-swal-popup',
                    confirmButton: 'ibncc-swal-btn-confirm',
                },
            }, opts));
        },

        /**
         * Animated Registration Success popup with highlighted "Awaiting Parish Approval" status.
         * Never auto-dismisses; waits for user to click "Okay".
         */
        registrationSuccess(options) {
            const opts = options || {};
            if (!hasSwal()) {
                window.alert('Registration Successful!\nThank you for registering with IBNCC. Your application has been submitted successfully.\nStatus: Awaiting Parish Approval.');
                return Promise.resolve({ isConfirmed: true });
            }

            const html = `
                <div class="ibncc-reg-popup-body">
                    <p class="ibncc-reg-msg">Thank you for registering with IBNCC. Your application has been submitted successfully.</p>
                    <div class="ibncc-reg-status-wrap">
                        <span class="ibncc-reg-status-badge">
                            <span class="ibncc-reg-status-dot"></span>
                            Awaiting Parish Approval
                        </span>
                    </div>
                    <p class="ibncc-reg-desc">Your account will be activated once your parish approval team verifies your application.</p>
                </div>
            `;

            return window.Swal.fire({
                icon: 'success',
                title: 'Registration Successful!',
                html: html,
                confirmButtonText: 'Okay',
                confirmButtonColor: THEME.navy,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showCloseButton: false,
                focusConfirm: true,
                customClass: {
                    popup: 'ibncc-swal-popup ibncc-swal-reg-popup',
                    title: 'ibncc-swal-reg-title',
                    confirmButton: 'ibncc-swal-btn-confirm',
                },
            }).then(function (result) {
                if (typeof opts.onConfirm === 'function') {
                    opts.onConfirm(result);
                }
                return result;
            });
        },

        /**
         * Professional confirmation dialog for destructive or critical actions
         * (delete, remove, approve, reject, block, etc.). Returns Promise<boolean>.
         */
        confirm(options) {
            const opts = typeof options === 'string' ? { text: options } : (options || {});
            const title = opts.title || 'Are you sure?';
            const text = opts.text || '';
            const icon = opts.icon || 'warning';
            const confirmText = opts.confirmText || 'Yes, continue';
            const cancelText = opts.cancelText || 'Cancel';
            const confirmColor = opts.confirmColor || (opts.danger ? THEME.danger : THEME.primary);

            if (!hasSwal()) {
                return Promise.resolve(window.confirm(text || title));
            }

            return window.Swal.fire({
                icon: icon,
                title: String(title),
                text: text ? String(text) : undefined,
                showCancelButton: true,
                confirmButtonText: String(confirmText),
                cancelButtonText: String(cancelText),
                confirmButtonColor: confirmColor,
                cancelButtonColor: THEME.cancel,
                reverseButtons: true,
                focusCancel: !!opts.danger,
                customClass: {
                    popup: 'ibncc-swal-popup',
                    confirmButton: 'ibncc-swal-btn-confirm',
                    cancelButton: 'ibncc-swal-btn-cancel',
                },
            }).then(function (res) {
                return !!res.isConfirmed;
            });
        },

        success(message, title) { return this.toast('success', message, title); },
        error(message, title)   { return this.toast('error', message, title); },
        warning(message, title) { return this.toast('warning', message, title); },
        info(message, title)    { return this.toast('info', message, title); },
        escapeHtml: escapeHtml,
    };

    window.IBNCCNotify = IBNCCNotify;

    /**
     * Global declarative confirmation handler for <form data-confirm="...">.
     */
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        const msg = form.getAttribute('data-confirm');
        if (!msg || form.dataset.confirmBypass === '1') return;

        e.preventDefault();
        e.stopImmediatePropagation();

        const isDanger = form.getAttribute('data-confirm-danger') !== 'false' &&
            (form.getAttribute('data-confirm-danger') === 'true' ||
             /delete|remove|reject|cancel|clear/i.test(msg));

        IBNCCNotify.confirm({
            title: form.getAttribute('data-confirm-title') || (isDanger ? 'Confirm Action' : 'Please Confirm'),
            text: msg,
            icon: form.getAttribute('data-confirm-icon') || (isDanger ? 'warning' : 'question'),
            confirmText: form.getAttribute('data-confirm-btn') || (isDanger ? 'Yes, delete' : 'Yes, confirm'),
            confirmColor: form.getAttribute('data-confirm-color') || (isDanger ? THEME.danger : THEME.success),
            danger: isDanger,
        }).then(function (ok) {
            if (ok) {
                form.dataset.confirmBypass = '1';
                form.submit();
            }
        });
    }, true);
})(window, document);
