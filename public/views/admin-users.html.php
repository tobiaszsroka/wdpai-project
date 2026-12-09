<?php require __DIR__ . '/partials/head.html.php'; ?>
<div class="app">
    <?php require __DIR__ . '/partials/sidebar.html.php'; ?>
    <main class="content">
        <section
            class="users-panel"
            data-users-panel
            data-endpoint="/api/users"
            data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >
            <header class="page-head">
                <h1>Użytkownicy</h1>
                <button type="button" class="btn btn-outline" data-users-refresh>Odśwież</button>
            </header>

            <p class="users-status" data-users-status role="status" aria-live="polite">Pobieranie użytkowników…</p>

            <ul class="users-list" data-users-list aria-label="Lista użytkowników"></ul>
        </section>
    </main>
</div>
<?php require __DIR__ . '/partials/foot.html.php'; ?>
