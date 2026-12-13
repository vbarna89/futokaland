<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Ez a fájl csak parancssorból futtatható.');
}
require __DIR__ . '/db.php';

$felhasznalonev = getenv('FUTOKALAND_ADMIN_USER');
$jelszo = getenv('FUTOKALAND_ADMIN_PASSWORD');
if (!$felhasznalonev || mb_strlen($felhasznalonev) > 100 || !$jelszo || strlen($jelszo) < 12) {
    fwrite(STDERR, "Add meg a FUTOKALAND_ADMIN_USER és FUTOKALAND_ADMIN_PASSWORD környezeti változókat. A jelszó legalább 12 karakter legyen.\n");
    exit(1);
}
$lekerdezes = $adatbazis->prepare('INSERT INTO adminok (felhasznalonev, jelszo_hash) VALUES (?, ?)');
$lekerdezes->execute([$felhasznalonev, password_hash($jelszo, PASSWORD_DEFAULT)]);
echo "Az admin felhasználó elkészült.\n";
