<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ShabatSemana;
use App\Services\HebcalService;

class ShabatController extends Controller
{
    private const ROLES = ['administrador', 'secretaria'];

    public function index(): void
    {
        $this->requerirRol(self::ROLES);
        $tz = new \DateTimeZone('Europe/Madrid');
        $s = new \DateTime('today', $tz);
        $s->modify('+' . ((6 - (int) $s->format('w') + 7) % 7) . ' days'); // próximo sábado (hoy si es sábado)
        $semanas = [];
        for ($i = 0; $i < 8; $i++) {
            $f = $s->format('Y-m-d');
            $semanas[] = ['sabado' => $f, 'hebrea' => HebcalService::fechaHebreaTexto($f),
                'datos' => ShabatSemana::obtener($f), 'sugeridos' => ShabatSemana::ultimosHorarios($f)];
            $s->modify('+7 days');
        }
        $this->render('shabat.index', ['semanas' => $semanas, 'guardado' => isset($_GET['ok'])]);
    }

    public function guardar(): void
    {
        $this->requerirRol(self::ROLES);
        $f = (string) ($_POST['fecha_sabado'] ?? '');
        $d = \DateTime::createFromFormat('Y-m-d', $f);
        if (!$d || $d->format('Y-m-d') !== $f || $d->format('w') !== '6') {
            $this->redirigir('/shabat');
        }
        $lim = fn($k, $n) => mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $n);
        ShabatSemana::guardar($f, [
            'minja_viernes' => $lim('minja_viernes', 60), 'shajrit_sabado' => $lim('shajrit_sabado', 60),
            'seuda_ofrecida_por' => $lim('seuda_ofrecida_por', 150), 'motivo' => $lim('motivo', 255),
        ]);
        $this->redirigir('/shabat?ok=1#s' . $f);
    }
}
