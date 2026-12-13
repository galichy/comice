<?php

namespace App\Services;

/**
 * Recibe los archivos subidos (PDF o imágenes), los valida por su contenido real
 * y deja siempre UN PDF en disco:
 *
 *  - Un PDF            -> se guarda tal cual (tras comprobar que no lleva scripts).
 *  - Una o varias imágenes (jpg, png, gif, tiff, bmp, webp)
 *                      -> se reducen a una resolución razonable para documentos
 *                         (A4 a ~200 ppp), se recomprimen en JPEG y se unen en un
 *                         PDF multipágina en el orden en que se seleccionaron.
 *
 * No necesita Composer ni programas externos: usa GD (siempre disponible en
 * hosting compartido) y, solo para leer TIFF, la extensión Imagick si existe.
 */
class DocumentoService
{
    public const MAX_BYTES_ARCHIVO = 15 * 1024 * 1024;   // por archivo
    public const MAX_BYTES_TOTAL   = 40 * 1024 * 1024;   // suma de una subida
    public const MAX_PAGINAS       = 60;
    public const MAX_MEGAPIXELES   = 40;                 // por imagen
    public const DPI               = 200;                // A4 a 200 ppp = 1654 x 2339 px
    public const LADO_LARGO_MAX    = 2339;
    public const LADO_CORTO_MAX    = 1654;
    public const CALIDAD_JPEG      = 72;

    /** Valor del atributo accept de los <input type="file"> */
    public const ACCEPT = 'application/pdf,.pdf,image/jpeg,image/png,image/gif,image/tiff,image/bmp,image/webp,.jpg,.jpeg,.png,.gif,.tif,.tiff,.bmp,.webp';

    private const TIPOS_IMAGEN = [
        'image/jpeg' => 'jpeg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/tiff' => 'tiff',
        'image/bmp'  => 'bmp',
        'image/x-ms-bmp' => 'bmp',
        'image/webp' => 'webp',
    ];

    /**
     * Convierte $_FILES['campo'] (un archivo o varios con name="campo[]")
     * en una lista plana de archivos, sin los huecos "no se eligió archivo".
     */
    public static function normalizar(?array $f): array
    {
        if (!$f || !isset($f['name'])) {
            return [];
        }
        $lista = [];
        if (is_array($f['name'])) {
            foreach ($f['name'] as $i => $nombre) {
                $lista[] = [
                    'name' => $nombre, 'tmp_name' => $f['tmp_name'][$i],
                    'error' => $f['error'][$i], 'size' => $f['size'][$i],
                ];
            }
        } else {
            $lista[] = $f;
        }
        return array_values(array_filter($lista, fn($a) => (int) $a['error'] !== UPLOAD_ERR_NO_FILE && $a['name'] !== ''));
    }

    /** Si el servidor descartó la subida entera por superar post_max_size, lo explica. */
    public static function errorSubidaExcedida(): ?string
    {
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            return 'La subida supera el tamaño máximo que admite el servidor (' . ini_get('post_max_size')
                . '). Suba menos archivos a la vez o reduzca su tamaño.';
        }
        return null;
    }

    /**
     * Valida, convierte si hace falta y guarda un único PDF en $directorio.
     *
     * @return array ['error' => ?string, 'nombre' => ?string, 'meta' => ?array]
     *   meta: paginas, tamano_bytes, formato_origen, nombre_original, hash_sha256
     */
    public static function guardar(array $archivos, string $directorio, string $prefijo, string $titulo = ''): array
    {
        if (!$archivos) {
            return self::fallo('No se ha recibido ningún archivo.');
        }

        // Los escaneos grandes necesitan memoria; se intenta ampliar el límite sin fallar si no se deja.
        self::ampliarMemoria();

        $total = 0;
        foreach ($archivos as $a) {
            if ((int) $a['error'] !== UPLOAD_ERR_OK) {
                return self::fallo(self::mensajeErrorSubida((int) $a['error'], $a['name']));
            }
            if (!is_uploaded_file($a['tmp_name'])) {
                return self::fallo('Archivo de subida no válido.');
            }
            if ($a['size'] > self::MAX_BYTES_ARCHIVO) {
                return self::fallo('«' . $a['name'] . '» supera los ' . (self::MAX_BYTES_ARCHIVO / 1048576) . ' MB permitidos por archivo.');
            }
            $total += (int) $a['size'];
        }
        if ($total > self::MAX_BYTES_TOTAL) {
            return self::fallo('La suma de los archivos supera los ' . (self::MAX_BYTES_TOTAL / 1048576) . ' MB.');
        }

        // Tipo REAL por contenido, no por extensión
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $pdfs = [];
        $imagenes = [];
        foreach ($archivos as $a) {
            $mime = (string) $finfo->file($a['tmp_name']);
            if ($mime === 'application/pdf') {
                $pdfs[] = $a;
            } elseif (isset(self::TIPOS_IMAGEN[$mime])) {
                $a['_tipo'] = self::TIPOS_IMAGEN[$mime];
                $imagenes[] = $a;
            } else {
                return self::fallo('«' . $a['name'] . '» no es un formato admitido. Use PDF, JPG, PNG, GIF, TIFF, BMP o WEBP.');
            }
        }
        if ($pdfs && $imagenes) {
            return self::fallo('No se pueden mezclar PDF e imágenes en la misma subida. Suba un único PDF, o una o varias imágenes (se unirán en un solo PDF).');
        }
        if (count($pdfs) > 1) {
            return self::fallo('Suba un único PDF por documento. Si son varios, súbalos uno a uno.');
        }

        if (!is_dir($directorio) && !@mkdir($directorio, 0755, true) && !is_dir($directorio)) {
            return self::fallo('No se pudo preparar la carpeta de almacenamiento en el servidor.');
        }

        // ---- Construir el PDF ----
        if ($pdfs) {
            $origen = $pdfs[0];
            $error = self::validarPdf($origen['tmp_name'], $origen['name']);
            if ($error) {
                return self::fallo($error);
            }
            $contenido = file_get_contents($origen['tmp_name']);
            $paginas = self::contarPaginasPdf($contenido);
            $formato = 'pdf';
            $hash = hash('sha256', $contenido);
            $nombreOriginal = $origen['name'];
        } else {
            $paginasImg = [];
            $formatos = [];
            foreach ($imagenes as $img) {
                [$lista, $error] = self::paginasDeImagen($img['tmp_name'], $img['_tipo'], $img['name']);
                if ($error) {
                    return self::fallo($error);
                }
                foreach ($lista as $p) {
                    $paginasImg[] = $p;
                }
                $formatos[] = $img['_tipo'];
                if (count($paginasImg) > self::MAX_PAGINAS) {
                    return self::fallo('Demasiadas páginas: el máximo por documento es ' . self::MAX_PAGINAS . '.');
                }
            }
            $contenido = self::construirPdf($paginasImg, $titulo);
            $paginas = count($paginasImg);
            $resumen = array_count_values($formatos);
            $partes = [];
            foreach ($resumen as $f => $n) {
                $partes[] = $n > 1 ? "$n × $f" : $f;
            }
            $formato = implode(' + ', $partes);
            $hashes = array_map(fn($a) => hash_file('sha256', $a['tmp_name']), $imagenes);
            $hash = count($hashes) === 1 ? $hashes[0] : hash('sha256', implode('', $hashes));
            $nombreOriginal = count($imagenes) === 1
                ? $imagenes[0]['name']
                : $imagenes[0]['name'] . ' (+' . (count($imagenes) - 1) . ')';
        }

        $nombre = $prefijo . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $destino = rtrim($directorio, '/\\') . DIRECTORY_SEPARATOR . $nombre;
        if (file_put_contents($destino, $contenido) === false) {
            return self::fallo('No se pudo guardar el archivo en el servidor.');
        }

        return [
            'error'  => null,
            'nombre' => $nombre,
            'meta'   => [
                'paginas'         => $paginas ?: null,
                'tamano_bytes'    => strlen($contenido),
                'formato_origen'  => mb_substr($formato, 0, 40),
                'nombre_original' => mb_substr($nombreOriginal, 0, 255),
                'hash_sha256'     => $hash,
            ],
        ];
    }

    public static function bytes(int $n): string
    {
        if ($n >= 1048576) {
            return number_format($n / 1048576, 1, ',', '.') . ' MB';
        }
        return number_format(max(1, $n / 1024), 0, ',', '.') . ' KB';
    }

    // ------------------------------------------------------------------
    // PDF entrante
    // ------------------------------------------------------------------

    private static function validarPdf(string $ruta, string $nombre): ?string
    {
        $cabecera = (string) file_get_contents($ruta, false, null, 0, 1024);
        if (strpos($cabecera, '%PDF-') === false) {
            return '«' . $nombre . '» no es un PDF válido.';
        }
        // Un justificante escaneado nunca necesita scripts ni acciones de lanzamiento.
        $todo = (string) file_get_contents($ruta);
        if (preg_match('#/(JavaScript|JS|Launch)\b#', $todo)) {
            return '«' . $nombre . '» contiene elementos activos (scripts) y no se admite. Vuelva a escanearlo o expórtelo de nuevo a PDF.';
        }
        return null;
    }

    /** Cuenta páginas de forma aproximada; devuelve 0 si no puede (PDF con objetos comprimidos). */
    private static function contarPaginasPdf(string $contenido): int
    {
        return (int) preg_match_all('#/Type\s*/Page(?![a-zA-Z])#', $contenido);
    }

    // ------------------------------------------------------------------
    // Imágenes -> páginas JPEG optimizadas
    // ------------------------------------------------------------------

    /**
     * @return array [lista de páginas, ?error]; cada página = ['jpeg' => bytes, 'w' => px, 'h' => px, 'comp' => 1|3]
     */
    private static function paginasDeImagen(string $ruta, string $tipo, string $nombre): array
    {
        if ($tipo === 'tiff') {
            if (!class_exists('\Imagick')) {
                return [[], 'Este servidor no puede leer archivos TIFF («' . $nombre . '»). Guárdelo como JPG o PDF y vuelva a subirlo.'];
            }
            return self::paginasConImagick($ruta, $nombre);
        }

        $dim = @getimagesize($ruta);
        if (!$dim || $dim[0] < 1 || $dim[1] < 1) {
            return [[], '«' . $nombre . '» no es una imagen válida.'];
        }
        [$w, $h] = $dim;
        if ($w * $h > self::MAX_MEGAPIXELES * 1000000) {
            return [[], '«' . $nombre . '» es demasiado grande (' . round($w * $h / 1000000) . ' megapíxeles). Reduzca su resolución e inténtelo de nuevo.'];
        }

        $origen = match ($tipo) {
            'jpeg' => @imagecreatefromjpeg($ruta),
            'png'  => @imagecreatefrompng($ruta),
            'gif'  => @imagecreatefromgif($ruta),
            'bmp'  => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($ruta) : false,
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($ruta) : false,
            default => false,
        };
        if (!$origen) {
            // GD no entiende algunas variantes (p. ej. BMP con cabecera V4/V5): si hay Imagick, lo intenta él
            if (class_exists('\Imagick')) {
                return self::paginasConImagick($ruta, $nombre);
            }
            return [[], 'No se pudo leer «' . $nombre . '» (formato ' . $tipo . '). Pruebe a guardarla como JPG o PDF.'];
        }

        // Los móviles guardan la foto "tumbada" y anotan la orientación en EXIF
        $rotacion = 0;
        if ($tipo === 'jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($ruta);
            $rotacion = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => 180, 6 => -90, 8 => 90, default => 0,
            };
        }
        if ($rotacion !== 0) {
            $girada = imagerotate($origen, $rotacion, 0);
            if ($girada) {
                imagedestroy($origen);
                $origen = $girada;
                $w = imagesx($origen);
                $h = imagesy($origen);
            }
        }

        // Escala para que quepa en A4 a 200 ppp (nunca se amplía)
        $escala = min(1.0,
            self::LADO_LARGO_MAX / max($w, $h),
            self::LADO_CORTO_MAX / min($w, $h)
        );
        $nw = max(1, (int) round($w * $escala));
        $nh = max(1, (int) round($h * $escala));

        $lienzo = imagecreatetruecolor($nw, $nh);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255)); // transparencias -> blanco
        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($origen);

        ob_start();
        imageinterlace($lienzo, false);
        imagejpeg($lienzo, null, self::CALIDAD_JPEG);
        $jpeg = (string) ob_get_clean();
        imagedestroy($lienzo);

        // Si el JPEG original ya era más pequeño y no ha habido que girarlo ni reducirlo, se conserva tal cual
        if ($tipo === 'jpeg' && $rotacion === 0 && $escala >= 1.0) {
            $bruto = (string) file_get_contents($ruta);
            $info = self::infoJpeg($bruto);
            if ($info && in_array($info['comp'], [1, 3], true) && strlen($bruto) < strlen($jpeg)) {
                return [[['jpeg' => $bruto, 'w' => $info['w'], 'h' => $info['h'], 'comp' => $info['comp']]], null];
            }
        }

        $info = self::infoJpeg($jpeg);
        if (!$info) {
            return [[], 'No se pudo convertir «' . $nombre . '».'];
        }
        return [[['jpeg' => $jpeg, 'w' => $info['w'], 'h' => $info['h'], 'comp' => $info['comp']]], null];
    }

    /** TIFF (también multipágina) y formatos que GD no lee: los decodifica Imagick. */
    private static function paginasConImagick(string $ruta, string $nombre): array
    {
        $paginas = [];
        try {
            $im = new \Imagick();
            $im->pingImage($ruta);
            if ($im->getNumberImages() > self::MAX_PAGINAS) {
                return [[], '«' . $nombre . '» tiene demasiadas páginas (máximo ' . self::MAX_PAGINAS . ').'];
            }
            $im->clear();

            $im = new \Imagick($ruta);
            foreach ($im as $frame) {
                $w = $frame->getImageWidth();
                $h = $frame->getImageHeight();
                if ($w * $h > self::MAX_MEGAPIXELES * 1000000) {
                    return [[], '«' . $nombre . '» es demasiado grande. Reduzca su resolución e inténtelo de nuevo.'];
                }
                if (method_exists($frame, 'autoOrient')) {
                    $frame->autoOrient();
                }
                $frame->setImageBackgroundColor('white');
                if (defined('\Imagick::ALPHACHANNEL_REMOVE')) {
                    $frame->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
                }
                // Ajuste a A4/200ppp sin ampliar
                $w = $frame->getImageWidth();
                $h = $frame->getImageHeight();
                $escala = min(1.0, self::LADO_LARGO_MAX / max($w, $h), self::LADO_CORTO_MAX / min($w, $h));
                if ($escala < 1.0) {
                    $frame->resizeImage(max(1, (int) round($w * $escala)), max(1, (int) round($h * $escala)), \Imagick::FILTER_LANCZOS, 1);
                }
                // Los escaneos en blanco y negro (1 bit) o en gris se quedan en gris: PDF mucho más ligero
                $gris = in_array($frame->getImageType(), [\Imagick::IMGTYPE_BILEVEL, \Imagick::IMGTYPE_GRAYSCALE, \Imagick::IMGTYPE_GRAYSCALEMATTE], true);
                $frame->setImageColorspace($gris ? \Imagick::COLORSPACE_GRAY : \Imagick::COLORSPACE_SRGB);
                $frame->setImageFormat('jpeg');
                $frame->setImageCompression(\Imagick::COMPRESSION_JPEG);
                $frame->setImageCompressionQuality(self::CALIDAD_JPEG);
                $frame->setInterlaceScheme(\Imagick::INTERLACE_NO);
                $frame->stripImage();
                $jpeg = $frame->getImageBlob();
                $info = self::infoJpeg($jpeg);
                if (!$info || !in_array($info['comp'], [1, 3], true)) {
                    return [[], 'No se pudo convertir «' . $nombre . '».'];
                }
                $paginas[] = ['jpeg' => $jpeg, 'w' => $info['w'], 'h' => $info['h'], 'comp' => $info['comp']];
            }
            $im->clear();
        } catch (\Throwable $e) {
            return [[], 'No se pudo leer «' . $nombre . '». Pruebe a guardarlo como JPG o PDF.'];
        }
        return [$paginas, null];
    }

    /** Lee anchura, altura y nº de componentes del marcador SOF de un JPEG. */
    private static function infoJpeg(string $b): ?array
    {
        $n = strlen($b);
        if ($n < 4 || $b[0] !== "\xFF" || $b[1] !== "\xD8") {
            return null;
        }
        $i = 2;
        while ($i + 9 < $n) {
            if ($b[$i] !== "\xFF") {
                $i++;
                continue;
            }
            $m = ord($b[$i + 1]);
            if ($m === 0xFF) {
                $i++;
                continue;
            }
            if ($m === 0xD8 || ($m >= 0xD0 && $m <= 0xD7) || $m === 0x01) {
                $i += 2;
                continue;
            }
            $len = (ord($b[$i + 2]) << 8) | ord($b[$i + 3]);
            if ($m >= 0xC0 && $m <= 0xCF && !in_array($m, [0xC4, 0xC8, 0xCC], true)) {
                return [
                    'h' => (ord($b[$i + 5]) << 8) | ord($b[$i + 6]),
                    'w' => (ord($b[$i + 7]) << 8) | ord($b[$i + 8]),
                    'comp' => ord($b[$i + 9]),
                ];
            }
            $i += 2 + $len;
        }
        return null;
    }

    // ------------------------------------------------------------------
    // Escritor mínimo de PDF (una imagen JPEG por página)
    // ------------------------------------------------------------------

    private static function construirPdf(array $paginas, string $titulo): string
    {
        $num = fn(float $v) => number_format($v, 2, '.', '');
        $cuerpo = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        $objeto = function (int $n, string $contenido) use (&$cuerpo, &$offsets): void {
            $offsets[$n] = strlen($cuerpo);
            $cuerpo .= $n . " 0 obj\n" . $contenido . "\nendobj\n";
        };

        $kids = [];
        foreach ($paginas as $i => $_) {
            $kids[] = (4 + 3 * $i) . ' 0 R';
        }
        $objeto(1, '<< /Type /Catalog /Pages 2 0 R >>');
        $objeto(2, '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($paginas) . ' >>');

        $info = '<< /Producer (Comunidad Israelita de Ceuta) /CreationDate (D:' . date('YmdHis') . ')';
        if ($titulo !== '') {
            $info .= ' /Title <FEFF' . strtoupper(bin2hex(mb_convert_encoding(mb_substr($titulo, 0, 200), 'UTF-16BE', 'UTF-8'))) . '>';
        }
        $objeto(3, $info . ' >>');

        foreach ($paginas as $i => $p) {
            $pg = 4 + 3 * $i;
            $ct = $pg + 1;
            $im = $pg + 2;
            $ancho = $p['w'] * 72 / self::DPI;
            $alto  = $p['h'] * 72 / self::DPI;

            $objeto($pg, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $num($ancho) . ' ' . $num($alto) . '] '
                . '/Resources << /XObject << /Im0 ' . $im . ' 0 R >> /ProcSet [/PDF /ImageB /ImageC] >> /Contents ' . $ct . ' 0 R >>');

            $dibujo = 'q ' . $num($ancho) . ' 0 0 ' . $num($alto) . " 0 0 cm /Im0 Do Q";
            $objeto($ct, '<< /Length ' . strlen($dibujo) . " >>\nstream\n" . $dibujo . "\nendstream");

            $espacio = $p['comp'] === 1 ? '/DeviceGray' : '/DeviceRGB';
            $objeto($im, '<< /Type /XObject /Subtype /Image /Width ' . $p['w'] . ' /Height ' . $p['h']
                . ' /ColorSpace ' . $espacio . ' /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($p['jpeg'])
                . " >>\nstream\n" . $p['jpeg'] . "\nendstream");
        }

        $totalObjetos = 3 + 3 * count($paginas) + 1;
        $posXref = strlen($cuerpo);
        $cuerpo .= "xref\n0 $totalObjetos\n0000000000 65535 f \n";
        for ($n = 1; $n < $totalObjetos; $n++) {
            $cuerpo .= sprintf("%010d 00000 n \n", $offsets[$n]);
        }
        $cuerpo .= "trailer\n<< /Size $totalObjetos /Root 1 0 R /Info 3 0 R >>\nstartxref\n$posXref\n%%EOF\n";

        return $cuerpo;
    }

    // ------------------------------------------------------------------

    private static function fallo(string $mensaje): array
    {
        return ['error' => $mensaje, 'nombre' => null, 'meta' => null];
    }

    private static function mensajeErrorSubida(int $codigo, string $nombre): string
    {
        return match ($codigo) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                '«' . $nombre . '» supera el tamaño máximo que admite el servidor (' . ini_get('upload_max_filesize') . ' por archivo).',
            UPLOAD_ERR_PARTIAL => 'La subida de «' . $nombre . '» se interrumpió. Inténtelo de nuevo.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo guardar temporalmente «' . $nombre . '».',
            default => 'Hubo un error al subir «' . $nombre . '». Inténtelo de nuevo.',
        };
    }

    private static function ampliarMemoria(): void
    {
        $actual = ini_get('memory_limit');
        if ($actual === '-1') {
            return;
        }
        $bytes = (int) $actual;
        $unidad = strtoupper(substr(trim($actual), -1));
        $bytes *= match ($unidad) { 'G' => 1073741824, 'M' => 1048576, 'K' => 1024, default => 1 };
        if ($bytes < 640 * 1048576) {
            @ini_set('memory_limit', '640M');
        }
    }
}
