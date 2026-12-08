'use strict';

function bindProfileDialog(dialog, opener, onOpen, onClose) {
    if (!dialog || typeof dialog.showModal !== 'function') return false;
    opener.addEventListener('click', event => {
        if (opener.matches('a') && (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)) return;
        event.preventDefault();
        if (dialog.open) return;
        onOpen();
        dialog.showModal();
    });
    dialog.querySelectorAll('[data-dialog-close]').forEach(button => {
        button.addEventListener('click', event => {
            event.preventDefault();
            dialog.close();
        });
    });
    dialog.addEventListener('keydown', event => {
        // Deja que el diálogo se cierre de forma nativa sin activar el menú de la página.
        if (event.key === 'Escape') event.stopPropagation();
    });
    dialog.addEventListener('close', () => {
        onClose?.();
        if (!opener.hidden) opener.focus({ preventScroll: true });
    });
    return true;
}

function setupProfileSharing(profile) {
    const button = profile.querySelector('[data-profile-share]');
    const fallback = profile.querySelector('[data-profile-share-fallback]');
    const input = fallback.querySelector('input');
    const feedback = profile.querySelector('[data-profile-share-feedback]');
    button.hidden = false;

    button.addEventListener('click', async () => {
        const url = new URL('mascota.php', window.location.href);
        url.searchParams.set('id', profile.dataset.petId);
        fallback.hidden = true;
        feedback.textContent = '';

        if (typeof navigator.share === 'function') {
            try {
                await navigator.share({ url: url.href });
                feedback.textContent = 'Se abrió el menú para compartir.';
                return;
            } catch (error) {
                if (error.name === 'AbortError') return;
            }
        }

        if (navigator.clipboard?.writeText) {
            try {
                await navigator.clipboard.writeText(url.href);
                feedback.textContent = 'Enlace copiado.';
                return;
            } catch {
                // Si el navegador no permite usar el portapapeles, ofrece la selección manual.
            }
        }
        input.value = url.href;
        fallback.hidden = false;
        input.focus();
        input.select();
        feedback.textContent = 'Copia el enlace seleccionado para compartirlo.';
    });
}

function setupLocalPartner(profile) {
    const dialog = profile.querySelector('[data-local-partner-dialog]');
    const opener = profile.querySelector('[data-local-partner-open]');
    const copyButton = dialog?.querySelector('[data-partner-copy]');
    const feedback = dialog?.querySelector('[data-partner-copy-feedback]');
    if (!dialog || !opener || !copyButton || !feedback) return;

    bindProfileDialog(dialog, opener, () => {
        feedback.textContent = '';
    });

    const code = dialog.querySelector('.profile-partner-code code');
    copyButton.addEventListener('click', async () => {
        const value = code.textContent.trim();
        if (navigator.clipboard?.writeText) {
            try {
                await navigator.clipboard.writeText(value);
                feedback.textContent = 'Código copiado.';
                return;
            } catch {
                // El acceso al portapapeles puede estar bloqueado en contextos no seguros.
            }
        }

        const selection = window.getSelection();
        const range = document.createRange();
        range.selectNodeContents(code);
        selection.removeAllRanges();
        selection.addRange(range);
        feedback.textContent = 'Seleccionamos el código; cópialo para usar tu beneficio.';
    });
}

function setupProfileAdoption(profile) {
    const panel = profile.querySelector('.profile-adoption-panel');
    if (!panel) return;
    const opener = profile.querySelector('[data-adoption-open]');
    const form = panel.querySelector('form');
    const fields = form.querySelectorAll('input, select, textarea');
    const errors = panel.querySelector('[data-adoption-errors]');

    form.addEventListener('invalid', ({ target: field }) => {
        if (field.validity.valueMissing) {
            field.setCustomValidity(field.matches('select') ? 'Elige un tipo de vivienda.' : 'Completa este campo.');
        } else if (field.validity.typeMismatch) {
            field.setCustomValidity('Introduce un correo electrónico válido.');
        }
    }, true);
    fields.forEach(field => field.addEventListener('input', () => field.setCustomValidity('')));

    const dialog = document.createElement('dialog');
    if (typeof dialog.showModal !== 'function') return;
    dialog.className = 'profile-dialog';
    dialog.id = panel.id;
    dialog.setAttribute('aria-labelledby', 'adoption-dialog-title');
    dialog.setAttribute('aria-describedby', 'adoption-privacy');
    dialog.append(...panel.childNodes);
    panel.replaceWith(dialog);
    dialog.querySelector('button[data-dialog-close]').hidden = false;
    (errors || form.elements.nombre).setAttribute('autofocus', '');
    opener.setAttribute('aria-haspopup', 'dialog');
    const errorLink = profile.querySelector('a.profile-feedback-link');
    const showFromHash = () => {
        if (!dialog.open && location.hash === '#' + dialog.id) dialog.showModal();
    };
    bindProfileDialog(dialog, opener, () => {}, () => {
        if (location.hash === '#' + dialog.id) history.replaceState(history.state, '', location.pathname + location.search);
    });
    errorLink?.addEventListener('click', event => {
        event.preventDefault();
        if (!dialog.open) dialog.showModal();
    });
    window.addEventListener('hashchange', showFromHash);
    if (panel.hasAttribute('data-adoption-reopen')) dialog.showModal();
    else showFromHash();
}

function setupProfileGallery(profile) {
    const gallery = profile.querySelector('[data-gallery]');
    const slides = Array.from(gallery.querySelectorAll('[data-gallery-photo]'), element => ({
        element,
        image: element.querySelector('img'),
        dot: document.createElement('button'),
        failed: false,
    }));
    if (!slides.length) return;

    const previous = gallery.querySelector('[data-gallery-previous]');
    const next = gallery.querySelector('[data-gallery-next]');
    const expand = gallery.querySelector('[data-gallery-expand]');
    const dots = gallery.querySelector('[data-gallery-dots]');
    const empty = gallery.querySelector('[data-gallery-empty]');
    const repeat = gallery.querySelector('[data-gallery-repeat]');
    const repeatImage = repeat?.querySelector('img');
    const status = gallery.querySelector('[data-gallery-status]');
    const dialog = profile.querySelector('[data-photo-dialog]');
    const lightboxPhoto = dialog.querySelector('[data-lightbox-photo]');
    const lightboxControls = dialog.querySelector('[data-lightbox-controls]');
    const lightboxStatus = dialog.querySelector('[data-lightbox-status]');
    const lightboxClose = dialog.querySelector('[data-dialog-close]');
    let current = slides[0];
    let available = slides;

    function setImage(target, source) {
        const src = source.getAttribute('src');
        if (target.getAttribute('src') !== src) target.setAttribute('src', src);
    }

    function updateLightbox() {
        if (!current) {
            dialog.close();
            return;
        }
        setImage(lightboxPhoto, current.image);
        lightboxPhoto.alt = current.image.alt;
        lightboxControls.hidden = available.length < 2;
        lightboxStatus.textContent = status.textContent;
        if (dialog.open && lightboxControls.hidden && lightboxControls.contains(document.activeElement)) {
            lightboxClose.focus();
        }
    }

    const ready = bindProfileDialog(dialog, expand, updateLightbox, () => {
        if (expand.hidden) profile.querySelector('.profile-back').focus();
    });

    function render() {
        const focused = document.activeElement;
        available = slides.filter(slide => !slide.failed);
        if (!available.includes(current)) current = available[0] ?? null;
        const length = available.length;
        const index = available.indexOf(current);
        const previousSlide = length > 2 ? available[(index - 1 + length) % length] : null;
        const nextSlide = length > 1 ? available[(index + 1) % length] : null;

        slides.forEach(slide => {
            const isCurrent = slide === current;
            slide.element.classList.toggle('is-previous', slide === previousSlide);
            slide.element.classList.toggle('is-next', slide === nextSlide);
            slide.element.hidden = !isCurrent && slide !== previousSlide && slide !== nextSlide;
            slide.element.setAttribute('aria-hidden', String(!isCurrent));
            slide.dot.hidden = slide.failed;
            slide.dot.setAttribute('aria-current', String(isCurrent));
        });
        available.forEach((slide, position) => {
            slide.dot.setAttribute('aria-label', `Ver foto ${position + 1} de ${length}`);
        });

        if (repeat) {
            repeat.hidden = length !== 2;
            if (length === 2) setImage(repeatImage, nextSlide.image);
        }
        empty.hidden = length !== 0;
        expand.hidden = !ready || length === 0;
        previous.hidden = next.hidden = dots.hidden = length < 2;
        const announcement = length ? `Foto ${index + 1} de ${length}` : 'No hay fotos disponibles.';
        if (status.textContent !== announcement) status.textContent = announcement;
        if (dialog.open) updateLightbox();
        if (gallery.contains(focused) && focused.closest('[hidden]')) {
            (expand.hidden ? profile.querySelector('.profile-back') : expand).focus();
        }
    }

    function move(direction) {
        if (available.length < 2) return;
        const index = available.indexOf(current);
        current = available[(index + direction + available.length) % available.length];
        render();
    }

    function moveWithKeyboard(event) {
        if (available.length < 2 || event.altKey || event.ctrlKey || event.metaKey) return;
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        move(event.key === 'ArrowLeft' ? -1 : 1);
    }

    slides.forEach(slide => {
        slide.dot.type = 'button';
        slide.dot.className = 'profile-gallery-dot';
        slide.dot.addEventListener('click', () => {
            current = slide;
            render();
        });
        dots.append(slide.dot);
        slide.image.addEventListener('error', () => {
            slide.failed = true;
            render();
        });
        if (slide.image.complete && slide.image.naturalWidth === 0) slide.failed = true;
    });
    previous.addEventListener('click', () => move(-1));
    next.addEventListener('click', () => move(1));
    gallery.addEventListener('keydown', moveWithKeyboard);
    dialog.addEventListener('keydown', moveWithKeyboard);
    dialog.querySelector('[data-lightbox-previous]').addEventListener('click', () => move(-1));
    dialog.querySelector('[data-lightbox-next]').addEventListener('click', () => move(1));
    lightboxPhoto.addEventListener('error', () => {
        if (dialog.open && current && lightboxPhoto.getAttribute('src') === current.image.getAttribute('src')) {
            current.failed = true;
            render();
        }
    });
    render();
}

const profile = document.querySelector('[data-pet-profile]');
if (profile) {
    setupProfileSharing(profile);
    setupLocalPartner(profile);
    setupProfileAdoption(profile);
    setupProfileGallery(profile);
}
