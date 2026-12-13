# FutóKaland

Egyszerű, magyar nyelvű iskolai utánfutó-kölcsönző projekt PHP-val és Microsoft SQL Serverrel.

## Ezen a Macen

Az alkalmazás és a `Futokaland` adatbázis már be van állítva. Az admin felhasználó neve `admin`; a kezdeti jelszó a csak a felhasználó által olvasható `~/Library/Application Support/Futokaland/admin-login.txt` fájlban található. A fájlt ne oszd meg; a jelszó biztonságos elmentése után törölhető.

Az adatbázis jelszava a projekten kívüli `~/Library/Application Support/Futokaland/sql-config.php` fájlban van. A helyi `config.php` ezt tölti be. A további adatbázis- és admin-létrehozási lépések csak új telepítéshez szükségesek.

Ez a beállítás csak ezen a Macen érvényes; Windowsra új helyi konfiguráció szükséges.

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

Ez a példa a macOS alapértelmezett `zsh` parancsértelmezőjéhez készült. A jelszó nem jelenik meg gépelés közben; az adatbázisba csak a hash kerül. A felhasználónévnek egyedinek kell lennie. Windowsos parancsok alább találhatók.

## Telepítés Windows rendszeren

1. Telepíts Microsoft SQL Servert (például SQL Server Express) és egy adatbáziskezelőt, például SQL Server Management Studiót (SSMS). Meglévő szerver is használható.
2. Telepíts egy, a Microsoft SQL Server PHP-driverével kompatibilis [Windowsos PHP-verziót](https://windows.php.net/download/) (például PHP 8.4-et), és add hozzá a PHP mappáját a `PATH` környezeti változóhoz. Telepítsd a PHP-verzióhoz és architektúrához szükséges Visual C++ Redistributable csomagot is.
3. Telepítsd a [Microsoft ODBC Driver for SQL Server](https://learn.microsoft.com/en-us/sql/connect/odbc/download-odbc-driver-for-sql-server) drivert, majd a PHP-verzióhoz illő `pdo_sqlsrv` kiterjesztést a [Microsoft Windowsos telepítési útmutatója](https://learn.microsoft.com/en-us/sql/connect/php/windows-install) alapján. Kézi telepítésnél a megfelelő DLL-t a PHP `ext` mappájába kell másolni, és a pontos fájlnevét engedélyezni a `php.ini` fájlban. A meghajtónak a PHP verziójával, architektúrájával és TS/NTS módjával is egyeznie kell.
4. Nyiss új PowerShell-ablakot, és ellenőrizd a PHP beállításait:

   ```powershell
   php --version
   php --ini
   php -i | Select-String -Pattern "Thread Safety|Architecture|extension_dir"
   php --ri pdo_sqlsrv
   php -m | Select-String -Pattern "pdo_sqlsrv|mbstring|fileinfo"
   ```

   A listában mindhárom kiterjesztésnek szerepelnie kell. Ha a `php --ini` nem mutat betöltött konfigurációt, a PHP mappájában másold a `php.ini-development` fájlt `php.ini` néven. Engedélyezd benne a szükséges kiterjesztéseket; a `pdo_sqlsrv` pontos bejegyzése a telepítési módtól függ. Módosítás után indítsd újra a PHP-folyamatot.
5. SSMS-ben csatlakozz az SQL Serverhez. Új telepítéshez futtasd a `CREATE DATABASE Futokaland;` parancsot, válaszd ki a létrehozott adatbázist, majd futtasd benne a `database.sql` fájlt. Meglévő adatbázist ne hozz létre újra, és ne futtasd újra rajta a teljes `database.sql` fájlt.
6. Az alkalmazás SQL Server-hitelesítést használ. Ha ez még nincs engedélyezve, SSMS-ben a szerver tulajdonságainál, a **Security** lapon válaszd a vegyes hitelesítést, majd indítsd újra az SQL Servert. A **Security > Logins > New Login** menüben hozz létre egy SQL Server-hitelesítésű alkalmazásfelhasználót; a **User Mapping** lapon rendeld a `Futokaland` adatbázishoz a `db_datareader` és `db_datawriter` szerepkörrel. Meglévő, megfelelő jogosultságú SQL-felhasználó is használható.
7. A projekt mappájában másold a `config.example.php` fájlt `config.php` néven. Állítsd be benne a `szerver`, `adatbazis`, `felhasznalonev` és `jelszo` értékét. Például TCP-kapcsolathoz a szerver lehet `localhost,1433`; az SQL Server Express példányneve és portja a saját telepítéstől függ. Ellenőrizd, hogy a TCP/IP és szükség esetén az SQL Server Browser engedélyezett-e. A jelszót ne töltsd fel GitHubra.
8. Az adatbázis és a `config.php` beállítása után a projekt mappájában hozz létre egy adminisztrátort PowerShellben:

   ```powershell
   $env:FUTOKALAND_ADMIN_USER = "admin"
   $biztonsagosJelszo = Read-Host "Admin jelszó (legalább 12 karakter)" -AsSecureString
   $env:FUTOKALAND_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new("", $biztonsagosJelszo).Password
   php setup-admin.php
   Remove-Item Env:\FUTOKALAND_ADMIN_USER, Env:\FUTOKALAND_ADMIN_PASSWORD
   Remove-Variable biztonsagosJelszo
   ```

   A jelszó gépelés közben nem látható, és az adatbázisba csak a hash kerül. Az adminisztrátort nem kell újra létrehozni, ha már létezik.
9. A projekt mappájából indítsd el az alkalmazást, majd nyisd meg a böngészőben:

   ```powershell
   php -S 127.0.0.1:8000
   ```

   Cím: `http://127.0.0.1:8000`. Az egységtesztek futtatása egy másik PowerShell-ablakban: `php tests/unit.php`.

Ha a PHP `could not find driver` hibát jelez, ellenőrizd a `php --ini` és a `php --ri pdo_sqlsrv` kimenetét. Kapcsolódási hiba esetén ellenőrizd a szerver címét, a bejelentkezést, az adatbázis-jogosultságokat és a tanúsítványbeállítást. A `tanusitvany_elfogadas = true` csak saját, megbízható helyi szerver önaláírt tanúsítványához használható.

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
