<?php
use App\Core\Auth;
use App\Core\Url;
$usuarioActual = Auth::usuarioActual();
$config = require __DIR__ . '/../../config/config.php';

$rutaActual = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$esActivo = function (string $ruta) use ($rutaActual): bool {
    $destino = Url::to($ruta);
    return $rutaActual === $destino || strpos($rutaActual, $destino . '/') === 0;
};
$ico = [
    'panel'   => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>',
    'socios'  => '<circle cx="9" cy="7" r="4"/><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'bancos'  => '<path d="M3 21h18M5 21V10M9 21V10M15 21V10M19 21V10M12 3L3 9h18z"/>',
    'cajas'   => '<path d="M3 7h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M3 7l2-3h12v3"/><circle cx="16.5" cy="14" r="1.2"/>',
    'mov'     => '<path d="M7 7h13M16 3l4 4-4 4M17 17H4M8 13l-4 4 4 4"/>',
    'fechas'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'docs'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8M8 9h2"/>',
    'hist'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'recibo'  => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
    'users'   => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'cat'     => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.2"/>',
    'fest'    => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
    'plant'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'config'  => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
    'salir'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
];
$enlace = function (string $ruta, string $texto, string $icono) use ($esActivo, $ico): string {
    $actual = $esActivo($ruta) ? ' aria-current="page"' : '';
    return '<a href="' . Url::to($ruta) . '"' . $actual . '><svg viewBox="0 0 24 24" aria-hidden="true">'
        . $ico[$icono] . '</svg><span>' . $texto . '</span></a>';
};
$nombreApp = htmlspecialchars($config['app']['nombre']);
$v = '?v=' . (@filemtime(__DIR__ . '/../../../public/css/app.css') ?: 1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0F1E5C">
    <title><?= $nombreApp ?></title>
    <link rel="icon" type="image/png" href="<?= Url::to('/img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= Url::to('/img/apple-touch-icon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;600;700;800&family=Frank+Ruhl+Libre:wght@500;700&display=swap">
    <link rel="stylesheet" href="<?= Url::to('/css/app.css') . $v ?>">
</head>
<body>
<div class="app" id="app">
<?php if ($usuarioActual): ?>
    <div class="barra-movil">
        <img src="<?= Url::to('/img/logo.png') ?>" alt="">
        <strong>Comunidad Israelita de Ceuta</strong>
        <button type="button" id="abrir-menu" aria-label="Abrir menú">☰</button>
    </div>
    <aside class="lateral" id="lateral">
        <div class="marca">
            <div class="logo-tile"><img src="<?= Url::to('/img/logo.png') ?>" alt="Logotipo de la Comunidad Israelita de Ceuta"></div>
            <div><strong><?= $nombreApp ?></strong></div>
            <span>Gestión interna</span>
        </div>
        <nav class="menu" aria-label="Menú principal">
            <?= $enlace('/dashboard', 'Panel', 'panel') ?>
            <div class="grupo">Comunidad</div>
            <?= $enlace('/socios', 'Socios', 'socios') ?>
            <?= $enlace('/aniversarios', 'Najalot / Hilulot', 'fechas') ?>
            <?php if (in_array($usuarioActual['rol_nombre'], ['administrador', 'secretaria'], true)): ?><?= $enlace('/shabat', 'Shabbat', 'fest') ?><?php endif; ?>
            <?= $enlace('/documentos', 'Documentos', 'docs') ?>
            <?php if (in_array($usuarioActual['rol_nombre'], ['administrador', 'tesorero', 'secretaria'], true)): ?><?= $enlace('/subvenciones', 'Subvenciones', 'docs') ?><?php endif; ?>
            <div class="grupo">Tesorería</div>
            <?= $enlace('/bancos', 'Bancos', 'bancos') ?>
            <?= $enlace('/cajas', 'Cajas', 'cajas') ?>
            <?= $enlace('/recibos', 'Recibos', 'recibo') ?>
            <?= $enlace('/vencimientos', 'Vencimientos', 'fechas') ?>
            <?php if (in_array($usuarioActual['rol_nombre'], ['administrador', 'tesorero'], true)): ?><?= $enlace('/remesas', 'Remesas SEPA', 'mov') ?><?php endif; ?>
            <?php if (in_array($usuarioActual['rol_nombre'], ['administrador', 'tesorero', 'secretaria'], true)): ?><?= $enlace('/certificados', 'Certificados', 'docs') ?><?php endif; ?>
            <?= $enlace('/movimientos', 'Movimientos', 'mov') ?>
            <?php if ($usuarioActual['rol_nombre'] === 'administrador'): ?>
                <div class="grupo">Administración</div>
                <?= $enlace('/usuarios', 'Usuarios', 'users') ?>
                <?= $enlace('/auditoria', 'Historial', 'hist') ?>
                <?= $enlace('/mantenimiento', 'Actualizar BD', 'hist') ?>
                <?= $enlace('/categorias', 'Categorías', 'cat') ?>
                <?= $enlace('/conceptos-recibo', 'Conceptos de recibo', 'cat') ?>
                <?= $enlace('/festividades', 'Festividades', 'fest') ?>
                <?= $enlace('/plantillas', 'Plantillas', 'plant') ?>
                <?= $enlace('/config-comunidad', 'Config. hebreo', 'config') ?>
            <?php endif; ?>
        </nav>
        <div class="usuario-caja">
            <a class="quien" href="<?= Url::to('/mi-cuenta') ?>" title="Mi cuenta: cambiar contraseña" style="text-decoration:none;color:inherit;">
                <div class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($usuarioActual['nombre'], 0, 1))) ?></div>
                <div><b><?= htmlspecialchars($usuarioActual['nombre']) ?></b><small><?= htmlspecialchars($usuarioActual['rol_nombre']) ?></small></div>
            </a>
            <a class="salir" href="<?= Url::to('/logout') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ico['salir'] ?></svg>Salir</a>
        </div>
    </aside>
<?php endif; ?>
    <div class="contenido">
        <main>
            <?php require $rutaVista; ?>
        </main>
    </div>
</div>
<script>
// Las tablas se envuelven para poder desplazarse en pantallas pequeñas
document.querySelectorAll('main table').forEach(function (t) {
    if (t.parentElement.classList.contains('tabla-scroll')) return;
    var w = document.createElement('div'); w.className = 'tabla-scroll';
    t.parentNode.insertBefore(w, t); w.appendChild(t);
});
var app = document.getElementById('app'), abrir = document.getElementById('abrir-menu');
if (abrir) {
    abrir.addEventListener('click', function () { app.classList.toggle('abierto'); });
    document.getElementById('lateral').addEventListener('click', function (e) {
        if (e.target.closest('a')) app.classList.remove('abierto');
    });
    document.addEventListener('click', function (e) {
        if (app.classList.contains('abierto') && !e.target.closest('#lateral') && !e.target.closest('#abrir-menu')) app.classList.remove('abierto');
    });
}
</script>
</body>
</html>
