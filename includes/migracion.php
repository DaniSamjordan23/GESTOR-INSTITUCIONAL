<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Migración única de archivos al esquema protegido.
 * ---------------------------------------------------------------------------
 * Antes los archivos se guardaban con su nombre legible (manual.pdf) en una
 * carpeta pública. Ahora la carpeta está bloqueada y los archivos usan un
 * nombre físico aleatorio; el nombre legible vive en la base de datos.
 *
 * Esta rutina, por cada documento:
 *   1. Localiza su archivo (esté donde esté, con nombre viejo o nuevo).
 *   2. Lo renombra a un nombre aleatorio dentro de la carpeta del plugin.
 *   3. Actualiza la base de datos (archivo_nombre_guardado y archivo_ruta).
 *
 * Es CUIDADOSA a propósito, por el desajuste que hubo antes:
 *   - Solo toca archivos que EXISTEN; nunca inventa rutas.
 *   - Si un archivo ya tiene nombre aleatorio y está en su sitio, lo deja.
 *   - No borra nada que no haya movido.
 *   - Es idempotente: se puede reejecutar sin daño.
 *
 * Al terminar deja la marca 'gi_migracion_v2' para no repetirse.
 */

/** Nombre físico aleatorio ya tiene la forma 32 hex + extensión. */
function gi_es_nombre_aleatorio($nombre) {
    return (bool) preg_match('/^[a-f0-9]{32}\.[a-z0-9]+$/i', (string) $nombre);
}

/**
 * Buscar el archivo de un documento aunque esté descolocado.
 * Devuelve la ruta encontrada o cadena vacía.
 */
function gi_localizar_archivo_documento($doc) {
    $subida_wp = wp_upload_dir();
    $carpetas = array(
        trailingslashit($subida_wp['basedir']) . 'gestor-institucional',
        // Por si viene de la rama anterior que usaba carpeta privada:
        trailingslashit($subida_wp['basedir']) . 'gestor-institucional-privado',
    );

    $candidatas = array();

    // La ruta que ya tiene guardada.
    if (!empty($doc['archivo_ruta'])) {
        $candidatas[] = $doc['archivo_ruta'];
    }
    // El nombre guardado y el original, en cada carpeta conocida.
    foreach ($carpetas as $c) {
        if (!empty($doc['archivo_nombre_guardado'])) {
            $candidatas[] = trailingslashit($c) . $doc['archivo_nombre_guardado'];
        }
        if (!empty($doc['archivo_ruta'])) {
            $candidatas[] = trailingslashit($c) . basename($doc['archivo_ruta']);
        }
        if (!empty($doc['archivo_nombre_original'])) {
            $candidatas[] = trailingslashit($c) . $doc['archivo_nombre_original'];
        }
    }

    foreach ($candidatas as $ruta) {
        if ($ruta !== '' && @is_file($ruta)) {
            return $ruta;
        }
    }
    return '';
}

/**
 * Ejecutar la migración (idempotente).
 */
function gi_migrar_archivos_v2() {
    if (get_option('gi_migracion_v2') === 'ok') {
        return;
    }

    global $wpdb;
    $t_doc = gi_tabla('documentos');
    if (!gi_tabla_existe($t_doc)) {
        return;
    }

    // Asegura la carpeta y su candado antes de mover nada.
    $subidas = gi_directorio_subidas();
    $dir = trailingslashit($subidas['dir']);

    $documentos = $wpdb->get_results(
        "SELECT id, archivo_nombre_original, archivo_nombre_guardado, archivo_ruta, archivo_extension
         FROM $t_doc
         WHERE archivo_nombre_guardado IS NOT NULL AND archivo_nombre_guardado <> ''",
        ARRAY_A
    );

    $movidos = 0;

    foreach ((array) $documentos as $doc) {
        // ¿Ya está bien? (nombre aleatorio, en la carpeta correcta, y existe)
        $ruta_actual = !empty($doc['archivo_ruta']) ? $doc['archivo_ruta'] : $dir . $doc['archivo_nombre_guardado'];
        if (gi_es_nombre_aleatorio($doc['archivo_nombre_guardado'])
            && gi_ruta_esta_en_subidas($ruta_actual)
            && @is_file($ruta_actual)) {
            continue;
        }

        $origen = gi_localizar_archivo_documento($doc);
        if ($origen === '') {
            // No se encontró el archivo físico: se deja el registro tal cual,
            // sin tocar nada. El admin podrá resubirlo con "Sustituir archivo".
            continue;
        }

        $extension = !empty($doc['archivo_extension'])
            ? $doc['archivo_extension']
            : pathinfo($origen, PATHINFO_EXTENSION);

        $nuevo_nombre = gi_nombre_fisico_aleatorio($extension);
        $destino = $dir . $nuevo_nombre;

        // Mover (rename); si falla entre discos, copiar y borrar el origen.
        if (!@rename($origen, $destino)) {
            if (!@copy($origen, $destino)) {
                continue;
            }
            @unlink($origen);
        }
        @chmod($destino, 0640);

        $wpdb->update(
            $t_doc,
            array(
                'archivo_nombre_guardado' => $nuevo_nombre,
                'archivo_ruta'            => $destino,
            ),
            array('id' => intval($doc['id'])),
            array('%s', '%s'),
            array('%d')
        );
        $movidos++;
    }

    update_option('gi_migracion_v2', 'ok');
    if ($movidos > 0) {
        update_option('gi_migracion_v2_movidos', $movidos);
    }
}
add_action('admin_init', 'gi_migrar_archivos_v2', 2);

/**
 * Garantizar que el código de documento sea único a nivel de base de datos.
 * ---------------------------------------------------------------------------
 * El código (M-CM-1) es el identificador permanente de cada documento y nunca
 * debe repetirse. La lógica ya calcula correlativos correctos, pero esto es la
 * red de seguridad definitiva: aunque dos creaciones coincidieran en el mismo
 * instante, la base rechazaría el segundo código repetido.
 *
 * Es cuidadosa: si por lo que sea YA hubiera códigos duplicados, no aplica la
 * restricción (fallaría) y deja un aviso para revisarlos a mano. Idempotente.
 */
function gi_asegurar_codigo_unico() {
    if (get_option('gi_codigo_unico') === 'ok') {
        return;
    }

    global $wpdb;
    $t_doc = gi_tabla('documentos');
    if (!gi_tabla_existe($t_doc)) {
        return;
    }

    // 1) ¿Ya existe un índice UNIQUE sobre 'codigo'? Entonces no hay nada que hacer.
    $indices = $wpdb->get_results("SHOW INDEX FROM $t_doc WHERE Column_name = 'codigo'", ARRAY_A);
    foreach ((array) $indices as $idx) {
        if (isset($idx['Non_unique']) && intval($idx['Non_unique']) === 0) {
            update_option('gi_codigo_unico', 'ok');
            return;
        }
    }

    // 2) ¿Hay códigos duplicados entre documentos activos? Si los hay, NO se
    //    aplica la restricción; se avisa para resolverlos primero.
    $dups = $wpdb->get_var(
        "SELECT COUNT(*) FROM (
            SELECT codigo FROM $t_doc WHERE estado = 1 GROUP BY codigo HAVING COUNT(*) > 1
        ) x"
    );
    if (intval($dups) > 0) {
        update_option('gi_codigo_duplicado_aviso', intval($dups));
        return; // no marcar como ok: se reintentará cuando se resuelvan
    }

    // 3) Quitar el índice normal 'codigo' si existe y crear el UNIQUE.
    $tiene_key = false;
    foreach ((array) $indices as $idx) {
        if (isset($idx['Key_name']) && $idx['Key_name'] === 'codigo') {
            $tiene_key = true;
            break;
        }
    }
    if ($tiene_key) {
        $wpdb->query("ALTER TABLE $t_doc DROP INDEX codigo");
    }
    $wpdb->query("ALTER TABLE $t_doc ADD UNIQUE KEY codigo_unico (codigo)");

    update_option('gi_codigo_unico', 'ok');
}
add_action('admin_init', 'gi_asegurar_codigo_unico', 3);

/**
 * Aviso si se detectaron códigos duplicados (bloquea la restricción UNIQUE).
 */
function gi_aviso_codigo_duplicado() {
    $n = intval(get_option('gi_codigo_duplicado_aviso', 0));
    if ($n <= 0 || !gi_usuario_puede_administrar()) {
        return;
    }
    printf(
        '<div class="notice notice-warning"><p>%s</p></div>',
        esc_html(
            'Gestor Institucional: se detectaron ' . $n . ' código(s) de documento repetidos. '
            . 'Revísalos y renómbralos para que sean únicos; hasta entonces no se puede activar la protección '
            . 'que impide códigos duplicados.'
        )
    );
    delete_option('gi_codigo_duplicado_aviso');
}
add_action('admin_notices', 'gi_aviso_codigo_duplicado');

/**
 * Aviso puntual en el panel cuando la migración movió archivos.
 */
function gi_aviso_migracion_v2() {
    $movidos = intval(get_option('gi_migracion_v2_movidos', 0));
    if ($movidos <= 0 || !gi_usuario_puede_administrar()) {
        return;
    }
    printf(
        '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
        esc_html(
            'Gestor Institucional: se protegieron ' . $movidos . ' archivo(s). '
            . 'Ahora solo se pueden abrir con sesión iniciada; el enlace directo quedó cerrado.'
        )
    );
    delete_option('gi_migracion_v2_movidos');
}
add_action('admin_notices', 'gi_aviso_migracion_v2');
