<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manejador de subida de archivos del Gestor Institucional.
 *
 * Conserva las mismas reglas del gestor anterior:
 *  - Extensiones: PDF, Word, Excel, PowerPoint, Draw.io.
 *  - Solo PDF se visualiza internamente; el resto se descarga.
 *  - Un solo archivo por documento, máximo 50 MB.
 */

function gi_extensiones_permitidas() {
    return array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'drawio');
}

function gi_extensiones_visualizables() {
    return array('pdf');
}

function gi_extension_es_permitida($extension) {
    return in_array(strtolower(trim($extension)), gi_extensiones_permitidas(), true);
}

function gi_extension_es_visualizable($extension) {
    return in_array(strtolower(trim($extension)), gi_extensiones_visualizables(), true);
}

function gi_etiqueta_tipo_archivo($extension) {
    switch (strtolower(trim($extension))) {
        case 'pdf': return 'PDF';
        case 'doc':
        case 'docx': return 'Word';
        case 'xls':
        case 'xlsx': return 'Excel';
        case 'ppt':
        case 'pptx': return 'PowerPoint';
        case 'drawio': return 'Draw.io';
        default: return 'Archivo';
    }
}

/**
 * 50 MB por archivo.
 */
function gi_tamano_maximo_archivo() {
    return 50 * 1024 * 1024;
}

/**
 * Carpeta base de subidas del plugin dentro de uploads de WordPress.
 * Devuelve array con 'dir' (ruta física) y 'url' (URL pública).
 *
 * NOTA: 'url' se mantiene por compatibilidad, pero YA NO se usa para servir
 * archivos. Desde esta versión los documentos se entregan por un portero que
 * comprueba la sesión (ver includes/descargas.php). La carpeta está protegida
 * con .htaccess para que nadie pueda descargar un archivo por enlace directo.
 */
function gi_directorio_subidas() {
    $subida_wp = wp_upload_dir();
    $dir = trailingslashit($subida_wp['basedir']) . 'gestor-institucional';
    $url = trailingslashit($subida_wp['baseurl']) . 'gestor-institucional';

    if (!file_exists($dir)) {
        wp_mkdir_p($dir);
    }

    gi_proteger_directorio_subidas($dir);

    return array('dir' => $dir, 'url' => $url);
}

/**
 * Sembrar los candados que impiden el acceso directo a los archivos.
 *
 * En XAMPP/Apache el .htaccess se aplica y niega toda descarga directa: la
 * única vía a los archivos pasa a ser el portero de descargas.php. Es
 * idempotente (no reescribe si ya existe).
 */
function gi_proteger_directorio_subidas($dir) {
    $htaccess = trailingslashit($dir) . '.htaccess';
    if (!file_exists($htaccess)) {
        $reglas = "# Generado por Gestor Institucional. No borrar.\n"
            . "# Impide descargar los documentos por enlace directo.\n"
            . "# La unica via es el portero del plugin, que verifica la sesion.\n"
            . "<IfModule mod_authz_core.c>\n"
            . "    Require all denied\n"
            . "</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n"
            . "    Order deny,allow\n"
            . "    Deny from all\n"
            . "</IfModule>\n"
            . "# Y por si acaso, nada de ejecutar PHP aqui dentro.\n"
            . "<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php7.c>\n    php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php8.c>\n    php_flag engine off\n</IfModule>\n";
        @file_put_contents($htaccess, $reglas);
    }

    $indice = trailingslashit($dir) . 'index.php';
    if (!file_exists($indice)) {
        @file_put_contents($indice, "<?php // Silence is golden.");
    }
}

/**
 * ¿Esta ruta está realmente dentro de la carpeta de subidas del plugin?
 *
 * Se compara sobre la ruta ya resuelta (realpath), de modo que un truco como
 * "../../wp-config.php" en la base de datos no pueda hacer que el portero
 * entregue un archivo de otro lugar del servidor.
 */
function gi_ruta_esta_en_subidas($ruta) {
    $subidas = wp_upload_dir();
    $base = realpath(trailingslashit($subidas['basedir']) . 'gestor-institucional');
    $real = realpath($ruta);

    if ($base === false || $real === false) {
        return false;
    }
    return strpos($real, $base) === 0;
}

/**
 * Nombre físico impredecible para el archivo.
 *
 * El nombre real (legible) se guarda aparte en la base de datos y se usa al
 * descargar. Guardar en disco con un nombre aleatorio es la última red de
 * seguridad: si el .htaccess llegara a fallar, la ruta seguiría siendo
 * imposible de adivinar.
 */
function gi_nombre_fisico_aleatorio($extension) {
    return bin2hex(random_bytes(16)) . '.' . strtolower($extension);
}

/**
 * Procesar y guardar un archivo subido para un documento.
 *
 * $archivo: un elemento de $_FILES (array con name, tmp_name, size, error...).
 * Devuelve array normalizado de datos del archivo, o array('error'=>mensaje).
 */
function gi_guardar_archivo_subido($archivo) {
    if (empty($archivo) || !isset($archivo['error'])) {
        return array('error' => 'No se recibió ningún archivo.');
    }

    if (intval($archivo['error']) === UPLOAD_ERR_NO_FILE) {
        return array('error' => 'Debes seleccionar un archivo.');
    }

    if (intval($archivo['error']) !== UPLOAD_ERR_OK) {
        return array('error' => 'Ocurrió un error al subir el archivo. Inténtalo nuevamente.');
    }

    $nombre_original = isset($archivo['name']) ? sanitize_file_name($archivo['name']) : '';
    $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));

    if ($nombre_original === '' || $extension === '') {
        return array('error' => 'El archivo no tiene una extensión válida.');
    }

    if (!gi_extension_es_permitida($extension)) {
        return array('error' => 'Extensión no permitida. Formatos válidos: PDF, Word, Excel, PowerPoint y Draw.io.');
    }

    $tamano = isset($archivo['size']) ? intval($archivo['size']) : 0;
    if ($tamano <= 0) {
        return array('error' => 'El archivo está vacío.');
    }
    if ($tamano > gi_tamano_maximo_archivo()) {
        return array('error' => 'El archivo supera el tamaño máximo permitido de 50 MB.');
    }

    // Verificación real del tipo de archivo (no confiar solo en la extensión).
    $verificado = wp_check_filetype_and_ext($archivo['tmp_name'], $nombre_original);
    if (empty($verificado['ext']) || !gi_extension_es_permitida($verificado['ext'])) {
        // WordPress no reconoce .drawio (es XML), así que se valida a mano:
        // debe empezar por la raíz propia de Draw.io. Antes se aceptaba
        // cualquier contenido con solo ponerle esa extensión.
        if ($extension === 'drawio') {
            $inicio = @file_get_contents($archivo['tmp_name'], false, null, 0, 2048);
            if ($inicio === false || !preg_match('/<\s*(mxfile|mxGraphModel)\b/i', $inicio)) {
                return array('error' => 'El archivo .drawio no tiene un contenido válido de Draw.io.');
            }
        } else {
            return array('error' => 'El contenido del archivo no coincide con una extensión permitida.');
        }
    }

    $subidas = gi_directorio_subidas();

    // Nombre físico aleatorio; el nombre real viaja en la base de datos y se
    // restituye al descargar.
    $nombre_guardado = gi_nombre_fisico_aleatorio($extension);
    $ruta_destino = trailingslashit($subidas['dir']) . $nombre_guardado;

    if (!@move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
        return array('error' => 'No se pudo guardar el archivo en el servidor.');
    }

    @chmod($ruta_destino, 0640);

    return array(
        'nombre_original' => $nombre_original,
        'nombre_guardado' => $nombre_guardado,
        'ruta' => $ruta_destino,
        'url' => '', // ya no se usa URL directa
        'extension' => $extension,
        'tipo' => isset($verificado['type']) && $verificado['type'] ? $verificado['type'] : ('application/' . $extension),
        'tamano' => $tamano,
    );
}

/**
 * Borrar del disco el archivo físico de un documento (si existe).
 * Se usa al sustituir el archivo, para no dejar huérfanos, dado que —por ahora—
 * no se conserva el histórico.
 */
function gi_borrar_archivo_fisico($ruta) {
    if (!empty($ruta) && file_exists($ruta)) {
        @unlink($ruta);
    }
}
