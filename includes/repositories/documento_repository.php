<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Repositorio de Documentos (nivel 5).
 *
 * Cada documento cuelga de un par tipo-departamento y lleva:
 *  - codigo: SIGLATIPO-SIGLADEPTO-CORRELATIVO (ej. M-CM-1), permanente.
 *  - correlativo: número secuencial DENTRO de ese par, permanente.
 *  - version: entero desde 1. Al sustituir archivo, sube. El código no cambia.
 *
 * Regla del correlativo (acordada): ascendente y permanente. Al calcular el
 * siguiente se toma MAX(correlativo)+1 del par (contando también documentos
 * inactivos), de modo que un número usado nunca se reasigna.
 */

/**
 * Siguiente correlativo para un par tipo-departamento.
 * Cuenta sobre TODOS los documentos del par (activos e inactivos) para que un
 * número dado de baja no se reutilice.
 */
function gi_siguiente_correlativo($tipo_departamento_id) {
    global $wpdb;
    $tipo_departamento_id = intval($tipo_departamento_id);
    if ($tipo_departamento_id <= 0) {
        return 0;
    }
    $t_doc = gi_tabla('documentos');
    $max = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT MAX(correlativo) FROM $t_doc WHERE tipo_departamento_id = %d",
            $tipo_departamento_id
        )
    );
    return intval($max) + 1;
}

/**
 * Construir el texto del código a partir de las siglas y el correlativo.
 * Formato: SIGLATIPO-SIGLADEPTO-CORRELATIVO
 */
function gi_formato_codigo($sigla_tipo, $sigla_departamento, $correlativo) {
    return strtoupper($sigla_tipo) . '-' . strtoupper($sigla_departamento) . '-' . intval($correlativo);
}

/**
 * Crear un documento dentro de un par tipo-departamento.
 * Genera el código automáticamente. $archivo es un array opcional con los
 * datos del archivo vigente.
 * Devuelve array('id'=>, 'codigo'=>) o false.
 */
function gi_crear_documento($tipo_departamento_id, $nombre, $archivo = array()) {
    global $wpdb;
    $tipo_departamento_id = intval($tipo_departamento_id);
    $nombre = gi_sanitizar_texto($nombre);
    if ($tipo_departamento_id <= 0 || $nombre === '') {
        return false;
    }

    $par = gi_obtener_par_tipo_departamento($tipo_departamento_id);
    if (!$par) {
        return false;
    }

    $correlativo = 0; // se calcula dentro del bucle de inserción
    $codigo = '';

    $datos = array(
        'tipo_departamento_id' => $tipo_departamento_id,
        'codigo' => $codigo,
        'correlativo' => $correlativo,
        'nombre' => $nombre,
        'version' => 1,
        'estado' => 1,
        'fecha_creacion' => current_time('mysql'),
    );
    $formatos = array('%d', '%s', '%d', '%s', '%d', '%d', '%s');

    if (!empty($archivo) && is_array($archivo)) {
        $datos['archivo_nombre_original'] = isset($archivo['nombre_original']) ? $archivo['nombre_original'] : null;
        $datos['archivo_nombre_guardado'] = isset($archivo['nombre_guardado']) ? $archivo['nombre_guardado'] : null;
        $datos['archivo_ruta'] = isset($archivo['ruta']) ? $archivo['ruta'] : null;
        $datos['archivo_extension'] = isset($archivo['extension']) ? $archivo['extension'] : null;
        $datos['archivo_tipo'] = isset($archivo['tipo']) ? $archivo['tipo'] : null;
        $datos['archivo_tamano'] = isset($archivo['tamano']) ? intval($archivo['tamano']) : null;
        array_push($formatos, '%s', '%s', '%s', '%s', '%s', '%d');
    }

    $t_doc = gi_tabla('documentos');

    // Reintento ante colisión de código. Con la restricción UNIQUE activa, si
    // dos creaciones simultáneas calcularan el mismo correlativo, la base
    // rechaza la segunda; aquí se recalcula y se reintenta, de modo que el
    // usuario siempre obtiene un código válido en vez de un error.
    $intentos = 0;
    do {
        $correlativo = gi_siguiente_correlativo($tipo_departamento_id);
        $codigo = gi_formato_codigo($par['sigla_tipo'], $par['sigla_departamento'], $correlativo);

        $datos['correlativo'] = $correlativo;
        $datos['codigo'] = $codigo;

        // Silenciar el error de MySQL para poder detectar el duplicado sin ruido.
        $mostrar_errores = $wpdb->hide_errors();
        $ok = $wpdb->insert($t_doc, $datos, $formatos);
        $wpdb->show_errors($mostrar_errores);

        if ($ok !== false) {
            return array('id' => intval($wpdb->insert_id), 'codigo' => $codigo);
        }

        // ¿Fue por código duplicado? Reintentar. Si es otro error, abortar.
        $es_duplicado = (stripos($wpdb->last_error, 'duplicate') !== false);
        $intentos++;
    } while ($es_duplicado && $intentos < 5);

    return false;
}

/**
 * Documentos de un par tipo-departamento.
 */
function gi_obtener_documentos_por_par($tipo_departamento_id) {
    global $wpdb;
    $tipo_departamento_id = intval($tipo_departamento_id);
    if ($tipo_departamento_id <= 0) {
        return array();
    }
    $t_doc = gi_tabla('documentos');
    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $t_doc WHERE tipo_departamento_id = %d AND estado = 1
             ORDER BY correlativo ASC",
            $tipo_departamento_id
        ),
        ARRAY_A
    );
}

/**
 * Un documento activo por ID.
 */
function gi_obtener_documento_por_id($documento_id) {
    global $wpdb;
    $documento_id = intval($documento_id);
    if ($documento_id <= 0) {
        return null;
    }
    $t_doc = gi_tabla('documentos');
    return $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM $t_doc WHERE id = %d AND estado = 1", $documento_id),
        ARRAY_A
    );
}

/**
 * Renombrar un documento. NO toca el código ni el correlativo.
 */
function gi_renombrar_documento($documento_id, $nombre) {
    global $wpdb;
    $documento_id = intval($documento_id);
    $nombre = gi_sanitizar_texto($nombre);
    if ($documento_id <= 0 || $nombre === '') {
        return false;
    }
    $t_doc = gi_tabla('documentos');
    $ok = $wpdb->update(
        $t_doc,
        array('nombre' => $nombre, 'fecha_actualizacion' => current_time('mysql')),
        array('id' => $documento_id, 'estado' => 1),
        array('%s', '%s'),
        array('%d', '%d')
    );
    return $ok !== false;
}

/**
 * Sustituir el archivo vigente de un documento.
 *
 * Comportamiento acordado (versión simplificada): sube el número de versión y
 * reemplaza los datos del archivo. NO se conserva el histórico por ahora (la
 * tabla gi_versiones existe pero no se escribe todavía). El código y el
 * correlativo permanecen intactos.
 */
function gi_sustituir_archivo_documento($documento_id, $archivo) {
    global $wpdb;
    $documento_id = intval($documento_id);
    if ($documento_id <= 0 || empty($archivo) || !is_array($archivo)) {
        return false;
    }

    $doc = gi_obtener_documento_por_id($documento_id);
    if (!$doc) {
        return false;
    }

    $nueva_version = intval($doc['version']) + 1;

    $t_doc = gi_tabla('documentos');
    $ok = $wpdb->update(
        $t_doc,
        array(
            'version' => $nueva_version,
            'archivo_nombre_original' => isset($archivo['nombre_original']) ? $archivo['nombre_original'] : null,
            'archivo_nombre_guardado' => isset($archivo['nombre_guardado']) ? $archivo['nombre_guardado'] : null,
            'archivo_ruta' => isset($archivo['ruta']) ? $archivo['ruta'] : null,
            'archivo_extension' => isset($archivo['extension']) ? $archivo['extension'] : null,
            'archivo_tipo' => isset($archivo['tipo']) ? $archivo['tipo'] : null,
            'archivo_tamano' => isset($archivo['tamano']) ? intval($archivo['tamano']) : null,
            'fecha_actualizacion' => current_time('mysql'),
        ),
        array('id' => $documento_id, 'estado' => 1),
        array('%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s'),
        array('%d', '%d')
    );

    if ($ok === false) {
        return false;
    }
    return array('version' => $nueva_version);
}

/**
 * NOTA: no hay función para eliminar documentos.
 * Por diseño (punto 15 de la propuesta), un documento no se elimina
 * definitivamente desde el gestor. Solo se renombra o se le sustituye el
 * archivo. Si en el futuro se requiere baja lógica administrativa, se añadirá
 * aquí de forma explícita.
 */

/* =========================================================
   PROTECCIÓN: contar documentos que dependen de cada nivel
   ---------------------------------------------------------
   Los documentos no se eliminan y sus códigos son permanentes. Por eso no se
   permite borrar ningún nivel superior que todavía contenga documentos: sería
   ocultarlos por la puerta de atrás. Estas funciones dicen cuántos hay para
   poder avisar con detalle y bloquear la acción.
   ========================================================= */

/**
 * Documentos activos de una relación tipo-departamento concreta.
 */
function gi_contar_documentos_de_par($par_id) {
    global $wpdb;
    $par_id = intval($par_id);
    if ($par_id <= 0) {
        return 0;
    }
    $t_doc = gi_tabla('documentos');
    return intval($wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM $t_doc WHERE tipo_departamento_id = %d AND estado = 1", $par_id)
    ));
}

/**
 * Documentos activos de un tipo, sumando TODOS los departamentos donde se usa.
 */
function gi_contar_documentos_de_tipo($tipo_id) {
    global $wpdb;
    $tipo_id = intval($tipo_id);
    if ($tipo_id <= 0) {
        return 0;
    }
    $t_doc = gi_tabla('documentos');
    $t_td = gi_tabla('tipo_departamento');
    return intval($wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $t_doc doc
             INNER JOIN $t_td td ON doc.tipo_departamento_id = td.id
             WHERE td.tipo_documento_id = %d AND doc.estado = 1",
            $tipo_id
        )
    ));
}

/**
 * Departamentos (activos) que tienen asignado un tipo.
 */
function gi_departamentos_con_tipo($tipo_id) {
    global $wpdb;
    $tipo_id = intval($tipo_id);
    if ($tipo_id <= 0) {
        return array();
    }
    $t_td = gi_tabla('tipo_departamento');
    $t_dep = gi_tabla('departamentos');
    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT d.id, d.nombre, d.sigla
             FROM $t_td td
             INNER JOIN $t_dep d ON td.departamento_id = d.id
             WHERE td.tipo_documento_id = %d AND td.estado = 1 AND d.estado = 1
             ORDER BY d.nombre ASC",
            $tipo_id
        ),
        ARRAY_A
    );
}

/**
 * Documentos activos de un departamento (de todos sus tipos).
 */
function gi_contar_documentos_de_departamento($departamento_id) {
    global $wpdb;
    $departamento_id = intval($departamento_id);
    if ($departamento_id <= 0) {
        return 0;
    }
    $t_doc = gi_tabla('documentos');
    $t_td = gi_tabla('tipo_departamento');
    return intval($wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $t_doc doc
             INNER JOIN $t_td td ON doc.tipo_departamento_id = td.id
             WHERE td.departamento_id = %d AND doc.estado = 1",
            $departamento_id
        )
    ));
}

/**
 * Documentos activos de una subdirección (de todos sus departamentos).
 */
function gi_contar_documentos_de_subdireccion($subdireccion_id) {
    global $wpdb;
    $subdireccion_id = intval($subdireccion_id);
    if ($subdireccion_id <= 0) {
        return 0;
    }
    $t_doc = gi_tabla('documentos');
    $t_td = gi_tabla('tipo_departamento');
    $t_dep = gi_tabla('departamentos');
    return intval($wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $t_doc doc
             INNER JOIN $t_td td ON doc.tipo_departamento_id = td.id
             INNER JOIN $t_dep d ON td.departamento_id = d.id
             WHERE d.subdireccion_id = %d AND doc.estado = 1",
            $subdireccion_id
        )
    ));
}

/**
 * Documentos activos de un proceso (de toda su rama).
 */
function gi_contar_documentos_de_proceso($proceso_id) {
    global $wpdb;
    $proceso_id = intval($proceso_id);
    if ($proceso_id <= 0) {
        return 0;
    }
    $t_doc = gi_tabla('documentos');
    $t_td = gi_tabla('tipo_departamento');
    $t_dep = gi_tabla('departamentos');
    $t_sub = gi_tabla('subdirecciones');
    return intval($wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $t_doc doc
             INNER JOIN $t_td td ON doc.tipo_departamento_id = td.id
             INNER JOIN $t_dep d ON td.departamento_id = d.id
             INNER JOIN $t_sub s ON d.subdireccion_id = s.id
             WHERE s.proceso_id = %d AND doc.estado = 1",
            $proceso_id
        )
    ));
}
