<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('A tesztek csak parancssorból futtathatók.');
}

require __DIR__ . '/../functions.php';

$tesztekSzama = 0;
$hibakSzama = 0;

function ellenoriz($nev, $tenyleges, $vart)
{
    global $tesztekSzama, $hibakSzama;
    $tesztekSzama++;
    if ($tenyleges !== $vart) {
        $hibakSzama++;
        echo "HIBA: $nev. Várt: " . var_export($vart, true) . ', kapott: ' . var_export($tenyleges, true) . PHP_EOL;
    }
}

$ma = '2026-04-15';
ellenoriz('Azonos kezdő és záró nap', ervenyesFoglalasiDatumok('2026-04-15', '2026-04-15', $ma), true);
ellenoriz('Többnapos foglalás', ervenyesFoglalasiDatumok('2026-04-16', '2026-04-20', $ma), true);
ellenoriz('Múltbeli kezdő nap', ervenyesFoglalasiDatumok('2026-04-14', '2026-04-20', $ma), false);
ellenoriz('Kezdés előtti záró nap', ervenyesFoglalasiDatumok('2026-04-20', '2026-04-19', $ma), false);
ellenoriz('Nem létező dátum', ervenyesFoglalasiDatumok('2027-02-29', '2027-03-01', $ma), false);
ellenoriz('Érvényes szökőnap', ervenyesFoglalasiDatumok('2028-02-29', '2028-02-29', $ma), true);
ellenoriz('Hibás dátumformátum', ervenyesFoglalasiDatumok('2026-4-16', '2026-04-20', $ma), false);

ellenoriz('Legkisebb megengedett szám', ervenyesSzam('1'), true);
ellenoriz('Legnagyobb megengedett szám', ervenyesSzam('10000000'), true);
ellenoriz('Nulla', ervenyesSzam('0'), false);
ellenoriz('Negatív szám', ervenyesSzam('-1'), false);
ellenoriz('Túl nagy szám', ervenyesSzam('10000001'), false);
ellenoriz('Tört szám', ervenyesSzam('1.5'), false);
ellenoriz('Üres szám', ervenyesSzam(''), false);

ellenoriz('Méret megjelenítése', meretSzoveg(['hossz_cm' => 200, 'szelesseg_cm' => 120, 'magassag_cm' => 40]), '200 × 120 × 40 cm');
ellenoriz('Hiányzó méret', meretSzoveg(['hossz_cm' => 200, 'szelesseg_cm' => null, 'magassag_cm' => 40]), 'Nincs megadva');

ellenoriz('JPEG kép', kepKiterjesztes([3, 3, IMAGETYPE_JPEG], 'image/jpeg'), 'jpg');
ellenoriz('PNG kép', kepKiterjesztes([3, 3, IMAGETYPE_PNG], 'image/png'), 'png');
ellenoriz('WebP kép', kepKiterjesztes([3, 3, IMAGETYPE_WEBP], 'image/webp'), 'webp');
ellenoriz('Eltérő képtípus és MIME', kepKiterjesztes([3, 3, IMAGETYPE_PNG], 'image/jpeg'), null);
ellenoriz('Nem támogatott kép', kepKiterjesztes([3, 3, IMAGETYPE_GIF], 'image/gif'), null);
ellenoriz('Nem kép', kepKiterjesztes(false, 'text/plain'), null);

echo "$tesztekSzama tesztből $hibakSzama hibás." . PHP_EOL;
exit($hibakSzama > 0 ? 1 : 0);
