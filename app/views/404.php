<?php use App\Core\Url; ?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>Página no encontrada</title></head>
<body style="font-family: Arial, sans-serif; text-align: center; padding: 60px;">
    <h1>404</h1>
    <p>La página solicitada no existe.</p>
    <a href="<?= Url::to('/dashboard') ?>">Volver al panel</a>
</body>
</html>
