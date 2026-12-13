-- Meglévő Futokaland adatbázishoz. A saját utánfutók méretei üresen maradnak.
SET XACT_ABORT ON;
BEGIN TRY
    BEGIN TRANSACTION;

    IF COL_LENGTH('dbo.utanfutok', 'hossz_cm') IS NULL
        ALTER TABLE dbo.utanfutok ADD hossz_cm INT NULL CONSTRAINT CK_utanfutok_hossz CHECK (hossz_cm BETWEEN 1 AND 10000000);
    IF COL_LENGTH('dbo.utanfutok', 'szelesseg_cm') IS NULL
        ALTER TABLE dbo.utanfutok ADD szelesseg_cm INT NULL CONSTRAINT CK_utanfutok_szelesseg CHECK (szelesseg_cm BETWEEN 1 AND 10000000);
    IF COL_LENGTH('dbo.utanfutok', 'magassag_cm') IS NULL
        ALTER TABLE dbo.utanfutok ADD magassag_cm INT NULL CONSTRAINT CK_utanfutok_magassag CHECK (magassag_cm BETWEEN 1 AND 10000000);

    -- Csak az eredeti minták kapnak példaértékeket, ha még nincs méretük.
    EXEC sp_executesql N'
        UPDATE dbo.utanfutok
        SET hossz_cm = CASE nev WHEN N''Kis utánfutó'' THEN 200 WHEN N''Nagy utánfutó'' THEN 300 ELSE 250 END,
            szelesseg_cm = CASE nev WHEN N''Kis utánfutó'' THEN 120 WHEN N''Nagy utánfutó'' THEN 150 ELSE 130 END,
            magassag_cm = CASE nev WHEN N''Motoros utánfutó'' THEN 50 ELSE 40 END
        WHERE hossz_cm IS NULL AND szelesseg_cm IS NULL AND magassag_cm IS NULL
          AND ((nev = N''Kis utánfutó'' AND leiras = N''Kisebb szállításokhoz és ház körüli munkákhoz.'')
            OR (nev = N''Nagy utánfutó'' AND leiras = N''Költözéshez és nagyobb rakományokhoz.'')
            OR (nev = N''Motoros utánfutó'' AND leiras = N''Motorkerékpárok szállításához.''))';

    COMMIT TRANSACTION;
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
