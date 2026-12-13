<?php

if (!file_exists(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('Hiányzik a config.php. A beállításhoz olvasd el a README fájlt.');
}

$beallitas = require __DIR__ . '/config.php';

try {
    $kapcsolatSzoveg = 'sqlsrv:Server=' . $beallitas['szerver']
        . ';Database=' . $beallitas['adatbazis']
        . ';Encrypt=yes;TrustServerCertificate=' . ($beallitas['tanusitvany_elfogadas'] ? 'yes' : 'no');
    $adatbazis = new PDO($kapcsolatSzoveg, $beallitas['felhasznalonev'], $beallitas['jelszo'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $hiba) {
    error_log('Adatbázis-kapcsolat: ' . $hiba->getMessage());
    http_response_code(500);
    exit('Nem sikerült kapcsolódni az adatbázishoz. Ellenőrizd a beállításokat és a szervernaplót.');
}
