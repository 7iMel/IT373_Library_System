:root {
    --btn-login: #0B2A5B;
    --btn-login-hover: #081E42;
    --btn-danger: #D62828;
    --btn-danger-hover: #B01E1E;
    --btn-primary: #111111;
    --btn-primary-hover: #2B2B2B;
    --btn-success: #1E8449;
    --btn-success-hover: #16693A;
    --btn-warning: #F4B400;
    --btn-warning-hover: #D99E00;
    --btn-neutral: #6B7280;
    --btn-neutral-text: #374151;
    --btn-neutral-bg: #F3F4F6;
    --btn-neutral-hover: #E5E7EB;
    --btn-disabled-bg: #D1D5DB;
    --btn-disabled-text: #4B5563;
}

.btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .35rem;
    min-height: 44px;
    padding: .5rem 1.1rem;
    border: 1px solid transparent;
    border-radius: .5rem;
    font-weight: 600;
    line-height: 1.2;
    text-decoration: none;
    transition: background-color .15s ease, border-color .15s ease, color .15s ease, transform .15s ease;
}

.btn-sm:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]) {
    min-height: 44px;
    padding: .5rem .85rem;
}

.btn-login,
.btn-logout {
    border-radius: 999px;
    padding: .5rem 1.4rem;
    color: #fff;
}

.btn-login,
.btn-login:hover,
.btn-login:active,
.btn-login:visited {
    background: var(--btn-login);
    border-color: var(--btn-login);
    color: #fff;
}

.btn-login:hover,
.btn-login:active { background: var(--btn-login-hover); border-color: var(--btn-login-hover); }

.btn-logout,
.btn-danger {
    background: var(--btn-danger);
    border-color: var(--btn-danger);
    color: #fff;
}

.btn-logout:hover,
.btn-danger:hover,
.btn-logout:active,
.btn-danger:active,
.btn-danger.active { background: var(--btn-danger-hover); border-color: var(--btn-danger-hover); color: #fff; }

.btn-primary-action,
.btn-primary {
    background: var(--btn-primary);
    border-color: var(--btn-primary);
    color: #fff;
}

.btn-primary-action:hover,
.btn-primary:hover,
.btn-primary-action:active,
.btn-primary:active,
.btn-primary.active { background: var(--btn-primary-hover); border-color: var(--btn-primary-hover); color: #fff; }

.btn-positive,
.btn-success {
    background: var(--btn-success);
    border-color: var(--btn-success);
    color: #fff;
}

.btn-positive:hover,
.btn-success:hover,
.btn-positive:active,
.btn-success:active,
.btn-success.active { background: var(--btn-success-hover); border-color: var(--btn-success-hover); color: #fff; }

.btn-wait,
.btn-warning {
    background: var(--btn-warning);
    border-color: var(--btn-warning);
    color: #111;
}

.btn-wait:hover,
.btn-warning:hover,
.btn-wait:active,
.btn-warning:active,
.btn-warning.active { background: var(--btn-warning-hover); border-color: var(--btn-warning-hover); color: #111; }

.btn-safe,
.btn-outline-dark,
.btn-outline-secondary,
.btn-outline-danger,
.btn-outline-success,
.btn-secondary {
    background: var(--btn-neutral-bg);
    border-color: var(--btn-neutral);
    color: var(--btn-neutral-text);
}

.btn-safe:hover,
.btn-outline-dark:hover,
.btn-outline-secondary:hover,
.btn-outline-danger:hover,
.btn-outline-success:hover,
.btn-secondary:hover {
    background: var(--btn-neutral-hover);
    border-color: var(--btn-neutral);
    color: var(--btn-neutral-text);
}

.btn-safe:active,
.btn-outline-dark:active,
.btn-outline-secondary:active,
.btn-outline-danger:active,
.btn-outline-success:active,
.btn-secondary:active {
    background: var(--btn-neutral-hover);
    border-color: var(--btn-neutral);
    color: var(--btn-neutral-text);
}

.btn-safe.active {
    background: var(--btn-primary);
    border-color: var(--btn-primary);
    color: #fff;
}

.btn-safe.active:hover {
    background: var(--btn-primary-hover);
    border-color: var(--btn-primary-hover);
    color: #fff;
}

.btn-dropdown,
.btn-light,
.btn-outline-light {
    background: #fff;
    border-color: var(--btn-primary);
    color: var(--btn-primary);
}

.btn-dropdown:hover,
.btn-light:hover,
.btn-outline-light:hover {
    background: var(--btn-neutral-bg);
    border-color: var(--btn-primary);
    color: var(--btn-primary);
}

.btn-dropdown:active,
.btn-light:active,
.btn-outline-light:active {
    background: var(--btn-neutral-hover);
    border-color: var(--btn-primary);
    color: var(--btn-primary);
}

.btn-link {
    color: var(--btn-neutral-text);
    text-decoration: underline;
}

.btn-link:hover { color: var(--btn-primary); }

.btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]):hover,
.btn-login:hover,
.btn-logout:hover { transform: translateY(-1px); }

.btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]):active,
.btn-login:active,
.btn-logout:active { transform: translateY(0); filter: brightness(.92); }

.btn-login:focus-visible,
.btn-logout:focus-visible,
.btn-danger:focus-visible,
.btn-primary-action:focus-visible,
.btn-primary:focus-visible,
.btn-positive:focus-visible,
.btn-success:focus-visible {
    outline: 3px solid var(--btn-warning);
    outline-offset: 2px;
    box-shadow: none;
}

.btn-wait:focus-visible,
.btn-warning:focus-visible,
.btn-safe:focus-visible,
.btn-outline-dark:focus-visible,
.btn-outline-secondary:focus-visible,
.btn-outline-danger:focus-visible,
.btn-outline-success:focus-visible,
.btn-dropdown:focus-visible,
.btn-light:focus-visible,
.btn-outline-light:focus-visible,
.btn-secondary:focus-visible,
.btn-link:focus-visible,
.pagination .page-link:focus-visible,
.btn-close:focus-visible,
.alert-close:focus-visible,
.close:focus-visible,
button[aria-label="Close"]:focus-visible,
.navbar-toggler:focus-visible {
    outline: 3px solid var(--btn-login);
    outline-offset: 2px;
    box-shadow: none;
}

.btn-safe.active:focus-visible {
    outline-color: var(--btn-warning);
}

.btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]):disabled,
.btn.disabled:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]),
.btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"])[disabled] {
    background: var(--btn-disabled-bg);
    border-color: var(--btn-disabled-bg);
    color: var(--btn-disabled-text);
    cursor: not-allowed;
    opacity: 1;
    transform: none;
    filter: none;
}

.btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]):disabled:hover,
.btn.disabled:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]):hover,
.btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"])[disabled]:hover { background: var(--btn-disabled-bg); border-color: var(--btn-disabled-bg); color: var(--btn-disabled-text); }

.dropdown-item { min-height: 44px; display: flex; align-items: center; }
.dropdown-item:focus-visible {
    outline: 3px solid var(--btn-login);
    outline-offset: -2px;
    box-shadow: none;
}
.dropdown-item.text-danger { color: var(--btn-danger) !important; }
.dropdown-item.text-danger:hover,
.dropdown-item.text-danger:focus { color: var(--btn-danger-hover) !important; }

.pagination .page-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 44px;
    min-height: 44px;
    color: var(--btn-neutral-text);
    border-color: var(--btn-neutral);
}

.pagination .page-item.active .page-link {
    color: #fff;
    background: var(--btn-primary);
    border-color: var(--btn-primary);
}

.pagination .page-item.disabled .page-link {
    color: var(--btn-disabled-text);
    background: var(--btn-disabled-bg);
}

.btn-close,
.alert-close,
.close,
button[aria-label="Close"] {
    position: relative;
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    min-width: 32px;
    min-height: 32px;
    padding: 0;
    border: 0;
    border-radius: .25rem;
    background-color: transparent;
    background-size: .65rem;
    transition: background-color .15s ease, opacity .15s ease;
    opacity: .75;
}

.btn-close:hover,
.alert-close:hover,
.close:hover,
button[aria-label="Close"]:hover { background-color: var(--btn-neutral-hover); opacity: 1; }
.btn-close:active,
.alert-close:active,
.close:active,
button[aria-label="Close"]:active { background-color: var(--btn-neutral-bg); }

.alert-dismissible > .btn-close,
.alert-dismissible > .alert-close,
.alert-dismissible > .close,
.alert-dismissible > button[aria-label="Close"] {
    top: 50%;
    right: .5rem;
    transform: translateY(-50%);
}

.alert-dismissible > .btn-close:hover,
.alert-dismissible > .alert-close:hover,
.alert-dismissible > .close:hover,
.alert-dismissible > button[aria-label="Close"]:hover {
    transform: translateY(-50%);
}

.modal-header > .btn-close,
.modal-header > .alert-close,
.modal-header > .close,
.modal-header > button[aria-label="Close"] {
    margin: 0 0 0 auto;
}

.navbar-toggler {
    min-width: 44px;
    min-height: 44px;
    border-color: var(--btn-neutral);
}

.navbar-toggler .navbar-toggler-icon { filter: invert(1); }

.navbar-dark .navbar-nav .nav-link.btn-dropdown {
    min-height: 44px;
    padding: .5rem 1.1rem;
    color: var(--btn-primary);
}

.badge-available,
.badge-success {
    background: var(--btn-success) !important;
    color: #fff !important;
}

.badge-borrowed,
.badge-overdue,
.badge-danger {
    background: var(--btn-danger) !important;
    color: #fff !important;
}

.badge-reserved,
.badge-warning {
    background: var(--btn-warning) !important;
    color: #111 !important;
}

.badge-neutral {
    background: var(--btn-neutral) !important;
    color: #fff !important;
}

.bg-danger { background-color: var(--btn-danger) !important; color: #fff !important; }
.bg-success { background-color: var(--btn-success) !important; color: #fff !important; }
.bg-warning { background-color: var(--btn-warning) !important; color: #111 !important; }
.bg-secondary { background-color: var(--btn-neutral) !important; color: #fff !important; }
.bg-dark { background-color: var(--btn-primary) !important; color: #fff !important; }
.bg-primary { background-color: var(--btn-primary) !important; color: #fff !important; }
.text-danger { color: var(--btn-danger) !important; }

.form-select {
    min-height: 44px;
    border-color: var(--btn-primary);
    color: var(--btn-primary);
    transition: background-color .15s ease, border-color .15s ease;
}

.form-select:hover { background-color: var(--btn-neutral-bg); }

.form-select:focus {
    border-color: var(--btn-neutral);
    outline: 3px solid var(--btn-login);
    outline-offset: 2px;
    box-shadow: none;
}

.input-group .form-control { min-height: 44px; }

@media (max-width: 575.98px) {
    form > .btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]),
    .auth-card .btn[type="submit"]:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]),
    .modal-footer .btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]) {
        width: 100%;
    }

    .modal-footer {
        flex-direction: column;
        align-items: stretch;
    }

    .btn-close::before,
    .alert-close::before,
    .close::before,
    button[aria-label="Close"]::before {
        content: "";
        position: absolute;
        inset: -6px;
    }
}
