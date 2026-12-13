# FutóKaland

Egyszerű, magyar nyelvű iskolai utánfutó-kölcsönző projekt PHP-val és Microsoft SQL Serverrel.

## Ezen a Macen

Az alkalmazás és a `Futokaland` adatbázis már be van állítva. Az admin felhasználó neve `admin`; a kezdeti jelszó a csak a felhasználó által olvasható `~/Library/Application Support/Futokaland/admin-login.txt` fájlban található. A fájlt ne oszd meg; a jelszó biztonságos elmentése után törölhető.

Az adatbázis jelszava a projekten kívüli `~/Library/Application Support/Futokaland/sql-config.php` fájlban van. A helyi `config.php` ezt tölti be. A további adatbázis- és admin-létrehozási lépések csak új telepítéshez szükségesek.

## Szükséges eszközök

- PHP 8.1 vagy újabb, `pdo_sqlsrv`, `mbstring` és `fileinfo` kiterjesztéssel.
- Elérhető Microsoft SQL Server és egy adatbáziskezelő, például Azure Data Studio vagy `sqlcmd`.
- Az SQL Server eléréséhez megfelelő felhasználó és jelszó.

A Kestrel önmagában nem futtat PHP-t. Helyi fejlesztéshez használható a PHP beépített webszervere. A Microsoft SQL Server PHP-driverének telepítése a PHP-verziótól és a macOS-környezettől függ; a szükséges lépéseket a [Microsoft telepítési útmutatója](https://learn.microsoft.com/en-us/sql/connect/php/installation-tutorial-linux-mac) ismerteti. Ellenőrzés: `php -m` (a listában szerepeljen a `pdo_sqlsrv`, az `mbstring` és a `fileinfo`).

## Adatbázis

1. Hozz létre egy új, üres `Futokaland` adatbázist SQL Serveren:

   ```sql
   CREATE DATABASE Futokaland;
   ```

2. Válaszd ki a `Futokaland` adatbázist az adatbáziskezelőben, és futtasd a `database.sql` teljes tartalmát. A fájl táblákat és három minta utánfutót hoz létre. Új, üres adatbázishoz készült; nem kell újra lefuttatni.
3. Másold a `config.example.php` fájlt `config.php` néven, majd add meg a helyi SQL Server címét, adatbázisát, felhasználónevét és jelszavát. A `config.php` helyi fájl, ne oszd meg és ne töltsd fel.
4. A `tanusitvany_elfogadas` értéke csak saját, megbízható helyi SQL Servernél legyen `true`. Más környezetben állítsd `false` értékre, és használj megbízható tanúsítványt.

Meglévő adatbázis frissítéséhez a `database.sql` helyett futtasd a `meretek-frissites.sql` és a `kepek-frissites.sql` fájlt. A saját utánfutók hiányzó méretei üresen maradnak, az admin felületen adhatók meg. Az eredeti minta utánfutók méretei csak példák, nem valódi mérések.

## Admin felhasználó

Az admin felhasználót csak parancssorból lehet létrehozni, miután az adatbázist és a konfigurációt beállítottad. macOS terminálban:

```bash
export FUTOKALAND_ADMIN_USER=admin
read -rs "FUTOKALAND_ADMIN_PASSWORD?Admin jelszó (legalább 12 karakter): "
export FUTOKALAND_ADMIN_PASSWORD
php setup-admin.php
unset FUTOKALAND_ADMIN_USER FUTOKALAND_ADMIN_PASSWORD
```

Ez a példa a macOS alapértelmezett `zsh` parancsértelmezőjéhez készült. A jelszó nem jelenik meg gépelés közben; az adatbázisba csak a hash kerül. A felhasználónévnek egyedinek kell lennie.

## Indítás

A projekt mappájában:

```bash
php -S 127.0.0.1:8000
```

Nyisd meg a `http://127.0.0.1:8000` címet. Ha a port foglalt, válassz másikat.

## Egységtesztek

A projekt mappájában futtasd: `php tests/unit.php`. A tesztek a foglalási dátumokat, a számokat, a méretek megjelenítését és a képtípusokat ellenőrzik. Nem szükséges hozzájuk adatbázis, és nem módosítanak adatokat.

## Használat

- A látogató kiválaszt egy utánfutót, és regisztráció nélkül foglalási kérelmet küld.
- A kezdő és a záró nap egyaránt foglalt nap. A már jóváhagyott foglalások láthatók az utánfutó adatlapján.
- Több kérelem is várhat ugyanarra az időszakra, de az admin csak az ütközés nélküli kérelmet hagyhatja jóvá.
- Az admin belépés után felvehet, módosíthat vagy inaktiválhat utánfutókat, és jóváhagyhatja vagy elutasíthatja a kérelmeket.
- Az utánfutók hosszát, szélességét és magasságát centiméterben lehet megadni.
- Az admin képet is feltölthet vagy lecserélhet az utánfutóknál (JPG, PNG vagy WebP, legfeljebb 2 MB). A képek az `uploads` mappába kerülnek; erről is készíts biztonsági másolatot. A lecserélt fájlok a mappában maradnak.
- A teljes bérleti díjat és a 20 000 Ft kauciót az átvétel helyszínén, készpénzben kell kifizetni. A lemondás legalább 24 órával az egyeztetett átvétel előtt díjmentes; később egy napi díj fizetendő. A feltételek iskolai minták.
- Nincs online fizetés, online lemondás vagy automatikus e-mail-küldés. Az admin a megadott elérhetőségeken tudja értesíteni az ügyfelet; a díjak és a kaució kezelése nem automatizált.
- Az impresszum iskolai mintaként kitöltendő helyőrzőket tartalmaz. Valós használat előtt meg kell adni és ellenőrizni kell az üzemeltető és a tárhelyszolgáltató adatait.

Ez egy helyi iskolai bemutató, nem éles üzemre kész szolgáltatás. Nyilvános használat előtt további üzemeltetési, adatvédelmi és biztonsági intézkedések szükségesek.
