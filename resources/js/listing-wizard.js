// Keep the native number input for range checks and submission.
const amountFormat = new Intl.NumberFormat('fr-FR');
document.querySelectorAll('input[data-amount]').forEach(input => {
    const wrapper = document.createElement('span');
    wrapper.className = 'relative min-w-0';
    const display = document.createElement('span');
    display.className = 'pointer-events-none absolute inset-0 flex items-center px-3';
    display.setAttribute('aria-hidden', 'true');
    input.before(wrapper);
    wrapper.append(input, display);

    function refresh() {
        const formatted = input !== document.activeElement && /^\d{4,}$/.test(input.value) && input.validity.valid;
        display.textContent = formatted ? amountFormat.format(input.valueAsNumber) : '';
        input.classList.toggle('text-transparent', formatted);
    }

    input.addEventListener('blur', refresh);
    input.addEventListener('focus', refresh);
    input.addEventListener('input', refresh);
    refresh();
});

function setupListingWizard(form) {
    const steps = [...form.querySelectorAll('[data-step]')];
    const progress = form.querySelector('[data-progress]');
    const heading = progress.querySelector('h2');
    const links = progress.querySelectorAll('button');
    const back = form.querySelector('[data-back]');
    const next = form.querySelector('[data-next]');
    const last = steps.length - 1;
    let current = 0;

    function summarize() {
        for (const output of form.querySelectorAll('[data-summary]')) {
            const field = form.querySelector('#' + output.dataset.summary);
            let value = field.value;
            if (field.type === 'select-one') value = field.selectedOptions[0]?.textContent;
            if (field.type === 'file') value = field.files.length;
            if (field.id === 'price') {
                output.parentElement.hidden = field.matches(':disabled');
                value = value ? Number(value).toLocaleString('fr-FR') + ' FCFA' : 'Sur demande';
            }
            output.textContent = value;
        }
    }

    function show(index, focus = true) {
        current = index;
        steps.forEach((step, i) => {
            step.hidden = i !== index;
            links[i].disabled = i > index;
            if (i === index) links[i].setAttribute('aria-current', 'step');
            else links[i].removeAttribute('aria-current');
        });
        heading.textContent = steps[index].dataset.step;
        progress.querySelector('[data-count]').textContent = 'Étape ' + (index + 1) + ' sur ' + steps.length;
        back.hidden = index === 0;
        next.hidden = index === last;
        form.querySelector('[data-actions]').hidden = index !== last;
        if (index === last) summarize();
        if (focus) {
            heading.focus({ preventScroll: true });
            progress.scrollIntoView({ block: 'start' });
        }
    }

    function validate(index) {
        const invalid = steps[index].querySelector('input:invalid, select:invalid, textarea:invalid');
        if (!invalid) return true;
        if (current !== index) show(index);
        const details = invalid.closest('details');
        if (details) details.open = true;
        invalid.reportValidity();
        return false;
    }

    function advance() {
        if (current < last && validate(current)) show(current + 1);
    }

    links.forEach((link, index) => link.addEventListener('click', () => show(index)));
    next.addEventListener('click', advance);
    back.addEventListener('click', () => show(current - 1));
    form.querySelector('#photos').addEventListener('change', summarize);
    // Validate visible panels first, including implicit submissions with Enter.
    form.noValidate = true;
    form.addEventListener('submit', event => {
        if (current !== last) {
            event.preventDefault();
            advance();
        } else if (!steps.every((_, index) => validate(index))) {
            event.preventDefault();
        }
    });

    const errors = JSON.parse(form.dataset.errors).map(key => key.split('.')[0]);
    const failed = steps.findIndex(step => [...step.querySelectorAll('[name]')]
        .some(field => errors.includes(field.name.split('[')[0])));
    progress.hidden = false;
    form.querySelector('[data-navigation]').hidden = false;
    show(Math.max(0, failed), false);
}

document.querySelectorAll('[data-listing-wizard]').forEach(setupListingWizard);
