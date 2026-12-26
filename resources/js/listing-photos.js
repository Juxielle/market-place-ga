function setupPhotos(input) {
    const form = input.form;
    const limit = Number(input.dataset.photoLimit);
    const existing = [...form.querySelectorAll('[name="remove_images[]"]')];
    const retained = () => existing.filter(box => !box.checked).length;
    const list = form.querySelector('#photo-previews');
    const template = form.querySelector('#photo-preview');
    const error = form.querySelector('#photo-error');
    const feedback = form.querySelector('#photo-feedback');
    const selected = new Set();

    function update(message = '', serverError = false) {
        // The native picker replaces its FileList on each selection.
        const transfer = new DataTransfer();
        for (const file of selected) transfer.items.add(file);
        input.files = transfer.files;
        const count = retained() + selected.size;
        const warning = count > limit ? 'Retirez une photo pour respecter la limite.' : '';
        input.setCustomValidity(warning);
        error.textContent = warning || message;
        feedback.hidden = !serverError && !error.textContent;
        if (feedback.hidden) input.removeAttribute('aria-describedby');
        else input.setAttribute('aria-describedby', feedback.id);
        form.querySelector('#photo-status').textContent = count + ' / ' + limit + ' photos';
        const summary = form.querySelector('[data-summary="photos"]');
        if (summary) summary.textContent = selected.size;
    }

    function add(files, serverError = false) {
        const messages = new Set();
        for (const file of files) {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 4 * 1024 * 1024) {
                messages.add(file.name + ' ignoré. Format non pris en charge ou fichier trop volumineux.');
                continue;
            }
            if ([...selected].some(item => item.name === file.name && item.size === file.size && item.lastModified === file.lastModified)) {
                messages.add(file.name + ' fait déjà partie de la sélection.');
                continue;
            }
            if (retained() + selected.size >= limit) {
                messages.add('Limite atteinte. Les photos en trop n’ont pas été ajoutées.');
                break;
            }

            const card = template.content.firstElementChild.cloneNode(true);
            const image = card.querySelector('img');
            const url = URL.createObjectURL(file);
            function discard() {
                selected.delete(file);
                URL.revokeObjectURL(url);
                card.remove();
            }
            function reject(reason) {
                if (!selected.has(file)) return;
                discard();
                update([error.textContent, file.name + ' ignoré. ' + reason].filter(Boolean).join(' '));
            }
            image.onload = () => {
                if (image.naturalWidth > 4000 || image.naturalHeight > 4000) reject('Dimensions trop grandes.');
            };
            image.onerror = () => reject('Image illisible.');
            image.src = url;
            image.alt = file.name;
            const remove = card.querySelector('button');
            remove.setAttribute('aria-label', 'Retirer ' + file.name);
            remove.addEventListener('click', () => {
                const next = card.nextElementSibling || card.previousElementSibling;
                discard();
                update();
                (next?.querySelector('button') || input).focus();
            });
            selected.add(file);
            list.append(card);
        }
        update([...messages].join(' '), serverError);
    }

    input.addEventListener('change', () => add(input.files));
    for (const box of existing) box.addEventListener('change', () => update());
    add(input.files, !feedback.hidden);
}

if (typeof DataTransfer === 'function') {
    document.querySelectorAll('input[data-photo-limit]').forEach(setupPhotos);
}
