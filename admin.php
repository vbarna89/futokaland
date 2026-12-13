<?php
require 'functions.php';
requireAdmin();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
    $foglalasId = filter_input(INPUT_POST, 'foglalas_id', FILTER_VALIDATE_INT);
    $muvelet = $_POST['muvelet'] ?? '';
    if (!$foglalasId || !in_array($muvelet, ['jovahagyas', 'elutasitas'], true)) {
        http_response_code(400);
        exit('Érvénytelen kérés.');
    }

    $kereses = $adatbazis->prepare('SELECT utanfuto_id FROM foglalasok WHERE azonosito = ?');
    $kereses->execute([$foglalasId]);
    $utanfutoId = $kereses->fetchColumn();
    $kereses->closeCursor();
    if (!$utanfutoId) {
        $_SESSION['uzenet'] = 'A foglalás nem található.';
        go('admin.php');
    }

    $adatbazis->beginTransaction();
    try {
        $zarolas = $adatbazis->prepare('SELECT aktiv FROM utanfutok WITH (UPDLOCK, HOLDLOCK) WHERE azonosito = ?');
        $zarolas->execute([$utanfutoId]);
        $aktiv = $zarolas->fetchColumn();
        $zarolas->closeCursor();
        $kereses = $adatbazis->prepare('SELECT * FROM foglalasok WHERE azonosito = ?');
        $kereses->execute([$foglalasId]);
        $foglalas = $kereses->fetch(PDO::FETCH_ASSOC);
        $kereses->closeCursor();

        if (!$foglalas || $foglalas['allapot'] !== 'fuggoben') {
            $_SESSION['uzenet'] = 'Ez a kérelem már nem vár elbírálásra.';
        } elseif ($muvelet === 'elutasitas') {
            $frissites = $adatbazis->prepare("UPDATE foglalasok SET allapot = 'elutasitva' WHERE azonosito = ?");
            $frissites->execute([$foglalasId]);
            $_SESSION['uzenet'] = 'A kérelmet elutasítottad.';
        } elseif (!$aktiv || $foglalas['kezdo_datum'] < date('Y-m-d')) {
            $_SESSION['uzenet'] = 'Az utánfutó nem aktív, vagy a foglalás kezdete már elmúlt.';
        } else {
            $utkozes = $adatbazis->prepare("SELECT COUNT(*) FROM foglalasok WHERE utanfuto_id = ? AND allapot = 'jovahagyva' AND kezdo_datum <= ? AND zaro_datum >= ?");
            $utkozes->execute([$utanfutoId, $foglalas['zaro_datum'], $foglalas['kezdo_datum']]);
            if ($utkozes->fetchColumn() > 0) {
                $_SESSION['uzenet'] = 'A foglalás ütközik egy már jóváhagyott foglalással.';
            } else {
                $frissites = $adatbazis->prepare("UPDATE foglalasok SET allapot = 'jovahagyva' WHERE azonosito = ?");
                $frissites->execute([$foglalasId]);
                $_SESSION['uzenet'] = 'A foglalást jóváhagytad.';
            }
        }
        $adatbazis->commit();
    } catch (Throwable $hiba) {
        $adatbazis->rollBack();
        throw $hiba;
    }
    go('admin.php');
}

$uzenet = $_SESSION['uzenet'] ?? '';
unset($_SESSION['uzenet']);
$utanfutok = $adatbazis->query('SELECT * FROM utanfutok ORDER BY nev')->fetchAll(PDO::FETCH_ASSOC);
$foglalasok = $adatbazis->query("SELECT b.*, t.nev AS utanfuto_nev FROM foglalasok b JOIN utanfutok t ON t.azonosito = b.utanfuto_id ORDER BY CASE WHEN b.allapot = 'fuggoben' THEN 0 ELSE 1 END, b.azonosito DESC")->fetchAll(PDO::FETCH_ASSOC);
$allapotok = ['fuggoben' => 'Elbírálásra vár', 'jovahagyva' => 'Jóváhagyva', 'elutasitva' => 'Elutasítva'];
$oldalCim = 'Admin';
require 'header.php';
?>
<h1>Adminisztráció</h1>
<?php if ($uzenet): ?><p class="notice"><?= h($uzenet) ?></p><?php endif; ?>
<h2>Utánfutók</h2>
<p><a class="button" href="edit-trailer.php">Új utánfutó</a></p>
<div class="table-wrap">
    <table>
        <thead><tr><th>Név</th><th>Ár / nap</th><th>Teherbírás</th><th>Méret (hossz × szélesség × magasság)</th><th>Állapot</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($utanfutok as $utanfuto): ?>
            <tr>
                <td><?= h($utanfuto['nev']) ?></td>
                <td><?= number_format((int) $utanfuto['napi_ar'], 0, ',', ' ') ?> Ft</td>
                <td><?= h($utanfuto['teherbiras']) ?> kg</td>
                <td><?= h(meretSzoveg($utanfuto)) ?></td>
                <td><?= $utanfuto['aktiv'] ? 'Aktív' : 'Inaktív' ?></td>
                <td><a href="edit-trailer.php?azonosito=<?= (int) $utanfuto['azonosito'] ?>">Szerkesztés</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<h2>Foglalások</h2>
<?php if (!$foglalasok): ?><p>Még nincs foglalás.</p><?php endif; ?>
<?php foreach ($foglalasok as $foglalas): ?>
    <article class="booking">
        <h3><?= h($foglalas['utanfuto_nev']) ?> – <?= h($allapotok[$foglalas['allapot']]) ?></h3>
        <p><?= h($foglalas['kezdo_datum']) ?> – <?= h($foglalas['zaro_datum']) ?></p>
        <p><?= h($foglalas['ugyfel_nev']) ?> | <?= h($foglalas['email']) ?> | <?= h($foglalas['telefonszam']) ?></p>
        <?php if ($foglalas['allapot'] === 'fuggoben'): ?>
            <form method="post" class="actions">
                <input type="hidden" name="token" value="<?= h(token()) ?>">
                <input type="hidden" name="foglalas_id" value="<?= (int) $foglalas['azonosito'] ?>">
                <button name="muvelet" value="jovahagyas">Jóváhagyás</button>
                <button class="secondary" name="muvelet" value="elutasitas">Elutasítás</button>
            </form>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
<?php require 'footer.php'; ?>
