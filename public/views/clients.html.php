<?php require __DIR__ . '/partials/head.html.php'; ?>
<div class="app">
    <?php require __DIR__ . '/partials/sidebar.html.php'; ?>
    <main class="content">
        <header class="page-head">
            <h1>Klienci i instalacje</h1>
            <form class="toolbar" role="search">
                <label for="search" class="visually-hidden">Szukaj klienta</label>
                <input id="search" type="search" placeholder="Szukaj klienta lub adresu">
                <a class="btn" href="#">+ Nowy klient</a>
            </form>
        </header>
        <div class="split">
            <section aria-label="Lista klientów" class="grow-1">
                <ul class="client-list">
                    <?php foreach ($clients as $c): ?>
                        <li<?= $selected !== null && $c->getId() === $selected->getId() ? ' aria-current="true"' : '' ?>>
                            <a href="/clients?id=<?= (int) $c->getId() ?>">
                                <strong><?= htmlspecialchars($c->getName()) ?></strong>
                                <span class="note"><?= htmlspecialchars($summaries[$c->getId()]) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <section aria-label="Karta klienta" class="grow-2">
                <?php if ($selected === null): ?>
                    <p class="card">Brak klientów w bazie.</p>
                <?php else: ?>
                    <article class="card card-head">
                        <div>
                            <h2><?= htmlspecialchars($selected->getName()) ?></h2>
                            <p class="muted"><?= htmlspecialchars($selected->getContact() ?? 'Brak danych kontaktowych') ?></p>
                        </div>
                        <div class="toolbar"><a class="btn btn-outline" href="#">Edytuj</a><a class="btn" href="#">+ Instalacja</a></div>
                    </article>
                    <?php foreach ($installations as $installation): ?>
                        <article class="card">
                            <header class="card-head">
                                <h3><a href="/installations/<?= (int) $installation->getId() ?>"><?= htmlspecialchars($installation->getTitle()) ?></a> · <?= htmlspecialchars($installation->getType()) ?></h3>
                                <span class="chip chip-<?= htmlspecialchars($installation->inspectionTone($today)) ?>">Przegląd <?= htmlspecialchars($installation->getNextInspection()->format('d.m.Y')) ?></span>
                            </header>
                            <div class="table-wrap">
                                <table>
                                    <thead><tr><th scope="col">Urządzenie</th><th scope="col">Lokalizacja</th><th scope="col">Montaż</th><th scope="col">Stan</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($installation->getDevices() as $d): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($d->getName()) ?></td>
                                                <td><?= htmlspecialchars($d->getPlace()) ?></td>
                                                <td><?= htmlspecialchars($installation->getInstalledAt()->format('d.m.Y')) ?></td>
                                                <td><span class="chip chip-<?= htmlspecialchars($d->getState()->tone()) ?>"><?= htmlspecialchars($d->getState()->label()) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <p class="toolbar"><a href="/protocols?installation=<?= (int) $installation->getId() ?>">Utwórz protokół prac</a> <a href="/tickets">Zobacz zgłoszenia</a></p>
                        </article>
                    <?php endforeach; ?>
                    <?php if ($installations === []): ?>
                        <p class="card">Ten klient nie ma jeszcze instalacji.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/partials/foot.html.php'; ?>
