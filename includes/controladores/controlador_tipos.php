<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Controlador del catálogo de Tipos de documento.
 * La sigla es propia y única en el catálogo. El nombre también es único.
 */

function gi_procesar_crear_tipo() {
    if (!isset($_POST['gi_guardar_tipo'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    if (!isset($_POST['gi_tipo_nonce']) || !wp_verify_nonce($_POST['gi_tipo_nonce'], 'gi_guardar_tipo')) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }

    $nombre = isset($_POST['nombre_tipo']) ? gi_sanitizar_texto($_POST['nombre_tipo']) : '';
    $sigla = isset($_POST['sigla_tipo']) ? gi_sanitizar_texto($_POST['sigla_tipo']) : '';
    $descripcion = isset($_POST['descripcion_tipo']) ? gi_sanitizar_descripcion($_POST['descripcion_tipo']) : '';

    if ($nombre === '' || $sigla === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes escribir el nombre y la sigla del tipo de documento.');
    }
    if (gi_normalizar_sigla($sigla) === '') {
        return array('tipo' => 'error', 'mensaje' => 'La sigla debe contener al menos una letra o número.');
    }
    if (gi_existe_nombre_tipo($nombre)) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Ese tipo ya existe',
            'mensaje' => 'El catálogo ya tiene un tipo de documento con ese nombre.',
        );
    }
    if (gi_existe_sigla_tipo($sigla)) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Esa sigla ya está ocupada',
            'mensaje' => 'La sigla <strong>' . esc_html(gi_normalizar_sigla($sigla)) . '</strong> ya la usa otro tipo de documento.',
        );
    }
    if (!gi_crear_tipo_documento($nombre, $sigla, $descripcion)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo guardar el tipo de documento.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Tipo de documento guardado con la sigla ' . esc_html(gi_normalizar_sigla($sigla)) . '.');
}

function gi_procesar_actualizar_tipo() {
    if (!isset($_POST['gi_actualizar_tipo'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para actualizar tipos de documento.');
    }
    $tipo_id = isset($_POST['tipo_id_editar']) ? intval($_POST['tipo_id_editar']) : 0;
    if ($tipo_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Tipo de documento no válido.');
    }
    if (!isset($_POST['gi_actualizar_tipo_nonce']) || !wp_verify_nonce($_POST['gi_actualizar_tipo_nonce'], 'gi_actualizar_tipo_' . $tipo_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la actualización.');
    }

    // Confirmación escrita: debe coincidir el nombre ACTUAL (validado en
    // servidor, no solo en el navegador).
    $gi_actual = gi_obtener_tipo_documento_por_id($tipo_id);
    if (!$gi_actual) {
        return array('tipo' => 'error', 'mensaje' => 'El registro no existe o ya fue eliminado.');
    }
    $gi_ok = gi_validar_confirmacion_escrita($gi_actual['nombre']);
    if ($gi_ok !== true) {
        return array('tipo' => 'error', 'titulo' => 'Edición cancelada', 'mensaje' => $gi_ok);
    }
    $nombre = isset($_POST['nombre_tipo']) ? gi_sanitizar_texto($_POST['nombre_tipo']) : '';
    $sigla = isset($_POST['sigla_tipo']) ? gi_sanitizar_texto($_POST['sigla_tipo']) : '';
    $descripcion = isset($_POST['descripcion_tipo']) ? gi_sanitizar_descripcion($_POST['descripcion_tipo']) : '';

    if ($nombre === '' || $sigla === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes escribir el nombre y la sigla del tipo de documento.');
    }
    if (gi_normalizar_sigla($sigla) === '') {
        return array('tipo' => 'error', 'mensaje' => 'La sigla debe contener al menos una letra o número.');
    }
    if (gi_existe_nombre_tipo($nombre, $tipo_id)) {
        return array('tipo' => 'error', 'mensaje' => 'Ya existe otro tipo de documento con ese nombre.');
    }
    if (gi_existe_sigla_tipo($sigla, $tipo_id)) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Esa sigla ya está ocupada',
            'mensaje' => 'La sigla <strong>' . esc_html(gi_normalizar_sigla($sigla)) . '</strong> ya la usa otro tipo de documento.',
        );
    }
    if (!gi_actualizar_tipo_documento($tipo_id, $nombre, $sigla, $descripcion)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo actualizar el tipo de documento.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Tipo de documento actualizado correctamente.');
}

function gi_procesar_eliminar_tipo() {
    if (!isset($_POST['gi_eliminar_tipo'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para eliminar tipos de documento.');
    }
    $tipo_id = isset($_POST['tipo_id_eliminar']) ? intval($_POST['tipo_id_eliminar']) : 0;
    if ($tipo_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Tipo de documento no válido.');
    }
    if (!isset($_POST['gi_eliminar_tipo_nonce']) || !wp_verify_nonce($_POST['gi_eliminar_tipo_nonce'], 'gi_eliminar_tipo_' . $tipo_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la eliminación.');
    }
    // Protección 1: un tipo con documentos NUNCA se borra. Borrarlo ocultaría
    // los documentos de todos los departamentos que lo usan.
    $con_documentos = gi_contar_documentos_de_tipo($tipo_id);
    if ($con_documentos > 0) {
        $deps = gi_departamentos_con_tipo($tipo_id);
        $nombres = array();
        foreach ($deps as $d) {
            $nombres[] = $d['nombre'] . ' (' . $d['sigla'] . ')';
        }
        return array(
            'tipo' => 'error',
            'titulo' => 'No se puede eliminar: tiene documentos',
            'mensaje' => 'Este tipo se usa en <strong>' . count($deps) . ' departamento(s)</strong> y tiene '
                . '<strong>' . $con_documentos . ' documento(s)</strong> guardados: '
                . esc_html(implode(', ', $nombres)) . '. '
                . 'Los documentos no se eliminan y sus códigos son permanentes, así que el tipo debe conservarse. '
                . 'Si ya no lo necesitas en un departamento concreto, quítaselo desde <strong>Departamentos / Tipos</strong>.',
        );
    }

    // Protección 2: un tipo asignado a departamentos (aunque no tenga aún
    // documentos) tampoco se borra desde aquí. Quitarlo desmontaría de golpe la
    // organización de varios departamentos. Primero hay que desasignarlo.
    $deps_asignados = gi_departamentos_con_tipo($tipo_id);
    if (!empty($deps_asignados)) {
        $nombres = array();
        foreach ($deps_asignados as $d) {
            $nombres[] = $d['nombre'] . ' (' . $d['sigla'] . ')';
        }
        return array(
            'tipo' => 'error',
            'titulo' => 'No se puede eliminar: está en uso',
            'mensaje' => 'Este tipo está asignado a <strong>' . count($deps_asignados) . ' departamento(s)</strong>: '
                . esc_html(implode(', ', $nombres)) . '. '
                . 'Aunque todavía no tengan documentos, borrarlo lo quitaría de todos ellos de una vez. '
                . 'Quítaselo primero a cada departamento desde <strong>Departamentos / Tipos</strong>; '
                . 'cuando ya no esté en uso en ningún lado, podrás eliminarlo del catálogo.',
        );
    }

    // Protección 3: el tipo está libre (sin documentos y sin asignaciones). Aun
    // así, es una pieza estructural: se exige escribir su nombre exacto.
    $tipo = gi_obtener_tipo_documento_por_id($tipo_id);
    if (!$tipo) {
        return array('tipo' => 'error', 'mensaje' => 'El tipo de documento no existe o ya fue eliminado.');
    }
    $valido = gi_validar_confirmacion_escrita($tipo['nombre']);
    if ($valido !== true) {
        return array('tipo' => 'error', 'titulo' => 'Eliminación cancelada', 'mensaje' => $valido);
    }

    if (!gi_eliminar_tipo_documento($tipo_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo eliminar el tipo de documento.');
    }

    return array('tipo' => 'success', 'mensaje' => 'Tipo de documento <strong>' . esc_html($tipo['nombre']) . '</strong> eliminado del catálogo.');
}
