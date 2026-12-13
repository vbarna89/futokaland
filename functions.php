<?php

session_start();

function h($ertek)
{
    return htmlspecialchars((string) $ertek, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function kepEleresiUt($fajlnev)
{
    if (!$fajlnev) {
        return null;
    }
    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $fajlnev) || !is_file(__DIR__ . '/uploads/' . $fajlnev)) {
        error_log('Az utánfutó képe nem érhető el.');
        return false;
    }
    return 'uploads/' . $fajlnev;
}

function meretSzoveg($utanfuto)
{
    if ($utanfuto['hossz_cm'] === null || $utanfuto['szelesseg_cm'] === null || $utanfuto['magassag_cm'] === null) {
        return 'Nincs megadva';
    }
    return $utanfuto['hossz_cm'] . ' × ' . $utanfuto['szelesseg_cm'] . ' × ' . $utanfuto['magassag_cm'] . ' cm';
}

function ervenyesSzam($ertek)
{
    return filter_var($ertek, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000000]]) !== false;
}

function kepKiterjesztes($kepadatok, $mime)
{
    $megengedett = [
        IMAGETYPE_JPEG => ['image/jpeg', 'jpg'],
        IMAGETYPE_PNG => ['image/png', 'png'],
        IMAGETYPE_WEBP => ['image/webp', 'webp'],
    ];
    if (!$kepadatok || !isset($megengedett[$kepadatok[2]]) || $mime !== $megengedett[$kepadatok[2]][0]) {
        return null;
    }
    return $megengedett[$kepadatok[2]][1];
}

function token()
{
    if (empty($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token'];
}

function checkToken()
{
    if (!isset($_POST['token']) || !hash_equals(token(), $_POST['token'])) {
        http_response_code(403);
        exit('Érvénytelen kérés. Frissítsd az oldalt és próbáld újra.');
    }
}

function requireAdmin()
{
    if (empty($_SESSION['admin_azonosito'])) {
        header('Location: login.php');
        exit;
    }
}

function validDate($ertek)
{
    $datum = DateTime::createFromFormat('!Y-m-d', $ertek);
    return $datum && $datum->format('Y-m-d') === $ertek;
}

function ervenyesFoglalasiDatumok($kezdes, $vege, $maiDatum)
{
    return validDate($kezdes) && validDate($vege) && $kezdes >= $maiDatum && $vege >= $kezdes;
}

function go($cim)
{
    header('Location: ' . $cim);
    exit;
}
