-- Meglévő Futokaland adatbázishoz. A korábbi utánfutók kép nélkül maradnak.
IF COL_LENGTH('dbo.utanfutok', 'kep_fajlnev') IS NULL
    ALTER TABLE dbo.utanfutok ADD kep_fajlnev VARCHAR(64) NULL;
