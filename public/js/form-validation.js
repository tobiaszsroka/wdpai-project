'use strict';

/*
 * Walidacja formularzy po stronie przeglądarki (formularze z atrybutem data-validate).
 * To tylko wygoda użytkownika: serwer sprawdza te same reguły jeszcze raz.
 * Bez JavaScriptu formularze nadal działają, a błędy pokazuje serwer.
 */

// Przy tłumaczeniach PL/EN te teksty przejdą do katalogu tłumaczeń.
const MESSAGES = {
    required: 'To pole jest wymagane.',
    email: 'Podaj poprawny adres e-mail.',
    minLength: (length) => `Wpisz co najmniej ${length} znaków.`,
    maxLength: (length) => `Wpisz najwyżej ${length} znaków.`,
    match: 'Wartości nie są takie same.',
};

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function getValue(field) {
    // Hasła porównujemy dokładnie, w pozostałych polach pomijamy spacje na brzegach.
    return field.type === 'password' ? field.value : field.value.trim();
}

function getErrorMessage(field) {
    const value = getValue(field);

    if (field.required && value === '') {
        return MESSAGES.required;
    }

    if (value === '') {
        return null;
    }

    if (field.type === 'email' && !EMAIL_PATTERN.test(value)) {
        return MESSAGES.email;
    }

    if (field.minLength > 0 && value.length < field.minLength) {
        return MESSAGES.minLength(field.minLength);
    }

    if (field.maxLength > 0 && value.length > field.maxLength) {
        return MESSAGES.maxLength(field.maxLength);
    }

    if (field.dataset.match) {
        const other = document.querySelector(field.dataset.match);

        if (other && other.value !== field.value) {
            return MESSAGES.match;
        }
    }

    return null;
}

function getErrorElement(field) {
    return document.getElementById(`${field.id}-error`);
}

function showError(field, message) {
    let element = getErrorElement(field);

    if (!element) {
        element = document.createElement('p');
        element.id = `${field.id}-error`;
        element.className = 'field-error';
        field.closest('.field').append(element);
    }

    element.textContent = message;
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', element.id);
}

function clearError(field) {
    getErrorElement(field)?.remove();
    field.removeAttribute('aria-invalid');
    field.removeAttribute('aria-describedby');
}

function validateField(field) {
    const message = getErrorMessage(field);

    if (message === null) {
        clearError(field);

        return true;
    }

    showError(field, message);

    return false;
}

function validateForm(form) {
    const fields = [...form.querySelectorAll('input, select, textarea')].filter((field) => field.type !== 'hidden');
    const invalidFields = fields.filter((field) => !validateField(field));

    return invalidFields[0] ?? null;
}

function lockSubmitButton(form) {
    const button = form.querySelector('button[type="submit"]');

    if (!button) {
        return;
    }

    button.dataset.label = button.textContent;
    button.textContent = 'Wysyłanie…';
    button.disabled = true;
}

function unlockSubmitButton(form) {
    const button = form.querySelector('button[type="submit"]');

    if (button?.dataset.label) {
        button.textContent = button.dataset.label;
        button.disabled = false;
    }
}

function setupForm(form) {
    // Własne komunikaty zastępują okienka przeglądarki.
    form.noValidate = true;

    form.addEventListener('submit', (event) => {
        const firstInvalid = validateForm(form);

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();

            return;
        }

        lockSubmitButton(form);
    });

    form.addEventListener('focusout', (event) => {
        if (event.target.matches('input, select, textarea')) {
            validateField(event.target);
        }
    });

    form.addEventListener('input', (event) => {
        // Błąd znika, gdy tylko użytkownik go poprawi.
        if (event.target.getAttribute('aria-invalid') === 'true') {
            validateField(event.target);
        }
    });

    // Po powrocie przyciskiem „Wstecz” przeglądarka może przywrócić zablokowany przycisk.
    window.addEventListener('pageshow', () => unlockSubmitButton(form));
}

function setupCounter(counter) {
    const field = document.getElementById(counter.dataset.counterFor);

    if (!field) {
        return;
    }

    const update = () => {
        counter.textContent = `${field.value.length} / ${field.maxLength}`;
    };

    field.addEventListener('input', update);
    update();
}

document.querySelectorAll('form[data-validate]').forEach(setupForm);
document.querySelectorAll('[data-counter-for]').forEach(setupCounter);
