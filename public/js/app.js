// Small page helpers. No framework, so nothing needs building before deploy.

document.addEventListener('click', (event) => {
    const themeButton = event.target.closest('[data-theme-toggle]');
    if (themeButton) {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        localStorage.setItem('theme', next);
        document.dispatchEvent(new CustomEvent('themechange'));
        return;
    }

    if (event.target.closest('[data-nav-toggle]')) {
        document.body.classList.toggle('nav-open');
        return;
    }

    if (document.body.classList.contains('nav-open') && !event.target.closest('#sidebar')) {
        document.body.classList.remove('nav-open');
    }

    // Whole table rows open their record, but real links and buttons inside still win.
    const row = event.target.closest('tr[data-href]');
    if (row && !event.target.closest('a, button, form, input, select')) {
        window.location = row.dataset.href;
    }
});

// Stop a second click on a submit button from sending the form twice.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.submitted) {
        event.preventDefault();
        return;
    }
    form.dataset.submitted = '1';
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach((b) => b.setAttribute('aria-disabled', 'true'));
});

document.addEventListener('change', (event) => {
    const auto = event.target.closest('[data-autosubmit]');
    if (auto) auto.form.requestSubmit();
});

// Coming back with the browser's Back button restores the page from cache, flags included.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitted]').forEach((f) => delete f.dataset.submitted);
});
