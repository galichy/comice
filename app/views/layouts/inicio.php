<?php
use App\Core\Auth;
use App\Core\Url;
$usuarioActual = Auth::usuarioActual();
$config = require __DIR__ . '/../../config/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($config['app']['nombre']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f4f4f4; color: #222; }
        header { background: #1f3b57; color: #fff; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; }
        header nav a { color: #fff; margin-right: 16px; text-decoration: none; }
        header nav a:hover { text-decoration: underline; }
        main { padding: 24px; max-width: 1100px; margin: 0 auto; }
        table { border-collapse: collapse; width: 100%; background: #fff; }
        th, td { border: 1px solid #ddd; padding: 8px 12px; text-align: left; }
        th { background: #eee; }
        .btn { display: inline-block; padding: 6px 14px; background: #1f3b57; color: #fff; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; }
        .btn-danger { background: #a33; }
        .alerta-error { background: #fde2e2; border: 1px solid #a33; padding: 10px; border-radius: 4px; margin-bottom: 16px; }
        form.formulario label { display: block; margin-top: 12px; font-weight: bold; }
        form.formulario input, form.formulario select, form.formulario textarea { width: 100%; padding: 6px; box-sizing: border-box; }
    </style>
</head>
<body>
<header>
    <strong><?= htmlspecialchars($config['app']['nombre']) ?></strong>
    <?php if ($usuarioActual): ?>
        <nav>
            <a href="<?= Url::to('/dashboard') ?>">Panel</a>
            <a href="<?= Url::to('/socios') ?>">Socios</a>
            <a href="<?= Url::to('/bancos') ?>">Bancos</a>
            <a href="<?= Url::to('/cajas') ?>">Cajas</a>
            <a href="<?= Url::to('/movimientos') ?>">Movimientos</a>
            <a href="<?= Url::to('/aniversarios') ?>">Najalot/Hilulot</a>
            <?php if ($usuarioActual['rol_nombre'] === 'administrador'): ?>
                <a href="<?= Url::to('/categorias') ?>">Categorías</a>
                <a href="<?= Url::to('/festividades') ?>">Festividades</a>
                <a href="<?= Url::to('/plantillas') ?>">Plantillas</a>
                <a href="<?= Url::to('/config-comunidad') ?>">Config. hebreo</a>
            <?php endif; ?>
            <span>| <?= htmlspecialchars($usuarioActual['nombre']) ?> (<?= htmlspecialchars($usuarioActual['rol_nombre']) ?>)</span>
            <a href="<?= Url::to('/logout') ?>">Salir</a>
        </nav>
    <?php endif; ?>
</header>
<main>
    <?php require $rutaVista; ?>
</main>
</body>
</html>
