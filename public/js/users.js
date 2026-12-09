'use strict';

/*
 * Panel użytkowników (/admin/users): lista z GET /api/users, blokowanie przez PATCH
 * i usuwanie przez DELETE. Interfejs zmienia się dopiero po odpowiedzi API,
 * a dane trafiają do DOM przez textContent, nie przez innerHTML.
 */
(() => {
    const panel = document.querySelector('[data-users-panel]');

    if (!panel) {
        return;
    }

    const endpoint = panel.dataset.endpoint;
    const csrfToken = panel.dataset.csrfToken;
    const list = panel.querySelector('[data-users-list]');
    const status = panel.querySelector('[data-users-status]');
    const refreshButton = panel.querySelector('[data-users-refresh]');

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const ICONS = {
        lock: [
            ['rect', { x: 3, y: 11, width: 18, height: 11, rx: 2 }],
            ['path', { d: 'M7 11V7a5 5 0 0 1 10 0v4' }],
        ],
        unlock: [
            ['rect', { x: 3, y: 11, width: 18, height: 11, rx: 2 }],
            ['path', { d: 'M7 11V7a5 5 0 0 1 9.9-1' }],
        ],
        trash: [
            ['path', { d: 'M3 6h18' }],
            ['path', { d: 'M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6' }],
            ['path', { d: 'M10 11v6M14 11v6' }],
            ['path', { d: 'M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2' }],
        ],
    };

    /** Błąd zwrócony przez API (kod HTTP inny niż 2xx) – komunikat pochodzi z pola error. */
    class ApiError extends Error {
        constructor(message, status) {
            super(message);
            this.status = status;
        }
    }

    const setStatus = (message, isError = false) => {
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    const errorMessage = (error, fallback) => {
        if (error instanceof ApiError) {
            return error.message;
        }

        // fetch() odrzuca obietnicę tylko przy błędzie sieci (brak połączenia, serwer wyłączony).
        return error instanceof TypeError ? 'Brak połączenia z serwerem. Spróbuj ponownie.' : fallback;
    };

    const createIcon = (name) => {
        const svg = document.createElementNS(SVG_NS, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        svg.classList.add('user-action__icon');

        ICONS[name].forEach(([tag, attributes]) => {
            const shape = document.createElementNS(SVG_NS, tag);
            Object.entries(attributes).forEach(([key, value]) => shape.setAttribute(key, String(value)));
            svg.append(shape);
        });

        return svg;
    };

    const blockLabel = (isBlocked) => (isBlocked ? 'Odblokuj użytkownika' : 'Zablokuj użytkownika');

    const createActionButton = (action, label, iconName, disabled) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.action = action;
        button.className = `user-action user-action--${action}`;
        button.setAttribute('aria-label', label);
        button.title = label;
        button.disabled = disabled;
        button.append(createIcon(iconName));

        return button;
    };

    const setBadge = (badge, user) => {
        badge.textContent = user.isBlocked ? 'Zablokowany' : user.roleLabel;
        badge.className = `chip ${user.isBlocked ? 'chip-bad' : 'chip-info'}`;
    };

    const createUserRow = (user) => {
        const item = document.createElement('li');
        item.className = 'user-row';
        item.dataset.userId = String(user.id);
        item.dataset.blocked = String(user.isBlocked);
        item.dataset.roleLabel = user.roleLabel;

        const identity = document.createElement('div');
        identity.className = 'user-row__identity';

        const name = document.createElement('strong');
        name.textContent = user.isCurrent ? `${user.name} (Ty)` : user.name;

        const email = document.createElement('span');
        email.className = 'note';
        email.textContent = user.email;

        const badge = document.createElement('span');
        badge.dataset.userStatus = '';
        setBadge(badge, user);

        identity.append(name, email, badge);

        const actions = document.createElement('div');
        actions.className = 'user-row__actions';
        actions.append(
            createActionButton('block', blockLabel(user.isBlocked), user.isBlocked ? 'unlock' : 'lock', user.isCurrent),
            createActionButton('delete', 'Usuń użytkownika', 'trash', user.isCurrent),
        );

        item.append(identity, actions);

        return item;
    };

    const renderUsers = (users) => {
        list.replaceChildren(...users.map(createUserRow));
        setStatus(users.length === 0 ? 'Brak użytkowników.' : `Liczba użytkowników: ${users.length}`);
    };

    const readError = async (response) => {
        try {
            const payload = await response.json();

            return payload.error ?? `Błąd HTTP ${response.status}.`;
        } catch {
            return `Błąd HTTP ${response.status}.`;
        }
    };

    /** Wysyła żądanie i zwraca odpowiedź tylko wtedy, gdy kod HTTP jest poprawny. */
    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            ...options,
            headers: { Accept: 'application/json', ...options.headers },
        });

        if (!response.ok) {
            throw new ApiError(await readError(response), response.status);
        }

        return response;
    };

    const loadUsers = async () => {
        setStatus('Pobieranie użytkowników…');
        refreshButton.disabled = true;

        try {
            const response = await request(endpoint);
            const payload = await response.json();
            renderUsers(payload.data);
        } catch (error) {
            setStatus(errorMessage(error, 'Nie udało się pobrać danych.'), true);
        } finally {
            refreshButton.disabled = false;
        }
    };

    const deleteUser = async (row, button) => {
        if (!window.confirm('Czy na pewno usunąć tego użytkownika?')) {
            return;
        }

        button.disabled = true;
        setStatus('Usuwanie użytkownika…');

        try {
            await request(`${endpoint}/${row.dataset.userId}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-Token': csrfToken },
            });

            // 204 nie ma treści, więc nie wywołujemy response.json().
            row.remove();
            const remaining = list.querySelectorAll('[data-user-id]').length;
            setStatus(remaining === 0 ? 'Brak użytkowników.' : `Użytkownik usunięty. Pozostało: ${remaining}`);
        } catch (error) {
            button.disabled = false;
            setStatus(errorMessage(error, 'Nie udało się usunąć użytkownika.'), true);

            // 404: ktoś już usunął to konto, więc odświeżamy listę do stanu z bazy.
            if (error instanceof ApiError && error.status === 404) {
                loadUsers();
            }
        }
    };

    const toggleBlocked = async (row, button) => {
        const isBlocked = row.dataset.blocked !== 'true';

        button.disabled = true;
        setStatus(isBlocked ? 'Blokowanie użytkownika…' : 'Odblokowywanie użytkownika…');

        try {
            const response = await request(`${endpoint}/${row.dataset.userId}/block`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ isBlocked }),
            });
            const payload = await response.json();
            const blocked = payload.data.isBlocked;

            row.dataset.blocked = String(blocked);
            setBadge(row.querySelector('[data-user-status]'), { isBlocked: blocked, roleLabel: row.dataset.roleLabel });
            button.replaceChildren(createIcon(blocked ? 'unlock' : 'lock'));
            button.setAttribute('aria-label', blockLabel(blocked));
            button.title = blockLabel(blocked);
            setStatus(blocked ? 'Użytkownik zablokowany.' : 'Użytkownik odblokowany.');
        } catch (error) {
            setStatus(errorMessage(error, 'Nie udało się zmienić blokady.'), true);
        } finally {
            button.disabled = false;
        }
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        const row = button?.closest('[data-user-id]');

        if (!button || !row) {
            return;
        }

        if (button.dataset.action === 'delete') {
            deleteUser(row, button);
        }

        if (button.dataset.action === 'block') {
            toggleBlocked(row, button);
        }
    });

    refreshButton.addEventListener('click', loadUsers);
    loadUsers();
})();
