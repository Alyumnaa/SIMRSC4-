'use strict';

document.querySelectorAll('form[data-confirm-submit]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        const prompt = form.dataset.confirmSubmit;
        if (prompt && !window.confirm(prompt)) {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Menyimpan…';
        }
    });
});

document.querySelectorAll('[data-open-dialog]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.openDialog || '');
        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            dialog.showModal();
        }
    });
});

document.querySelectorAll('[data-close-dialog]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = button.closest('dialog');
        if (dialog instanceof HTMLDialogElement && dialog.open) {
            dialog.close();
        }
    });

});

const navToggle = document.querySelector('.nav-toggle');
const sectionNav = document.querySelector('.section-nav');

if (navToggle instanceof HTMLButtonElement && sectionNav instanceof HTMLElement) {
    navToggle.addEventListener('click', () => {
        const expanded = navToggle.getAttribute('aria-expanded') === 'true';
        navToggle.setAttribute('aria-expanded', String(!expanded));
        sectionNav.classList.toggle('is-open', !expanded);
    });
}

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('.nav-dropdown[open]').forEach((dropdown) => {
        dropdown.open = false;
        dropdown.querySelector('summary')?.focus();
    });

    if (navToggle instanceof HTMLButtonElement && navToggle.getAttribute('aria-expanded') === 'true') {
        navToggle.setAttribute('aria-expanded', 'false');
        sectionNav?.classList.remove('is-open');
        navToggle.focus();
    }
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle || '');
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(showPassword));
        button.setAttribute('aria-label', showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        const icon = button.querySelector('i');
        if (icon) {
            icon.classList.toggle('bi-eye', !showPassword);
            icon.classList.toggle('bi-eye-slash', showPassword);
        }
        input.focus();
    });
});

document.querySelectorAll('[data-login-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        if (!form.checkValidity()) {
            return;
        }
        const submitButton = form.querySelector('button[type="submit"]');
        const label = form.querySelector('[data-login-submit-label]');
        const loading = form.querySelector('[data-login-loading]');
        if (submitButton instanceof HTMLButtonElement && label instanceof HTMLElement && loading instanceof HTMLElement) {
            label.hidden = true;
            loading.hidden = false;
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
        }
    });
});

const liveClock = document.querySelector('[data-live-clock]');
if (liveClock instanceof HTMLTimeElement) {
    const clockFormatter = new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'long',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    });
    const updateClock = () => {
        liveClock.textContent = clockFormatter.format(new Date()) + ' WIB';
        liveClock.dateTime = new Date().toISOString();
    };
    updateClock();
    window.setInterval(updateClock, 60_000);
}

const dispositionSelect = document.getElementById('disposition');
const dispositionFields = document.querySelectorAll('[data-disposition-field]');

function updateDispositionFields() {
    if (!(dispositionSelect instanceof HTMLSelectElement)) {
        return;
    }

    dispositionFields.forEach((field) => {
        const active = field.dataset.dispositionField === dispositionSelect.value;
        field.hidden = !active;
        const input = field.querySelector('input, select');
        if (input instanceof HTMLInputElement || input instanceof HTMLSelectElement) {
            input.required = active;
        }
    });
}

if (dispositionSelect instanceof HTMLSelectElement) {
    dispositionSelect.addEventListener('change', updateDispositionFields);
    updateDispositionFields();
}

const detailTabs = Array.from(document.querySelectorAll('[data-detail-tab]'));
const detailPanels = Array.from(document.querySelectorAll('[data-detail-panel]'));

function selectDetailTab(selectedTab) {
    const panelId = selectedTab.dataset.detailTab;
    detailTabs.forEach((tab) => {
        const selected = tab === selectedTab;
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
    });
    detailPanels.forEach((panel) => {
        panel.hidden = panel.id !== panelId;
    });
}

detailTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => selectDetailTab(tab));
    tab.addEventListener('keydown', (event) => {
        let nextIndex = index;
        if (event.key === 'ArrowRight') {
            nextIndex = (index + 1) % detailTabs.length;
        } else if (event.key === 'ArrowLeft') {
            nextIndex = (index - 1 + detailTabs.length) % detailTabs.length;
        } else if (event.key === 'Home') {
            nextIndex = 0;
        } else if (event.key === 'End') {
            nextIndex = detailTabs.length - 1;
        } else {
            return;
        }
        event.preventDefault();
        detailTabs[nextIndex].focus();
        selectDetailTab(detailTabs[nextIndex]);
    });
});

if (detailTabs.length > 0) {
    selectDetailTab(detailTabs[0]);
}
