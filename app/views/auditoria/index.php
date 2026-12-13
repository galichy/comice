<?php
use App\Controllers\AuditoriaController;
use App\Core\Url;

$hay = array_filter($filtros, fn($v) => $v !== '' && $v !== null);
$qs = fn(array $c = []) => http_build_query(array_filter(array_merge($filtros, $c), fn($v) => $v !== '' && $v !== null));
$colores = ['crear' => 'ok', 'modificar' => '', 'eliminar' => 'mal', 'baja' => 'mal', 'cobrar' => 'ok', 'estado' => 'aviso', 'acceso' => 'neutra', 'exportar' => 'neutra'];
?>
<h1>Historial de cambios</h1>
<p>Registro de quién hizo qué y cuándo. Es de solo lectura: ninguna pantalla permite modificarlo ni borrarlo.</p>

<form method="GET" action="<?= Url::to('/auditoria') ?>">
    <label>Buscar <input type="search" name="q" value="<?= htmlspecialchars($filtros['q']) ?>" placeholder="Socio, recibo, concepto…" style="min-width:220px"></label>
    <label>Dato
        <select name="entidad"><option value="">Todos</option>
            <?php foreach (AuditoriaController::ENTIDADES as $k => $t): ?><option value="<?= $k ?>" <?= $filtros['entidad'] === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
        </select></label>
    <label>Usuario
        <select name="usuario"><option value="">Todos</option>
            <?php foreach ($usuarios as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (string) $filtros['usuario'] === (string) $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $u['nombre']) ?></option><?php endforeach; ?>
        </select></label>
    <label>Desde <input type="date" name="desde" value="<?= htmlspecialchars($filtros['desde']) ?>"></label>
    <label>Hasta <input type="date" name="hasta" value="<?= htmlspecialchars($filtros['hasta']) ?>"></label>
    <button type="submit" class="btn">Filtrar</button>
    <?php if ($hay): ?><a href="<?= Url::to('/auditoria') ?>">Limpiar</a><?php endif; ?>
</form>

<p class="nota"><?= $total ?> registro<?= $total === 1 ? '' : 's' ?><?= $hay ? ' con estos filtros' : '' ?> ·
    <a href="<?= Url::to('/auditoria/csv') . ($qs() ? '?' . $qs() : '') ?>">Descargar CSV (Excel)</a></p>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Dato</th><th>Detalle</th></tr></thead>
    <tbody>
    <?php if (!$filas): ?><tr><td colspan="5" class="vacio">No hay registros<?= $hay ? ' con estos filtros' : ' todavía' ?>.</td></tr><?php endif; ?>
    <?php foreach ($filas as $r): $det = $r['detalle'] ? json_decode($r['detalle'], true) : null; ?>
        <tr>
            <td style="white-space:nowrap"><?= date('d/m/Y H:i', strtotime($r['fecha'])) ?></td>
            <td><?= htmlspecialchars((string) ($r['usuario_nombre'] ?? '— (sin identificar)')) ?></td>
            <td><span class="etiqueta <?= $colores[$r['accion']] ?? '' ?>"><?= htmlspecialchars($r['accion']) ?></span></td>
            <td><?= htmlspecialchars(AuditoriaController::ENTIDADES[$r['entidad']] ?? $r['entidad']) ?><?= $r['entidad_id'] ? ' <small class="nota">#' . (int) $r['entidad_id'] . '</small>' : '' ?></td>
            <td><?= htmlspecialchars($r['resumen']) ?>
                <?php if ($det && (!empty($det['antes']) || !empty($det['despues']))): ?>
                    <details><summary class="nota">Ver valores</summary>
                        <table><thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead><tbody>
                        <?php foreach (array_unique(array_merge(array_keys($det['antes'] ?? []), array_keys($det['despues'] ?? []))) as $c): ?>
                            <tr><td><?= htmlspecialchars((string) $c) ?></td>
                                <td><?= htmlspecialchars((string) (($det['antes'][$c] ?? '') === '' ? '—' : $det['antes'][$c])) ?></td>
                                <td><?= htmlspecialchars((string) (($det['despues'][$c] ?? '') === '' ? '—' : $det['despues'][$c])) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table>
                    </details>
                <?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if ($paginas > 1): ?>
    <div class="paginacion">
        <?php foreach (array_unique(array_filter([1, $pagina - 1, $pagina, $pagina + 1, $paginas], fn($p) => $p >= 1 && $p <= $paginas)) as $p): ?>
            <?php if ($p === $pagina): ?><span class="actual"><?= $p ?></span><?php else: ?><a href="<?= Url::to('/auditoria') . '?' . $qs(['pagina' => $p]) ?>"><?= $p ?></a><?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
