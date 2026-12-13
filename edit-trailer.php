<?php
require 'functions.php';
requireAdmin();
require 'db.php';

$azonosito = filter_input(INPUT_GET, 'azonosito', FILTER_VALIDATE_INT);
$utanfuto = ['nev' => '', 'leiras' => '', 'teherbiras' => '', 'hossz_cm' => '', 'szelesseg_cm' => '', 'magassag_cm' => '', 'napi_ar' => '', 'aktiv' => 1, 'kep_fajlnev' => null];
if ($azonosito) {
    $lekerdezes = $adatbazis->prepare('SELECT * FROM utanfutok WHERE azonosito = ?');
    $lekerdezes->execute([$azonosito]);
    $utanfuto = $lekerdezes->fetch(PDO::FETCH_ASSOC);
    if (!$utanfuto) {
        http_response_code(404);
        exit('Az utánfutó nem található.');
    }
}
$hibak = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        http_response_code(413);
        exit('A feltöltött adatok túl nagyok. A kép legfeljebb 2 MB lehet.');
    }
    checkToken();
    $regiKep = $utanfuto['kep_fajlnev'];
    $utanfuto = [
        'nev' => trim($_POST['nev'] ?? ''),
        'leiras' => trim($_POST['leiras'] ?? ''),
        'teherbiras' => $_POST['teherbiras'] ?? '',
        'hossz_cm' => $_POST['hossz_cm'] ?? '',
        'szelesseg_cm' => $_POST['szelesseg_cm'] ?? '',
        'magassag_cm' => $_POST['magassag_cm'] ?? '',
        'napi_ar' => $_POST['napi_ar'] ?? '',
        'aktiv' => isset($_POST['aktiv']) ? 1 : 0,
        'kep_fajlnev' => $regiKep,
    ];
    if ($utanfuto['nev'] === '' || mb_strlen($utanfuto['nev']) > 100) {
        $hibak[] = 'A név kötelező, legfeljebb 100 karakter lehet.';
    }
    if ($utanfuto['leiras'] === '' || mb_strlen($utanfuto['leiras']) > 1000) {
        $hibak[] = 'A leírás kötelező, legfeljebb 1000 karakter lehet.';
    }
    foreach (['teherbiras' => 'Teherbírás', 'hossz_cm' => 'Hossz', 'szelesseg_cm' => 'Szélesség', 'magassag_cm' => 'Magasság', 'napi_ar' => 'Napi ár'] as $mezo => $felirat) {
        if (!ervenyesSzam($utanfuto[$mezo])) {
            $hibak[] = $felirat . ': adj meg egy 1 és 10 000 000 közötti egész számot.';
        }
    }
    $kep = $_FILES['kep'] ?? null;
    $kiterjesztes = null;
    if ($kep !== null && (!is_array($kep) || !isset($kep['error']) || !is_int($kep['error']))) {
        $hibak[] = 'Érvénytelen képfeltöltés.';
    } elseif ($kep !== null && $kep['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($kep['error'] === UPLOAD_ERR_INI_SIZE || $kep['error'] === UPLOAD_ERR_FORM_SIZE || ($kep['size'] ?? 0) > 2 * 1024 * 1024) {
            $hibak[] = 'A kép legfeljebb 2 MB lehet.';
        } elseif ($kep['error'] !== UPLOAD_ERR_OK || !isset($kep['tmp_name']) || !is_string($kep['tmp_name']) || !is_uploaded_file($kep['tmp_name'])) {
            $hibak[] = 'Nem sikerült feltölteni a képet. Próbáld újra.';
        } else {
            $kepadatok = @getimagesize($kep['tmp_name']);
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($kep['tmp_name']);
            $kiterjesztes = kepKiterjesztes($kepadatok, $mime);
            if ($kiterjesztes === null) {
                $hibak[] = 'Csak JPG, PNG vagy WebP kép tölthető fel.';
            }
        }
    }
    if (!$hibak) {
        $ujKepNev = null;
        if ($kiterjesztes !== null) {
            $mappa = __DIR__ . '/uploads';
            if (!is_dir($mappa) && !mkdir($mappa, 0755) && !is_dir($mappa)) {
                $hibak[] = 'Nem sikerült létrehozni a képek mappáját.';
            } else {
                $ujKepNev = bin2hex(random_bytes(16)) . '.' . $kiterjesztes;
                if (!move_uploaded_file($kep['tmp_name'], $mappa . '/' . $ujKepNev)) {
                    $ujKepNev = null;
                    $hibak[] = 'Nem sikerült elmenteni a képet.';
                }
            }
        }
    }
    if (!$hibak) {
        $ertekek = [$utanfuto['nev'], $utanfuto['leiras'], $utanfuto['teherbiras'], $utanfuto['hossz_cm'], $utanfuto['szelesseg_cm'], $utanfuto['magassag_cm'], $utanfuto['napi_ar'], $utanfuto['aktiv'], $ujKepNev];
        if ($azonosito) {
            $ertekek[] = $azonosito;
            $sql = 'UPDATE utanfutok SET nev = ?, leiras = ?, teherbiras = ?, hossz_cm = ?, szelesseg_cm = ?, magassag_cm = ?, napi_ar = ?, aktiv = ?, kep_fajlnev = COALESCE(?, kep_fajlnev) WHERE azonosito = ?';
        } else {
            $sql = 'INSERT INTO utanfutok (nev, leiras, teherbiras, hossz_cm, szelesseg_cm, magassag_cm, napi_ar, aktiv, kep_fajlnev) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
        }
        try {
            $lekerdezes = $adatbazis->prepare($sql);
            $lekerdezes->execute($ertekek);
        } catch (Throwable $hiba) {
            if ($ujKepNev !== null && !unlink(__DIR__ . '/uploads/' . $ujKepNev)) {
                error_log('Nem sikerült törölni a sikertelen mentéshez feltöltött képet.');
            }
            throw $hiba;
        }
        $_SESSION['uzenet'] = 'Az utánfutót elmentetted.';
        go('admin.php');
    }
}
$oldalCim = $azonosito ? 'Utánfutó szerkesztése' : 'Új utánfutó';
require 'header.php';
?>
<section class="form-box narrow">
    <h1><?= h($oldalCim) ?></h1>
    <?php foreach ($hibak as $hiba): ?><p class="error"><?= h($hiba) ?></p><?php endforeach; ?>
    <?php $kepUt = kepEleresiUt($utanfuto['kep_fajlnev']); ?>
    <?php if ($kepUt === false): ?><p class="error">A korábban feltöltött kép nem érhető el.</p><?php endif; ?>
    <?php if (is_string($kepUt)): ?><img class="trailer-photo" src="<?= h($kepUt) ?>" alt="<?= h($utanfuto['nev']) ?>"><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="token" value="<?= h(token()) ?>">
        <label>Név <input name="nev" maxlength="100" required value="<?= h($utanfuto['nev']) ?>"></label>
        <label>Leírás <textarea name="leiras" maxlength="1000" required><?= h($utanfuto['leiras']) ?></textarea></label>
        <label>Teherbírás (kg) <input type="number" name="teherbiras" min="1" max="10000000" required value="<?= h($utanfuto['teherbiras']) ?>"></label>
        <label>Hossz (cm) <input type="number" name="hossz_cm" min="1" max="10000000" required value="<?= h($utanfuto['hossz_cm']) ?>"></label>
        <label>Szélesség (cm) <input type="number" name="szelesseg_cm" min="1" max="10000000" required value="<?= h($utanfuto['szelesseg_cm']) ?>"></label>
        <label>Magasság (cm) <input type="number" name="magassag_cm" min="1" max="10000000" required value="<?= h($utanfuto['magassag_cm']) ?>"></label>
        <label>Napi ár (Ft) <input type="number" name="napi_ar" min="1" max="10000000" required value="<?= h($utanfuto['napi_ar']) ?>"></label>
        <label>Kép (JPG, PNG vagy WebP, legfeljebb 2 MB) <input type="file" name="kep" accept="image/jpeg,image/png,image/webp"></label>
        <label class="checkbox"><input type="checkbox" name="aktiv" <?= $utanfuto['aktiv'] ? 'checked' : '' ?>> Aktív, megjelenik az oldalon</label>
        <button type="submit">Mentés</button>
        <a href="admin.php">Mégse</a>
    </form>
</section>
<?php require 'footer.php'; ?>
