(() => {
    const errorOf = (form, field) => [...form.querySelectorAll('[data-error]')].find((element) => element.dataset.error === field);

    const clear = (form) => form.querySelectorAll('[data-error]').forEach((element) => { element.textContent = ''; });

    const show = (form, { errors = {}, message } = {}) => {
        const general = errorOf(form, 'form');

        Object.entries(errors).forEach(([field, texts]) => { (errorOf(form, field) ?? general).textContent = texts[0]; });

        if (!Object.keys(errors).length) {
            general.textContent = message ?? form.dataset.failed;
        }
    };

    const check = (form) => fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json', Precognition: 'true' },
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;

        if (!form.matches('form[data-live]')) {
            return;
        }

        event.preventDefault();
        clear(form);

        const button = form.querySelector('[type=submit]');
        button.disabled = true;

        try {
            const response = await check(form);

            if (response.status === 204) {
                HTMLFormElement.prototype.submit.call(form);

                return;
            }

            show(form, await response.json());
        } catch {
            show(form);
        }

        button.disabled = false;
    });
})();
