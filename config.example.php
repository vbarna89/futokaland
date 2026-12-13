<?php

// Másold config.php néven, és add meg a helyi SQL Server beállításait.
return [
    'szerver' => 'localhost,1433',
    'adatbazis' => 'Futokaland',
    'felhasznalonev' => 'sa',
    'jelszo' => '',
    // Csak saját, önaláírt tanúsítványú helyi szerverhez.
    'tanusitvany_elfogadas' => true,
];
