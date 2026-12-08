document.querySelectorAll('.menu-toggle').forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const target = document.getElementById(toggle.getAttribute('aria-controls'));

        if (!target) {
            return;
        }

        const isOpen = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!isOpen));
        target.classList.toggle('is-open', !isOpen);
    });
});

document.querySelectorAll('form[data-disable-submit]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const confirmation = form.dataset.confirm;

        if (confirmation && !window.confirm(confirmation)) {
            event.preventDefault();
            return;
        }

        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
            button.disabled = true;
        });
    });
});
