document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-ajax-form]');
    if (!form) return;

    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    const message = form.querySelector('[data-form-message]');
    if (message) message.textContent = '';
    form.querySelectorAll('[data-error-for]').forEach((element) => {
        element.textContent = '';
    });
    if (button) button.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: form.method.toUpperCase(),
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        const contentType = response.headers.get('content-type') || '';
        const result = contentType.includes('application/json') ? await response.json() : null;

        if (result && result.errors) {
            Object.entries(result.errors).forEach(([field, error]) => {
                const target = form.querySelector(`[data-error-for="${CSS.escape(field)}"]`);
                if (target) target.textContent = error;
            });
        }
        if (message) {
            message.textContent = (result && result.message) ? result.message : 'Une erreur est survenue.';
        }
        if (response.ok && result) {
            if (result.redirect) {
                window.location.assign(result.redirect);
            } else {
                form.reset();
            }
        }
    } catch {
        if (message) message.textContent = 'Impossible de joindre le serveur. Réessayez.';
    } finally {
        if (button) button.disabled = false;
    }
});
