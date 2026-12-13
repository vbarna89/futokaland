<?php
require 'functions.php';
require 'db.php';

$azonosito = filter_input(INPUT_GET, 'azonosito', FILTER_VALIDATE_INT);
$lekerdezes = $adatbazis->prepare('SELECT * FROM utanfutok WHERE azonosito = ? AND aktiv = 1');
$lekerdezes->execute([$azonosito ?: 0]);
$utanfuto = $lekerdezes->fetch(PDO::FETCH_ASSOC);
if (!$utanfuto) {
    http_response_code(404);
    exit('Az utánfutó nem található.');
}

$uzenet = $_SESSION['uzenet_foglalas'] ?? '';
unset($_SESSION['uzenet_foglalas']);
$hibak = [];
$nev = '';
$email = '';
$telefon = '';
$kezdes = '';
$vege = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
    $nev = trim($_POST['nev'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefon = trim($_POST['telefonszam'] ?? '');
    $kezdes = $_POST['kezdo_datum'] ?? '';
    $vege = $_POST['zaro_datum'] ?? '';

    if ($nev === '' || mb_strlen($nev) > 100) {
        $hibak[] = 'Add meg a nevedet (legfeljebb 100 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200) {
        $hibak[] = 'Adj meg egy érvényes e-mail-címet.';
    }
    if ($telefon === '' || mb_strlen($telefon) > 30) {
        $hibak[] = 'Add meg a telefonszámodat (legfeljebb 30 karakter).';
    }
    if (!ervenyesFoglalasiDatumok($kezdes, $vege, date('Y-m-d'))) {
        $hibak[] = 'Adj meg érvényes dátumokat. A kezdés nem lehet a múltban.';
    }

    if (!$hibak) {
        // A jóváhagyás is zárolja ezt a sort, így nem változik közben az elérhetőség.
        $adatbazis->beginTransaction();
        try {
            $zarolas = $adatbazis->prepare('SELECT aktiv FROM utanfutok WITH (UPDLOCK, HOLDLOCK) WHERE azonosito = ?');
            $zarolas->execute([$azonosito]);
            $aktiv = $zarolas->fetchColumn();
            $zarolas->closeCursor();
            $utkozes = $adatbazis->prepare("SELECT COUNT(*) FROM foglalasok WHERE utanfuto_id = ? AND allapot = 'jovahagyva' AND kezdo_datum <= ? AND zaro_datum >= ?");
            $utkozes->execute([$azonosito, $vege, $kezdes]);
            if (!$aktiv || $utkozes->fetchColumn() > 0) {
                $hibak[] = 'Az utánfutó már nem érhető el a választott időszakban.';
            } else {
                $beszuras = $adatbazis->prepare("INSERT INTO foglalasok (utanfuto_id, ugyfel_nev, email, telefonszam, kezdo_datum, zaro_datum, allapot) VALUES (?, ?, ?, ?, ?, ?, 'fuggoben')");
                $beszuras->execute([$azonosito, $nev, $email, $telefon, $kezdes, $vege]);
                $uzenet = 'A foglalási kérelmedet elküldtük. Az adminisztrátor jóváhagyására vár.';
                $nev = $email = $telefon = $kezdes = $vege = '';
            }
            $adatbazis->commit();
            if ($uzenet !== '') {
                $_SESSION['uzenet_foglalas'] = $uzenet;
                go('trailer.php?azonosito=' . $azonosito);
            }
        } catch (Throwable $hiba) {
            $adatbazis->rollBack();
            throw $hiba;
        }
    }
}

$foglalt = $adatbazis->prepare("SELECT kezdo_datum, zaro_datum FROM foglalasok WHERE utanfuto_id = ? AND allapot = 'jovahagyva' AND zaro_datum >= CAST(GETDATE() AS date) ORDER BY kezdo_datum");
$foglalt->execute([$azonosito]);
$foglaltIdoszakok = $foglalt->fetchAll(PDO::FETCH_ASSOC);
$oldalCim = $utanfuto['nev'];
require 'header.php';
?>
<a href="index.php">← Vissza az utánfutókhoz</a>
<div class="details">
    <section>
        <?php $kepUt = kepEleresiUt($utanfuto['kep_fajlnev']); ?>
        <?php if (is_string($kepUt)): ?>
            <img class="trailer-photo large" src="<?= h($kepUt) ?>" alt="<?= h($utanfuto['nev']) ?>">
        <?php elseif ($kepUt === false): ?>
            <p class="error">A kép nem érhető el.</p>
        <?php else: ?>
            <div class="trailer-picture large" aria-hidden="true">🚚</div>
        <?php endif; ?>
        <h1><?= h($utanfuto['nev']) ?></h1>
        <p><?= h($utanfuto['leiras']) ?></p>
        <p>Méret (hossz × szélesség × magasság): <?= h(meretSzoveg($utanfuto)) ?></p>
        <p>Teherbírás: <?= h($utanfuto['teherbiras']) ?> kg</p>
        <p class="price"><?= number_format((int) $utanfuto['napi_ar'], 0, ',', ' ') ?> Ft / nap</p>
        <h2>Foglalt időszakok</h2>
        <?php if (!$foglaltIdoszakok): ?>
            <p>Jelenleg nincs jóváhagyott foglalás.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($foglaltIdoszakok as $datumok): ?>
                    <li><?= h($datumok['kezdo_datum']) ?> – <?= h($datumok['zaro_datum']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="form-box">
        <h2>Foglalási kérelem</h2>
        <p>A foglalás az adminisztrátor jóváhagyása után válik véglegessé. A kezdő és a záró nap is foglaltnak számít.</p>
        <p><strong>Fizetés:</strong> a teljes bérleti díj és a 20 000 Ft kaució készpénzzel fizetendő az átvétel helyszínén. Korábbi előleg és online fizetés nincs.</p>
        <p>Lemondás legalább 24 órával az egyeztetett átvétel előtt díjmentes; később egy napi bérleti díj fizetendő. Részletek: <a href="berlesi-feltetelek.php">Bérlési feltételek</a>.</p>
        <?php if ($uzenet): ?><p class="success"><?= h($uzenet) ?></p><?php endif; ?>
        <?php foreach ($hibak as $hiba): ?><p class="error"><?= h($hiba) ?></p><?php endforeach; ?>
        <form method="post" class="booking-form">
            <input type="hidden" name="token" value="<?= h(token()) ?>">
            <label>Név <input name="nev" maxlength="100" required value="<?= h($nev) ?>"></label>
            <label>E-mail <input type="email" name="email" maxlength="200" required value="<?= h($email) ?>"></label>
            <label>Telefonszám <input type="tel" name="telefonszam" maxlength="30" required value="<?= h($telefon) ?>"></label>
            <label>Kezdő dátum <input type="date" name="kezdo_datum" min="<?= date('Y-m-d') ?>" required value="<?= h($kezdes) ?>"></label>
            <label>Záró dátum <input type="date" name="zaro_datum" min="<?= date('Y-m-d') ?>" required value="<?= h($vege) ?>"></label>
            <button type="submit">Kérelem elküldése</button>
        </form>
    </section>
</div>
<?php require 'footer.php'; ?>
