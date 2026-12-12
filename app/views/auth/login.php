<?php
use App\Core\Url;
$config = require __DIR__ . '/../../config/config.php';
$v = '?v=' . (@filemtime(__DIR__ . '/../../../public/css/app.css') ?: 1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0F1E5C">
    <title>Acceso - <?= htmlspecialchars($config['app']['nombre']) ?></title>
    <link rel="icon" type="image/png" href="<?= Url::to('/img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= Url::to('/img/apple-touch-icon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;600;700;800&family=Frank+Ruhl+Libre:wght@500;700&display=swap">
    <link rel="stylesheet" href="<?= Url::to('/css/app.css') . $v ?>">
</head>
<body class="login">
    <div>
        <div class="login-caja">
            <img class="logo" src="<?= Url::to('/img/logo.png') ?>" alt="Logotipo de la Comunidad Israelita de Ceuta">
            <h1><?= htmlspecialchars($config['app']['nombre']) ?></h1>
            <p class="sub">Acceso a la gestión interna</p>

            <?php if (!empty($error)): ?>
                <div class="alerta-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= Url::to('/login') ?>">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autofocus autocomplete="username">

                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">

                <button type="submit" class="btn">Entrar</button>
            </form>
        </div>
        <p class="login-pie">Zona privada · Solo personal autorizado</p>
    </div>
</body>
</html>
