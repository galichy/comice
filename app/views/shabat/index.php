<?php
use App\Core\Csrf;
use App\Core\Url;
$meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
?>
<h1>Shabbat</h1>
<p>Datos que cambian cada semana en el aviso previo de Shabbat. La fecha, las horas de entrada y salida y la parashá se obtienen solos; aquí pones los horarios de rezo y, si lo hay, quién ofrece la seudá shelishit y por qué. Si dejas minjá o shajrit vacíos se usa el último valor guardado.</p>
<?php if ($guardado): ?><div class="alerta-ok">Guardado.</div><?php endif; ?>

<?php foreach ($semanas as $w): $d = new DateTime($w['sabado']); $dt = $w['datos']; $sg = $w['sugeridos']; ?>
<form class="formulario" id="s<?= $w['sabado'] ?>" method="POST" action="<?= Url::to('/shabat/guardar') ?>">
    <?= Csrf::campo() ?>
    <input type="hidden" name="fecha_sabado" value="<?= $w['sabado'] ?>">
    <h3 style="margin:0">Sábado <?= (int) $d->format('j') ?> de <?= $meses[(int) $d->format('n') - 1] ?> de <?= $d->format('Y') ?><?= $w['hebrea'] ? ' · ' . htmlspecialchars($w['hebrea']) : '' ?></h3>
    <label>Horario minjá viernes <input type="text" name="minja_viernes" maxlength="60" value="<?= htmlspecialchars($dt['minja_viernes']) ?>" placeholder="<?= htmlspecialchars($sg['minja_viernes'] ?: 'p. ej. 17:30') ?>"></label>
    <label>Horario shajrit sábado <input type="text" name="shajrit_sabado" maxlength="60" value="<?= htmlspecialchars($dt['shajrit_sabado']) ?>" placeholder="<?= htmlspecialchars($sg['shajrit_sabado'] ?: 'p. ej. 9:30') ?>"></label>
    <label>Seudá shelishit ofrecida por <input type="text" name="seuda_ofrecida_por" maxlength="150" value="<?= htmlspecialchars($dt['seuda_ofrecida_por']) ?>"></label>
    <label>Motivo <input type="text" name="motivo" maxlength="255" value="<?= htmlspecialchars($dt['motivo']) ?>" placeholder="En memoria de… / Para la refuá shelemá de… / Seudat hodayá…"></label>
    <button type="submit" class="btn">Guardar</button>
</form>
<?php endforeach; ?>
