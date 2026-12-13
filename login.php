<?php
require 'functions.php';
require 'db.php';

if (!empty($_SESSION['admin_azonosito'])) {
    go('admin.php');
}
$hiba = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
    $felhasznalonev = trim($_POST['felhasznalonev'] ?? '');
    $jelszo = $_POST['jelszo'] ?? '';
    $lekerdezes = $adatbazis->prepare('SELECT azonosito, jelszo_hash FROM adminok WHERE felhasznalonev = ?');
    $lekerdezes->execute([$felhasznalonev]);
    $admin = $lekerdezes->fetch(PDO::FETCH_ASSOC);
    if ($admin && password_verify($jelszo, $admin['jelszo_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_azonosito'] = $admin['azonosito'];
        go('admin.php');
    }
    $hiba = 'Hibás felhasználónév vagy jelszó.';
}
$oldalCim = 'Admin belépés';
require 'header.php';
?>
<section class="form-box narrow">
    <h1>Admin belépés</h1>
    <?php if ($hiba): ?><p class="error"><?= h($hiba) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="token" value="<?= h(token()) ?>">
        <label>Felhasználónév <input name="felhasznalonev" required autocomplete="username"></label>
        <label>Jelszó <input type="password" name="jelszo" required autocomplete="current-password"></label>
        <button type="submit">Belépés</button>
    </form>
</section>
<?php require 'footer.php'; ?>
