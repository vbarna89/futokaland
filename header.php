<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($oldalCim ?? 'FutóKaland') ?> | FutóKaland</title>
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
</head>
<body>
<header>
    <nav class="navigation">
        <a class="brand" href="index.php">FutóKaland</a>
        <div>
            <a href="index.php">Utánfutók</a>
            <?php if (!empty($_SESSION['admin_azonosito'])): ?>
                <a href="admin.php">Admin</a>
                <form class="inline" method="post" action="logout.php">
                    <input type="hidden" name="token" value="<?= h(token()) ?>">
                    <button class="link-button" type="submit">Kilépés</button>
                </form>
            <?php else: ?>
                <a href="login.php">Admin belépés</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main class="container">
