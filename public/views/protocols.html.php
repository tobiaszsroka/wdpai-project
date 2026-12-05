<?php require __DIR__ . '/partials/head.html.php'; ?>
<div class="app">
    <?php require __DIR__ . '/partials/sidebar.html.php'; ?>
    <main class="content">
        <header class="page-head">
            <h1>Protokół wykonania prac</h1>
            <button type="button" class="btn" onclick="window.print()">Drukuj / zapisz jako PDF</button>
        </header>
        <form class="toolbar" method="get" action="/protocols" aria-label="Wybór instalacji">
            <label for="installation" class="visually-hidden">Instalacja</label>
            <select id="installation" name="installation">
                <?php foreach ($installations as $i): ?>
                    <option value="<?= (int) $i->getId() ?>"<?= $i->getId() === $protocol['installationId'] ? ' selected' : '' ?>><?= htmlspecialchars($i->getClientName() . ', ' . $i->getAddress()) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline">Wczytaj dane instalacji</button>
        </form>
        <div class="split">
            <form class="card panel-form" method="post" action="/protocols" aria-label="Dane protokołu">
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                <input type="hidden" name="installation" value="<?= (int) $protocol['installationId'] ?>">
                <div class="field"><label for="client">Klient</label>
                    <input id="client" name="client" type="text" value="<?= htmlspecialchars($protocol['client']) ?>" readonly></div>
                <div class="field"><label for="type">Rodzaj instalacji</label>
                    <input id="type" name="type" type="text" value="<?= htmlspecialchars($protocol['type']) ?>" readonly></div>
                <div class="field"><label for="date">Data wykonania</label>
                    <input id="date" name="date" type="text" value="<?= htmlspecialchars($protocol['date']) ?>"></div>
                <div class="field"><label for="devices">Zamontowane urządzenia</label>
                    <textarea id="devices" name="devices" rows="3"><?= htmlspecialchars(implode("\n", array_map(fn ($d) => $d[0] . ', ' . $d[1], $protocol['devices']))) ?></textarea></div>
                <div class="field"><label for="description">Opis wykonanych prac</label>
                    <textarea id="description" name="description" rows="4"><?= htmlspecialchars($protocol['description']) ?></textarea></div>
                <button type="submit" class="btn btn-block">Zapisz protokół</button>
            </form>
            <section class="paper" aria-label="Podgląd protokołu">
                <header>
                    <div><strong class="eyebrow">Firma instalacyjna</strong><p>ul. Przykładowa 1, 30-000 Kraków</p></div>
                    <p class="doc-meta">Nr: <strong><?= htmlspecialchars($protocol['number']) ?></strong><br>Data: <?= htmlspecialchars($protocol['date']) ?></p>
                </header>
                <h2>Protokół wykonania prac – <?= htmlspecialchars(mb_strtolower($protocol['type'])) ?></h2>
                <div class="two">
                    <div><strong>Klient</strong><br><?= htmlspecialchars($protocol['client']) ?><br><?= htmlspecialchars($protocol['address']) ?></div>
                    <div><strong>Wykonawca</strong><br><?= htmlspecialchars($protocol['technician']) ?></div>
                </div>
                <table>
                    <thead><tr><th scope="col">Lp.</th><th scope="col">Urządzenie</th><th scope="col">Ilość</th></tr></thead>
                    <tbody>
                        <?php foreach ($protocol['devices'] as $i => [$name, $qty]): ?>
                            <tr><td><?= $i + 1 ?></td><td><?= htmlspecialchars($name) ?></td><td><?= htmlspecialchars($qty) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div><strong>Zakres wykonanych prac</strong><p><?= htmlspecialchars($protocol['description']) ?></p></div>
                <div class="signatures"><div>Podpis wykonawcy</div><div>Podpis klienta</div></div>
            </section>
        </div>
    </main>
</div>
<?php require __DIR__ . '/partials/foot.html.php'; ?>
