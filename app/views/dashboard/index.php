<?php use App\Core\Url; ?>
<h1>Panel principal</h1>
<p>Bienvenido/a, <strong><?= htmlspecialchars($usuario['nombre']) ?></strong>.</p>

<ul>
    <li><a href="<?= Url::to('/socios') ?>">Gestión de socios</a></li>
    <li><a href="<?= Url::to('/bancos') ?>">Gestión de bancos</a></li>
    <li><a href="<?= Url::to('/cajas') ?>">Gestión de cajas</a></li>
    <li><a href="<?= Url::to('/movimientos') ?>">Movimientos (entradas/salidas)</a></li>
    <li><a href="<?= Url::to('/aniversarios') ?>">Najalot / Hilulot</a></li>
</ul>

<p style="color:#777; font-size: 13px;">
    (Próximos módulos a añadir aquí: bancos y cajas, movimientos, informes,
    calendario hebreo, memoria anual.)
</p>
