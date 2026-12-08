'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const status = document.querySelector('#about-shelters-status');
    const grid = document.querySelector('#about-shelters-grid');
    const empty = document.querySelector('#about-shelters-empty');
    const error = document.querySelector('#about-shelters-error');

    const showShelterState = (state) => {
        if (status) status.hidden = state !== 'loading';
        if (grid) grid.hidden = state !== 'grid';
        if (empty) empty.hidden = state !== 'empty';
        if (error) error.hidden = state !== 'error';
    };

    const appendText = (parent, tagName, className, text) => {
        const element = document.createElement(tagName);
        element.className = className;
        element.textContent = text;
        parent.appendChild(element);
        return element;
    };

    const appendDetail = (list, label, value, linkType = '') => {
        const row = document.createElement('div');
        row.className = 'about-shelter-detail';
        const term = document.createElement('dt');
        term.textContent = label;
        const definition = document.createElement('dd');
        if (linkType && value) {
            const link = document.createElement('a');
            link.textContent = value;
            link.href = linkType === 'email' ? 'mailto:' + value : 'tel:' + value.replace(/[^+0-9]/g, '');
            definition.appendChild(link);
        } else {
            definition.textContent = value;
        }
        row.append(term, definition);
        list.appendChild(row);
    };

    const createShelterCard = (shelter, index) => {
        const card = document.createElement('article');
        card.className = 'about-shelter-card';

        const header = document.createElement('div');
        header.className = 'about-shelter-card-header';
        appendText(header, 'h3', '', shelter.nombre || 'Refugio colaborador');
        appendText(header, 'span', 'about-shelter-index', String(index).padStart(2, '0'));
        card.appendChild(header);

        appendText(card, 'p', 'about-shelter-location', shelter.ubicacion || 'Ubicación no indicada');
        if (shelter.nota_visitas) {
            appendText(card, 'p', 'about-shelter-note', shelter.nota_visitas);
        }

        const details = document.createElement('dl');
        details.className = 'about-shelter-details';
        if (shelter.email_publico) appendDetail(details, 'Correo', shelter.email_publico, 'email');
        if (shelter.telefono_publico) appendDetail(details, 'Teléfono', shelter.telefono_publico, 'phone');
        if (Number.isInteger(shelter.mascotas_count)) {
            const label = shelter.mascotas_count === 1 ? 'Mascota vinculada' : 'Mascotas vinculadas';
            appendDetail(details, label, String(shelter.mascotas_count));
        }
        if (!details.children.length) appendDetail(details, 'Contacto', 'Datos no publicados');
        card.appendChild(details);
        return card;
    };

    const loadShelters = async () => {
        showShelterState('loading');
        try {
            const response = await fetch('api/refugios.php', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (!response.ok || !payload.ok || !Array.isArray(payload.refugios)) {
                throw new Error(payload.error || 'Respuesta no válida');
            }
            if (!payload.refugios.length) {
                showShelterState('empty');
                return;
            }
            grid.replaceChildren(...payload.refugios.map(createShelterCard));
            showShelterState('grid');
        } catch (requestError) {
            showShelterState('error');
        }
    };

    if (status && grid && empty && error) loadShelters();

    const form = document.querySelector('#contact-form');
    const success = document.querySelector('#contact-form-success');
    if (!form || !success) return;

    const name = form.elements.namedItem('nombre');
    const message = form.elements.namedItem('mensaje');
    const clearCustomValidity = (event) => event.target.setCustomValidity('');
    name.addEventListener('input', clearCustomValidity);
    message.addEventListener('input', clearCustomValidity);

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        name.setCustomValidity(name.value.trim().length >= 2 ? '' : 'Escribe tu nombre.');
        message.setCustomValidity(message.value.trim().length >= 10 ? '' : 'Cuéntanos un poco más en el mensaje.');
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        form.reset();
        success.hidden = false;
        success.focus();
    });
});
