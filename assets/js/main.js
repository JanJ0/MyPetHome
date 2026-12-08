'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const menuButton = document.querySelector('.menu-toggle');
    const nav = document.querySelector('.main-nav');

    if (menuButton && nav) {
        menuButton.addEventListener('click', () => {
            const open = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', String(!open));
            menuButton.setAttribute('aria-label', open ? 'Abrir menú' : 'Cerrar menú');
            nav.classList.toggle('is-open', !open);
        });

        nav.addEventListener('click', event => {
            if (event.target.closest('a')) {
                nav.classList.remove('is-open');
                menuButton.setAttribute('aria-expanded', 'false');
                menuButton.setAttribute('aria-label', 'Abrir menú');
            }
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                nav.classList.remove('is-open');
                menuButton.setAttribute('aria-expanded', 'false');
                menuButton.setAttribute('aria-label', 'Abrir menú');
                menuButton.focus();
            }
        });
    }

    document.querySelectorAll('[data-pet-photo]').forEach(image => {
        const showEmpty = () => {
            image.hidden = true;
            image.removeAttribute('src');
            const empty = image.parentElement.querySelector('[data-photo-empty]');
            if (empty) empty.hidden = false;
        };
        image.addEventListener('error', showEmpty, { once: true });
        if (image.complete && image.naturalWidth === 0) showEmpty();
    });

    document.querySelectorAll('[data-image-input]').forEach(input => {
        const preview = input.closest('label')?.querySelector('[data-image-preview]');
        if (!preview) return;
        let previewUrl;
        input.addEventListener('change', () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            preview.removeAttribute('src');
            preview.classList.remove('visible');
            previewUrl = null;
            const file = input.files?.[0];
            if (!file) return;
            const allowed = /\.(jpe?g|png|webp)$/i.test(file.name);
            if (!allowed || file.size > 5 * 1024 * 1024) {
                input.value = '';
                alert(allowed ? 'La imagen no puede superar los 5 MB.' : 'Selecciona una imagen JPG, PNG o WEBP.');
                return;
            }
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.classList.add('visible');
        });
    });

    document.querySelectorAll('[data-toggle-password]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.querySelector('#password');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Ocultar' : 'Ver';
            button.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    document.querySelectorAll('[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.reportValidity()) event.preventDefault();
        });
    });
});
