<?php
// Campos comunes del gasto. Variables: $datos, $partidas, $archivoObligatorio
$imp = fn($v) => is_float($v) || (is_numeric($v) && !is_string($v)) ? number_format((float) $v, 2, ',', '') : (string) $v;
?>
<label>Título de la partida
    <input type="text" name="partida" list="lista-partidas" maxlength="200" required value="<?= htmlspecialchars((string) ($datos['partida'] ?? '')) ?>" placeholder="Escribe o elige una partida ya usada">
</label>
<datalist id="lista-partidas"><?php foreach ($partidas as $p): ?><option value="<?= htmlspecialchars($p) ?>"><?php endforeach; ?></datalist>
<label>Explicación
    <textarea name="explicacion" rows="3" maxlength="2000" placeholder="Qué se pagó y por qué"><?= htmlspecialchars((string) ($datos['explicacion'] ?? '')) ?></textarea>
</label>
<label>Fecha del gasto <input type="date" name="fecha_gasto" required value="<?= htmlspecialchars((string) ($datos['fecha_gasto'] ?? '')) ?>"></label>
<label>Importe del gasto (€) <input type="text" name="importe_gasto" inputmode="decimal" required size="12" value="<?= htmlspecialchars($imp($datos['importe_gasto'] ?? '')) ?>"></label>
<label>Importe subvencionable (€) <input type="text" name="importe_subvencionable" inputmode="decimal" required size="12" value="<?= htmlspecialchars($imp($datos['importe_subvencionable'] ?? '')) ?>"></label>
<label>Justificante (PDF o fotos)
    <input type="file" name="archivo[]" multiple accept="application/pdf,image/*" <?= $archivoObligatorio ? 'required' : '' ?>>
</label>
<small style="color:#777">Un PDF, o una o varias fotos (se unen en un PDF). Hasta 15 MB por archivo.</small>
