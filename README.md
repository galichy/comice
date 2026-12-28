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
- `migraciones/006_socios_desgravacion_documentos.sql`: solo si la base se creó con un esquema anterior. Añade la casilla de desgravación a los socios y la tabla `documentos` del repositorio. Se ejecuta DESPUÉS de la 005.

## Socios: Nº de orden y DNI opcional

- El **Nº de orden** (`numero_socio`) lo escribe el operador; no es secuencial ni automático, pero no puede repetirse.
- El **DNI/NIE** es opcional. Solo es obligatorio cuando se marca «Solicita justificante de desgravación fiscal».

## Documentos (repositorio por año) y justificantes

- Menú **Documentos**: archivo de PDF escaneados por año, con referencia (única por año, se propone la siguiente `AAAA-001`), título, descripción, etiquetas, tipo, fecha del documento, fecha de subida, quién lo subió, páginas y tamaño. Búsqueda por palabras (todas deben aparecer) y filtros por año, tipo, fechas y usuario. Borrado lógico y marca «confidencial» (el rol *consulta* no los ve).
- Los **justificantes de movimientos** usan el mismo conversor.
- Se admite PDF, JPG, PNG, GIF, TIFF, BMP y WEBP. Las imágenes se reducen a A4 a 200 ppp, se recomprimen y se unen (si son varias) en **un solo PDF**; los PDF se guardan tal cual, rechazando los que llevan scripts. El tipo se comprueba por el contenido del archivo, no por la extensión.
- Requisitos del servidor: extensión **GD** (siempre disponible). **Imagick** solo hace falta para leer TIFF (y BMP raros); sin ella, el TIFF se rechaza con un aviso claro. Los archivos se guardan en `storage/documentos/AAAA/`, fuera de la web y con acceso solo a través de la aplicación (con sesión iniciada).
- Límites: 15 MB por archivo y 40 MB por subida (además de los `upload_max_filesize` / `post_max_size` que tenga el hosting).

## Usuarios y contraseñas

- Menú **Usuarios** (solo administrador): alta, edición (nombre, email, rol), activar/desactivar y restablecer contraseña. No se borran usuarios, para conservar quién hizo cada cosa.
- Siempre debe quedar **al menos un administrador activo**, y nadie puede desactivarse ni degradarse a sí mismo.
- Los cambios de rol o la desactivación **surten efecto en el acto**, aunque el usuario tenga la sesión abierta.
- Contraseñas: mínimo 10 caracteres con letras y números. Al crear un usuario o restablecer su clave se puede **obligar a cambiarla en el primer acceso**. Cada usuario cambia la suya en **Mi cuenta** (pulsando su nombre abajo a la izquierda).
- Tras **5 contraseñas erróneas seguidas** la cuenta se bloquea 15 minutos (un administrador puede desbloquearla antes).
- Los formularios de esta parte llevan token CSRF (`app/core/Csrf.php`).
- `migraciones/007_usuarios_seguridad.sql`: solo si la base se creó con un esquema anterior (columnas de cambio obligatorio y bloqueo). Se ejecuta después de la 006.

## Recibos de cuotas

Menú **Tesorería → Recibos**.

- **Generar recibos** (`/recibos/generar`): eliges periodo (texto libre: «Anual 2026», «2026-09»…), concepto y fecha de emisión; la tabla propone a cada socio en alta su *cuota habitual* (campo «Cuota habitual» de la ficha del socio), editable. Los socios que ya tienen un recibo vigente en ese periodo se omiten, así que se puede repetir sin duplicar. Numeración correlativa por año de emisión: `R-AAAA-NNNN`.
- **Estados**: pendiente → (enviado) → cobrado · impagado · anulado. Un recibo cobrado no se anula: primero se «deshace el cobro».
- **Cobrar** (uno o varios marcados): se elige la caja/banco y la fecha; por cada recibo se crea una **entrada** en Movimientos (categoría «Cuota socio») y se actualiza el saldo de la caja. Todo en una transacción (o se cobran todos o ninguno).
- **Deshacer cobro**: elimina ese movimiento (revierte el saldo) y el recibo vuelve a pendiente. Si alguien borra desde Movimientos el movimiento de un cobro, el recibo también vuelve a pendiente.
- **Forma de pago** (`/recibos/forma-pago/{id}`): reparte el importe de un recibo en plazos (máx. 24), cada uno con vencimiento, forma de pago y caja/banco. Los plazos deben sumar el importe exacto. Marcar «Cobrado» y guardar crea la entrada en Movimientos de ese plazo; el recibo pasa a cobrado al cobrarse todos. Un recibo con plazos no entra en el cobro en lote ni en las remesas SEPA. Migración `018_recibo_plazos.sql`.
- **Vencimientos** (`/vencimientos`): lo pendiente de cobro con fecha (plazos sin cobrar y recibos de remesas SEPA sin cerrar), agrupado por día, semana o mes y forma de pago, con previsión de entradas por meses, exportación CSV e impresión. Se pueden marcar plazos o grupos enteros y cobrarlos de una vez, cada uno en su caja (todo o nada). Los recibos sin forma de pago aparecen aparte, fuera de la previsión. No necesita migración.
- **PDF** de cada recibo (`/recibos/pdf/{id}`) con el logotipo, sin librerías externas.
- Permisos: administrador, tesorero y secretaria gestionan; consulta solo ve.
- Migración para una base ya creada: `migraciones/008_recibos.sql` (después de 005, 006 y 007).

## Domiciliación bancaria SEPA (remesas)

Menú **Tesorería → Remesas SEPA** (administrador y tesorero).

1. **Una vez**: en «Config. hebreo» rellena el nombre y el *identificador del acreedor SEPA* (lo da el banco al contratar adeudos directos; formato `ES12000G12345678`), y en «Bancos» el IBAN de la comunidad.
2. **Por socio**: en su ficha, apartado «Domiciliación bancaria»: IBAN (se valida), fecha de firma de la orden de domiciliación y, si procede, titular. La referencia del mandato se asigna sola (`CIC-00001`) y no cambia aunque cambie el IBAN. Hay que **conservar la orden firmada** (se puede guardar en Documentos).
3. **Nueva remesa**: eliges banco, fecha de cobro (día laborable) y los recibos pendientes de socios con domiciliación completa. Se descarga el fichero XML (`pain.008.001.02`, esquema CORE) y se sube a la banca electrónica del banco.
4. **Cerrar remesa** cuando el banco haya cobrado: se marcan los recibos devueltos (pasan a *impagado*) y el resto se cobra, con su entrada en Movimientos. Una remesa pendiente se puede anular y sus recibos quedan libres.
- Secuencia: `FRST` la primera vez que se cobra a un socio y `RCUR` después (se decide al generar el fichero).
- Migración para una base ya creada: `migraciones/009_sepa_remesas.sql` (después de 008).
- **Importante**: el fichero no se ha podido validar contra el XSD oficial desde el entorno de desarrollo; el primer envío conviene hacerlo con un único recibo pequeño y comprobar que el banco lo acepta.

## Historial de cambios (auditoría)

Todo cambio relevante queda anotado automáticamente: quién, cuándo, qué y, en las modificaciones, el valor anterior y el nuevo (socios, cuentas bancarias, movimientos, recibos, remesas, usuarios, bancos, cajas, categorías, documentos, configuración, certificados y accesos/cierres de sesión, incluidos los intentos fallidos).
- Solo el **administrador** puede consultarlo (menú Administración → Historial), filtrarlo y exportarlo a CSV. Las exportaciones también se anotan.
- Es de solo inserción: no hay pantalla para editar ni borrar.
- Nunca se guardan contraseñas, y los IBAN se registran enmascarados.
- Contiene datos personales: conviene fijar con el DPD/asesor cuánto tiempo se conserva.

## Certificados de aportaciones (desgravación fiscal)

Menú Tesorería → Certificados. Por año, lista los socios con «solicita justificante de desgravación» y suma sus entradas en Movimientos. «Emitir PDF» genera el certificado con numeración `C-AAAA-NNN`; si se vuelve a emitir, conserva el número y actualiza el importe. Requiere DNI/NIE del socio y, en Config. hebreo, el CIF y el firmante.
El párrafo sobre el régimen fiscal (Ley 49/2002) es opcional y **no se añade por defecto**: confirmad con el asesor si la comunidad está acogida y con qué redacción.

## Panel de inicio

Muestra recibos pendientes de cobro, impagados (con los cinco más antiguos) y remesas por cerrar.

Migración nueva: `010_auditoria_certificados.sql` (importar después de la 009).

## Actualizar la base de datos (migraciones automáticas)

Al desplegar una versión nueva, el administrador ve en el panel un aviso si hay migraciones pendientes. En **Administración → Actualizar BD** las aplica todas, en orden, con un clic (también por línea de comandos: `php cron/migrar.php`). Si una migración ya se había aplicado a mano, solo se registra. Haz copia de seguridad antes. Las cargas de datos de una sola vez (`datos/*.sql`) no se aplican solas.

## Aviso previo de Shabat

El cron `cron/enviar_recordatorios.php` debe ejecutarse **cada hora** (no una vez al día): así el aviso de Shabat sale el día y a partir de la hora fijados en Config. hebreo (hora de Madrid). El mensaje se rellena con la plantilla «Shabat» (Plantillas): fecha, `{{hora_entrada}}`, `{{hora_salida}}` y `{{parasha}}`, obtenidos de Hebcal para las coordenadas de la comunidad. Va a todos los socios en alta por email si lo tienen, y por WhatsApp quedará pendiente hasta conectar Twilio.
