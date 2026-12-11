(() => {
    const button = document.querySelector('.burger');
    const header = document.querySelector('.navbar');
    const menu = document.querySelector('#menu-principal');

    if (!button || !header || !menu) {
        return;
    }

    const fermer = () => {
        header.classList.remove('open');
        button.setAttribute('aria-expanded', 'false');
    };

    button.addEventListener('click', () => {
        const ouvert = button.getAttribute('aria-expanded') === 'true';
        header.classList.toggle('open', !ouvert);
        button.setAttribute('aria-expanded', String(!ouvert));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            fermer();
            button.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!header.contains(event.target)) {
            fermer();
        }
    });
})();
