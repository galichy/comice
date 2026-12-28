<?php

require __DIR__ . '/../app/autoload.php';

use App\Core\Auth;
use App\Core\Router;

// Mostrar errores solo si debug=true en config.php (nunca en producción real)
$config = require __DIR__ . '/../app/config/config.php';
if ($config['app']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

Auth::iniciarSesionPhp();

$router = new Router();

// --- Rutas de autenticación ---
$router->get('/', 'AuthController', 'mostrarLogin');
$router->get('/login', 'AuthController', 'mostrarLogin');
$router->post('/login', 'AuthController', 'procesarLogin');
$router->get('/logout', 'AuthController', 'logout');

// --- Panel principal ---
$router->get('/dashboard', 'DashboardController', 'index');

// --- Socios ---
$router->get('/socios', 'SociosController', 'index');
$router->get('/socios/crear', 'SociosController', 'mostrarCrear');
$router->post('/socios/crear', 'SociosController', 'crear');
$router->get('/socios/editar/{id}', 'SociosController', 'mostrarEditar');
$router->post('/socios/editar/{id}', 'SociosController', 'actualizar');
$router->post('/socios/baja/{id}', 'SociosController', 'darDeBaja');

// --- Bancos ---
$router->get('/bancos', 'BancosController', 'index');
$router->get('/bancos/crear', 'BancosController', 'mostrarCrear');
$router->post('/bancos/crear', 'BancosController', 'crear');
$router->get('/bancos/editar/{id}', 'BancosController', 'mostrarEditar');
$router->post('/bancos/editar/{id}', 'BancosController', 'actualizar');
$router->post('/bancos/eliminar/{id}', 'BancosController', 'eliminar');

// --- Cajas ---
$router->get('/cajas', 'CajasController', 'index');
$router->get('/cajas/crear', 'CajasController', 'mostrarCrear');
$router->post('/cajas/crear', 'CajasController', 'crear');
$router->get('/cajas/editar/{id}', 'CajasController', 'mostrarEditar');
$router->post('/cajas/editar/{id}', 'CajasController', 'actualizar');
$router->post('/cajas/desactivar/{id}', 'CajasController', 'desactivar');
$router->post('/cajas/activar/{id}', 'CajasController', 'activar');

// --- Movimientos ---
$router->get('/movimientos', 'MovimientosController', 'index');
$router->get('/movimientos/crear', 'MovimientosController', 'mostrarCrear');
$router->post('/movimientos/crear', 'MovimientosController', 'crear');
$router->post('/movimientos/eliminar/{id}', 'MovimientosController', 'eliminar');
$router->get('/movimientos/justificante/{id}', 'MovimientosController', 'verJustificante');

// --- Categorías de movimiento (administración) ---
$router->get('/categorias', 'CategoriasController', 'index');
$router->get('/categorias/crear', 'CategoriasController', 'mostrarCrear');
$router->post('/categorias/crear', 'CategoriasController', 'crear');
$router->get('/categorias/editar/{id}', 'CategoriasController', 'mostrarEditar');
$router->post('/categorias/editar/{id}', 'CategoriasController', 'actualizar');
$router->post('/categorias/eliminar/{id}', 'CategoriasController', 'eliminar');

// (Aquí se irán añadiendo las rutas de:
//  informes y memoria anual conforme se desarrollen)

// --- Usuarios (administración) y Mi cuenta ---
$router->get('/usuarios', 'UsuariosController', 'index');
$router->get('/usuarios/crear', 'UsuariosController', 'mostrarCrear');
$router->post('/usuarios/crear', 'UsuariosController', 'crear');
$router->get('/usuarios/editar/{id}', 'UsuariosController', 'mostrarEditar');
$router->post('/usuarios/editar/{id}', 'UsuariosController', 'actualizar');
$router->post('/usuarios/estado/{id}', 'UsuariosController', 'cambiarEstado');
$router->post('/usuarios/password/{id}', 'UsuariosController', 'restablecerPassword');
$router->post('/usuarios/desbloquear/{id}', 'UsuariosController', 'desbloquear');
$router->get('/mi-cuenta', 'CuentaController', 'mostrar');
$router->post('/mi-cuenta', 'CuentaController', 'cambiarPassword');

// --- Documentos (repositorio por año) ---
$router->get('/recibos', 'RecibosController', 'index');
$router->get('/recibos/fecha-info', 'RecibosController', 'fechaInfo');
$router->get('/recibos/generar', 'RecibosController', 'mostrarGenerar');
$router->post('/recibos/generar', 'RecibosController', 'generar');
$router->get('/recibos/cobrar', 'RecibosController', 'mostrarCobrar');
$router->post('/recibos/cobrar', 'RecibosController', 'cobrar');
$router->get('/recibos/forma-pago/{id}', 'RecibosController', 'mostrarFormaPago');
$router->post('/recibos/forma-pago/{id}', 'RecibosController', 'guardarFormaPago');
$router->post('/recibos/forma-pago/{id}/quitar', 'RecibosController', 'quitarFormaPago');
$router->post('/recibos/forma-pago/deshacer/{plazoId}', 'RecibosController', 'deshacerPlazo');
$router->post('/recibos/impagado/{id}', 'RecibosController', 'impagado');
$router->post('/recibos/reabrir/{id}', 'RecibosController', 'reabrir');
$router->post('/recibos/anular/{id}', 'RecibosController', 'anular');
$router->post('/recibos/deshacer/{id}', 'RecibosController', 'deshacer');
$router->get('/recibos/pdf/{id}', 'RecibosController', 'pdf');

$router->get('/vencimientos', 'VencimientosController', 'index');
$router->get('/vencimientos/csv', 'VencimientosController', 'csv');
$router->post('/vencimientos/cobrar', 'VencimientosController', 'cobrar');

$router->get('/conceptos-recibo', 'ConceptosReciboController', 'index');
$router->post('/conceptos-recibo/crear', 'ConceptosReciboController', 'crear');
$router->post('/conceptos-recibo/importe/{id}', 'ConceptosReciboController', 'importe');
$router->post('/conceptos-recibo/eliminar/{id}', 'ConceptosReciboController', 'eliminar');
$router->get('/mantenimiento', 'MantenimientoController', 'index');
$router->post('/mantenimiento/actualizar', 'MantenimientoController', 'actualizar');
$router->get('/auditoria', 'AuditoriaController', 'index');
$router->get('/auditoria/csv', 'AuditoriaController', 'csv');
$router->get('/certificados', 'CertificadosController', 'index');
$router->get('/certificados/pdf/{socioId}/{anio}', 'CertificadosController', 'pdf');

$router->get('/remesas', 'RemesasController', 'index');
$router->get('/remesas/nueva', 'RemesasController', 'mostrarNueva');
$router->post('/remesas/nueva', 'RemesasController', 'crear');
$router->get('/remesas/xml/{id}', 'RemesasController', 'xml');
$router->post('/remesas/cerrar/{id}', 'RemesasController', 'cerrar');
$router->post('/remesas/anular/{id}', 'RemesasController', 'anular');
$router->get('/remesas/{id}', 'RemesasController', 'ver');

$router->get('/subvenciones', 'SubvencionesController', 'index');
$router->post('/subvenciones/abrir', 'SubvencionesController', 'abrirAnio');
$router->get('/subvenciones/archivo/{id}', 'SubvencionesController', 'ver');
$router->get('/subvenciones/gasto/{id}/editar', 'SubvencionesController', 'mostrarEditar');
$router->post('/subvenciones/gasto/{id}/editar', 'SubvencionesController', 'actualizar');
$router->post('/subvenciones/gasto/{id}/eliminar', 'SubvencionesController', 'eliminar');
$router->get('/subvenciones/{anio}', 'SubvencionesController', 'anio');
$router->post('/subvenciones/{anio}/crear', 'SubvencionesController', 'crear');
$router->get('/subvenciones/{anio}/generar', 'SubvencionesController', 'mostrarGenerar');
$router->post('/subvenciones/{anio}/generar', 'SubvencionesController', 'generar');
$router->get('/documentos', 'DocumentosController', 'index');
$router->get('/documentos/crear', 'DocumentosController', 'mostrarCrear');
$router->post('/documentos/crear', 'DocumentosController', 'crear');
$router->get('/documentos/ver/{id}', 'DocumentosController', 'ver');
$router->get('/documentos/editar/{id}', 'DocumentosController', 'mostrarEditar');
$router->post('/documentos/editar/{id}', 'DocumentosController', 'actualizar');
$router->post('/documentos/eliminar/{id}', 'DocumentosController', 'eliminar');

// --- Calendario hebreo ---
$router->get('/config-comunidad', 'ConfigComunidadController', 'mostrarEditar');
$router->post('/config-comunidad', 'ConfigComunidadController', 'actualizar');

$router->get('/aniversarios', 'AniversariosController', 'index');
$router->get('/aniversarios/crear', 'AniversariosController', 'mostrarCrear');
$router->post('/aniversarios/crear', 'AniversariosController', 'crear');
$router->get('/aniversarios/editar/{id}', 'AniversariosController', 'mostrarEditar');
$router->post('/aniversarios/editar/{id}', 'AniversariosController', 'actualizar');
$router->post('/aniversarios/eliminar/{id}', 'AniversariosController', 'eliminar');
$router->post('/aniversarios/{id}/destinatarios/agregar', 'AniversariosController', 'agregarDestinatario');
$router->post('/aniversarios/{id}/destinatarios/quitar/{destinatarioId}', 'AniversariosController', 'quitarDestinatario');

$router->get('/festividades', 'FestividadesController', 'index');
$router->get('/festividades/crear', 'FestividadesController', 'mostrarCrear');
$router->post('/festividades/crear', 'FestividadesController', 'crear');
$router->post('/festividades/eliminar/{id}', 'FestividadesController', 'eliminar');
$router->get('/festividades/editar/{id}', 'FestividadesController', 'mostrarEditar');
$router->post('/festividades/editar/{id}', 'FestividadesController', 'actualizar');

$router->get('/shabat', 'ShabatController', 'index');
$router->post('/shabat/guardar', 'ShabatController', 'guardar');
$router->get('/plantillas', 'PlantillasController', 'index');
$router->get('/plantillas/editar/{id}', 'PlantillasController', 'mostrarEditar');
$router->post('/plantillas/editar/{id}', 'PlantillasController', 'actualizar');

$router->resolver($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
