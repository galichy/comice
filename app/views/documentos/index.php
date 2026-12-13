<?php
use App\Core\Auth;
use App\Core\Url;
use App\Models\Documento;
use App\Services\DocumentoService;

$rol = Auth::usuarioActual()['rol_nombre'] ?? '';
$puedeSubir = in_array($rol, ['administrador', 'secretaria', 'tesorero'], true);
$puedeBorrar = in_array($rol, ['administrador', 'secretaria'], true);
$filas = $resultado['filas'];
$hayFiltros = array_filter($filtros, fn($v) => $v !== '' && $v !== null);

// Enlaces de paginación y de año que conservan los demás filtros
$enlace = function (array $cambios) use ($filtros): string {
    $q = array_filter(array_merge($filtros, $cambios), fn($v) => $v !== '' && $v !== null);
    return Url::to('/documentos') . ($q ? '?' . http_build_query($q) : '');
};
$avisos = [
    'subido'    => ['ok', 'Documento archivado correctamente.'],
    'editado'   => ['ok', 'Cambios guardados.'],
    'eliminado' => ['ok', 'Documento eliminado del repositorio.'],
    'duplicado' => ['aviso', 'Documento archivado. Atención: ya existía un archivo idéntico con la referencia ' . htmlspecialchars($refAviso) . '.'],
];
?>
<h1>Documentos</h1>
<p>Repositorio de documentos escaneados de la comunidad, archivados por año.</p>

<?php if (isset($avisos[$aviso])): ?>
    <div class="<?= $avisos[$aviso][0] === 'ok' ? 'alerta-ok' : 'alerta-error' ?>"><?= $avisos[$aviso][1] ?></div>
<?php endif; ?>

<?php if ($puedeSubir): ?>
    <p><a href="<?= Url::to('/documentos/crear') ?>" class="btn">+ Subir documento</a></p>
<?php endif; ?>

<form method="GET" action="<?= Url::to('/documentos') ?>">
    <label>Buscar
        <input type="search" name="q" value="<?= htmlspecialchars($filtros['q']) ?>" placeholder="Referencia, título, descripción, etiquetas…" style="min-width:260px;">
    </label>
    <label>Año
        <select name="anio">
            <option value="">Todos</option>
            <?php foreach ($anios as $a): ?>
                <option value="<?= $a['anio'] ?>" <?= (string) $filtros['anio'] === (string) $a['anio'] ? 'selected' : '' ?>><?= $a['anio'] ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Tipo
        <select name="tipo">
            <option value="">Todos</option>
            <?php foreach (Documento::TIPOS as $k => $t): ?>
                <option value="<?= $k ?>" <?= $filtros['tipo'] === $k ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Documento desde <input type="date" name="desde" value="<?= htmlspecialchars($filtros['desde']) ?>"></label>
    <label>hasta <input type="date" name="hasta" value="<?= htmlspecialchars($filtros['hasta']) ?>"></label>
    <label>Subido por
        <select name="usuario_id">
            <option value="">Cualquiera</option>
            <?php foreach ($usuarios as $u): ?>
                <option value="<?= $u['id'] ?>" <?= (string) $filtros['usuario_id'] === (string) $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" class="btn">Buscar</button>
    <?php if ($hayFiltros): ?><a href="<?= Url::to('/documentos') ?>">Limpiar</a><?php endif; ?>
</form>

<?php if ($anios): ?>
    <div class="chips-anio" aria-label="Años del repositorio">
        <a href="<?= $enlace(['anio' => '', 'pagina' => '']) ?>" class="<?= $filtros['anio'] === '' ? 'activo' : '' ?>">Todos</a>
        <?php foreach ($anios as $a): ?>
            <a href="<?= $enlace(['anio' => $a['anio'], 'pagina' => '']) ?>" class="<?= (string) $filtros['anio'] === (string) $a['anio'] ? 'activo' : '' ?>"><?= $a['anio'] ?><small><?= $a['n'] ?></small></a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p class="nota"><?= $resultado['total'] ?> documento<?= $resultado['total'] === 1 ? '' : 's' ?><?= $hayFiltros ? ' con estos filtros' : '' ?>.</p>

<table>
    <thead>
        <tr>
            <th>Referencia</th>
            <th>Documento</th>
            <th>Tipo</th>
            <th>Fecha doc.</th>
            <th>Subido</th>
            <th>Archivo</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!$filas): ?>
            <tr><td colspan="7">No hay documentos<?= $hayFiltros ? ' que coincidan con la búsqueda' : ' archivados todavía' ?>.</td></tr>
        <?php endif; ?>
        <?php foreach ($filas as $d): ?>
            <tr class="resultado-doc">
                <td class="ref"><?= htmlspecialchars($d['referencia']) ?><br><small class="nota"><?= (int) $d['anio'] ?></small></td>
                <td>
                    <strong><?= htmlspecialchars($d['titulo']) ?></strong>
                    <?php if ($d['confidencial']): ?><span class="etiqueta mal" title="No visible para el rol consulta">Confidencial</span><?php endif; ?>
                    <?php if (!empty($d['descripcion'])): ?>
                        <div class="desc"><?= htmlspecialchars(mb_strimwidth($d['descripcion'], 0, 160, '…')) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($d['etiquetas'])): ?>
                        <div class="desc">🏷 <?= htmlspecialchars($d['etiquetas']) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars(Documento::TIPOS[$d['tipo']] ?? $d['tipo']) ?></td>
                <td><?= $d['fecha_documento'] ? date('d/m/Y', strtotime($d['fecha_documento'])) : '—' ?></td>
                <td><?= date('d/m/Y', strtotime($d['fecha_subida'])) ?><br><small class="nota"><?= htmlspecialchars($d['usuario_nombre']) ?></small></td>
                <td><?= $d['paginas'] ? (int) $d['paginas'] . ' pág.<br>' : '' ?><small class="nota"><?= DocumentoService::bytes((int) $d['tamano_bytes']) ?> · <?= htmlspecialchars($d['formato_origen'] ?? '') ?></small></td>
                <td style="white-space:nowrap;">
                    <a href="<?= Url::to('/documentos/ver/' . $d['id']) ?>" target="_blank">Ver</a>
                    &nbsp;|&nbsp; <a href="<?= Url::to('/documentos/ver/' . $d['id'] . '?descargar=1') ?>">Descargar</a>
                    <?php if ($puedeSubir): ?>&nbsp;|&nbsp; <a href="<?= Url::to('/documentos/editar/' . $d['id']) ?>">Editar</a><?php endif; ?>
                    <?php if ($puedeBorrar): ?>
                        &nbsp;|&nbsp; <a href="<?= Url::to('/documentos/eliminar/' . $d['id']) ?>"
                           onclick="return confirm('¿Eliminar este documento del repositorio?')">Eliminar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if ($resultado['paginas'] > 1): ?>
    <div class="paginacion">
        <?php for ($p = 1; $p <= $resultado['paginas']; $p++): ?>
            <?php if ($p === $pagina): ?><span class="actual"><?= $p ?></span>
            <?php else: ?><a href="<?= $enlace(['pagina' => $p]) ?>"><?= $p ?></a><?php endif; ?>
        <?php endfor; ?>
    </div>
<?php endif; ?>
