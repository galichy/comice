# Comunidad Israelita de Ceuta — App de gestión

Esqueleto inicial: PHP puro (sin framework ni Composer) + MySQL, pensado
para desplegarse directamente en un hosting compartido con cPanel por
FTP o el Administrador de Archivos, sin necesitar acceso SSH.

## Estructura

```
comunidad-ceuta/
├── public/              ← esta carpeta debe ser el "document root" del dominio
│   ├── index.php        ← front controller (punto de entrada único)
│   └── .htaccess        ← redirige todo a index.php (URLs limpias)
├── app/
│   ├── config/config.php ← credenciales de BD y ajustes generales
│   ├── core/             ← Router, Database, Auth, Controller base
│   ├── controllers/
│   ├── models/
│   └── views/
├── cron/
│   └── enviar_recordatorios.php  ← script diario (Shabat/Najalot/festividades)
└── storage/logs/         ← para logs propios de la app (crear con permisos de escritura)
```

## Pasos para desplegar

1. **Base de datos**: en cPanel, crea una base de datos MySQL y un usuario
   con todos los privilegios sobre ella. Importa el archivo `esquema_bbdd.sql`
   desde phpMyAdmin (Importar > seleccionar archivo > Ejecutar).

2. **Configurar credenciales**: edita `app/config/config.php` con el nombre
   real de la base de datos, usuario y contraseña que te haya dado cPanel
   (suelen llevar el prefijo de tu cuenta, ej. `usuario_comunidad`).

3. **Subir archivos**: sube TODA la carpeta `comunidad-ceuta` a tu hosting
   (por ejemplo dentro de `public_html/comunidad-ceuta`).

4. **Document root**: en cPanel > Dominios, edita el dominio o subdominio
   que vayáis a usar y configura su "Document Root" apuntando a
   `public_html/comunidad-ceuta/public` (la carpeta `public`, no la raíz
   del proyecto). Esto es importante: así solo esa carpeta es accesible
   desde el navegador, y el resto del código (config, modelos, etc.)
   queda protegido.

   Si tu hosting NO permite cambiar el document root, usa el archivo
   `.htaccess.alternativo-si-no-puedes-cambiar-document-root`: renómbralo
   a `.htaccess` y colócalo en la raíz de `public_html`.

5. **Crear el primer usuario administrador**: de momento no hay pantalla
   para esto (se añadirá), así que créalo manualmente por phpMyAdmin:

   ```sql
   INSERT INTO usuarios (nombre, email, password_hash, rol_id, activo)
   VALUES ('Admin', 'admin@tudominio.com',
           '$2y$10$......(hash bcrypt aquí)......', 1, 1);
   ```

   Para generar el hash bcrypt de tu contraseña, puedes ejecutar en
   cualquier entorno con PHP:
   ```php
   <?php echo password_hash('tu_contraseña_aqui', PASSWORD_DEFAULT);
   ```

6. **Cron**: en cPanel > Cron Jobs, programa la ejecución diaria de
   `cron/enviar_recordatorios.php` con algo como:
   ```
   php /home/tu_usuario/public_html/comunidad-ceuta/cron/enviar_recordatorios.php
   ```

## Estado actual

- ✅ Login / logout con sesiones PHP
- ✅ Roles básicos (administrador, tesorero, secretaria, consulta)
- ✅ CRUD de socios (alta/baja lógica/modificación)
- ⏳ Pendiente: bancos y cajas, movimientos, recibos, informes periódicos,
  integración real con Hebcal (Shabat/Najalot/Hilulot/festividades),
  envío WhatsApp (Twilio) y email, memoria anual.

## Notas de seguridad

- Las contraseñas se guardan con `password_hash()` (bcrypt), nunca en texto plano.
- Todas las consultas usan sentencias preparadas PDO (protección contra inyección SQL).
- `app/config/config.php` NUNCA debe quedar accesible desde el navegador
  (por eso el document root apunta a `public/`, no a la raíz del proyecto).

## Datos de prueba y migraciones

- `datos/datos_prueba.sql`: datos FICTICIOS para probar todas las pantallas (12 socios, bancos y cajas, 34 movimientos, recibos, Najalot/Hilulot con destinatarios, informes y memoria anual, usuarios de prueba). Se ejecuta una sola vez sobre la base ya creada con `esquema_bbdd.sql`. Contraseña de todos los usuarios de prueba: `admin1234`.
- `datos/borrar_datos_prueba.sql`: deja la base limpia para empezar con datos reales.
- `migraciones/005_festividades_editables.sql`: solo si la base se creó con un esquema anterior (añade ayunos y recordatorios propios a Festividades).
