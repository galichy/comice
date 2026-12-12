<?php
use App\Core\Url;
$config = require __DIR__ . '/../../config/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso - <?= htmlspecialchars($config['app']['nombre']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; background: #1f3b57; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .caja-login { background: #fff; padding: 32px; border-radius: 8px; width: 320px; }
        .caja-login h1 { font-size: 18px; margin-bottom: 20px; text-align: center; }
        .caja-login label { display: block; margin-top: 12px; font-weight: bold; }
        .caja-login input { width: 100%; padding: 8px; box-sizing: border-box; margin-top: 4px; }
        .caja-login button { width: 100%; margin-top: 20px; padding: 10px; background: #1f3b57; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .alerta-error { background: #fde2e2; border: 1px solid #a33; padding: 10px; border-radius: 4px; margin-bottom: 12px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="caja-login">
        <h1><?= htmlspecialchars($config['app']['nombre']) ?></h1>

        <?php if (!empty($error)): ?>
            <div class="alerta-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= Url::to('/login') ?>">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autofocus>

            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>
