<?php
require 'functions.php';
require 'db.php';

$utanfutok = $adatbazis->query('SELECT azonosito, nev, leiras, napi_ar, teherbiras, hossz_cm, szelesseg_cm, magassag_cm, kep_fajlnev FROM utanfutok WHERE aktiv = 1 ORDER BY nev')->fetchAll(PDO::FETCH_ASSOC);
$oldalCim = 'Utánfutók';
require 'header.php';
?>
<section class="hero">
    <h1>Indulhat a FutóKaland!</h1>
    <p>Válaszd ki a megfelelő utánfutót, és küldd el a foglalási kérelmedet.</p>
    <p>Fizetés kizárólag készpénzzel, az átvétel helyszínén.</p>
    <a class="button" href="#trailers">Utánfutók megtekintése</a>
</section>
<h2 id="trailers">Bérelhető utánfutók</h2>
<?php if (!$utanfutok): ?>
    <p>Jelenleg nincs elérhető utánfutó.</p>
<?php endif; ?>
<div class="cards">
    <?php foreach ($utanfutok as $utanfuto): ?>
        <article class="card">
            <?php $kepUt = kepEleresiUt($utanfuto['kep_fajlnev']); ?>
            <?php if (is_string($kepUt)): ?>
                <img class="trailer-photo" src="<?= h($kepUt) ?>" alt="<?= h($utanfuto['nev']) ?>">
            <?php elseif ($kepUt === false): ?>
                <p class="error">A kép nem érhető el.</p>
            <?php else: ?>
                <div class="trailer-picture" aria-hidden="true">🚚</div>
            <?php endif; ?>
            <h3><?= h($utanfuto['nev']) ?></h3>
            <p><?= h($utanfuto['leiras']) ?></p>
            <p>Méret (hossz × szélesség × magasság): <?= h(meretSzoveg($utanfuto)) ?></p>
            <p>Teherbírás: <?= h($utanfuto['teherbiras']) ?> kg</p>
            <p class="price"><?= number_format((int) $utanfuto['napi_ar'], 0, ',', ' ') ?> Ft / nap</p>
            <a class="button" href="trailer.php?azonosito=<?= (int) $utanfuto['azonosito'] ?>">Részletek és foglalás</a>
        </article>
    <?php endforeach; ?>
</div>
<?php require 'footer.php'; ?>
