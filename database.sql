-- Új, üres Futokaland adatbázisban futtasd. Táblákat és mintaadatokat hoz létre.
-- Nem töröl meglévő adatokat.
CREATE TABLE utanfutok (
    azonosito INT IDENTITY(1,1) PRIMARY KEY,
    nev NVARCHAR(100) NOT NULL,
    leiras NVARCHAR(1000) NOT NULL,
    teherbiras INT NOT NULL CHECK (teherbiras > 0),
    hossz_cm INT NULL CONSTRAINT CK_utanfutok_hossz CHECK (hossz_cm BETWEEN 1 AND 10000000),
    szelesseg_cm INT NULL CONSTRAINT CK_utanfutok_szelesseg CHECK (szelesseg_cm BETWEEN 1 AND 10000000),
    magassag_cm INT NULL CONSTRAINT CK_utanfutok_magassag CHECK (magassag_cm BETWEEN 1 AND 10000000),
    kep_fajlnev VARCHAR(64) NULL,
    napi_ar INT NOT NULL CHECK (napi_ar > 0),
    aktiv BIT NOT NULL DEFAULT 1
);

CREATE TABLE adminok (
    azonosito INT IDENTITY(1,1) PRIMARY KEY,
    felhasznalonev NVARCHAR(100) NOT NULL UNIQUE,
    jelszo_hash VARCHAR(255) NOT NULL
);

CREATE TABLE foglalasok (
    azonosito INT IDENTITY(1,1) PRIMARY KEY,
    utanfuto_id INT NOT NULL REFERENCES utanfutok(azonosito),
    ugyfel_nev NVARCHAR(100) NOT NULL,
    email VARCHAR(200) NOT NULL,
    telefonszam NVARCHAR(30) NOT NULL,
    kezdo_datum DATE NOT NULL,
    zaro_datum DATE NOT NULL,
    allapot VARCHAR(20) NOT NULL CHECK (allapot IN ('fuggoben', 'jovahagyva', 'elutasitva')),
    letrehozva DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CHECK (zaro_datum >= kezdo_datum)
);

CREATE INDEX IX_foglalasok_elerhetoseg ON foglalasok (utanfuto_id, allapot, kezdo_datum, zaro_datum);

-- A méretek példák, nem valódi utánfutók adatai.
INSERT INTO utanfutok (nev, leiras, teherbiras, hossz_cm, szelesseg_cm, magassag_cm, napi_ar) VALUES
    (N'Kis utánfutó', N'Kisebb szállításokhoz és ház körüli munkákhoz.', 500, 200, 120, 40, 6000),
    (N'Nagy utánfutó', N'Költözéshez és nagyobb rakományokhoz.', 750, 300, 150, 40, 9000),
    (N'Motoros utánfutó', N'Motorkerékpárok szállításához.', 600, 250, 130, 50, 8000);
