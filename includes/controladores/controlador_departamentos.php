<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Controlador de Departamentos / servicios (nivel 3).
 * La sigla es obligatoria y única entre departamentos activos.
 */

function gi_procesar_crear_departamento() {
    if (!isset($_POST['gi_guardar_departamento'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    if (!isset($_POST['gi_departamento_nonce']) || !wp_verify_nonce($_POST['gi_departamento_nonce'], 'gi_guardar_departamento')) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }

    $subdireccion_id = isset($_POST['departamento_subdireccion_id']) ? intval($_POST['departamento_subdireccion_id']) : 0;
    $nombre = isset($_POST['nombre_departamento']) ? gi_sanitizar_texto($_POST['nombre_departamento']) : '';
    $sigla = isset($_POST['sigla_departamento']) ? gi_sanitizar_texto($_POST['sigla_departamento']) : '';
    $descripcion = isset($_POST['descripcion_departamento']) ? gi_sanitizar_descripcion($_POST['descripcion_departamento']) : '';

    if ($subdireccion_id <= 0 || $nombre === '' || $sigla === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes elegir una subdirección y escribir el nombre y la sigla del departamento.');
    }
    if (gi_normalizar_sigla($sigla) === '') {
        return array('tipo' => 'error', 'mensaje' => 'La sigla debe contener al menos una letra o número.');
    }
    if (gi_existe_sigla_departamento($sigla)) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Esa sigla ya está ocupada',
            'mensaje' => 'La sigla <strong>' . esc_html(gi_normalizar_sigla($sigla)) . '</strong> ya la usa otro departamento. '
                . 'Cada sigla debe ser única porque forma parte del código de los documentos.',
        );
    }
    $choque = gi_existe_departamento_en_subdireccion($subdireccion_id, $nombre);
    if ($choque) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Ese departamento ya existe aquí',
            'mensaje' => 'Esta subdirección ya tiene un departamento llamado <strong>' . esc_html($choque['nombre']) . '</strong> '
                . '(sigla <strong>' . esc_html($choque['sigla']) . '</strong>). '
                . 'Puedes usar ese mismo nombre en otra subdirección, pero no dos veces en la misma.',
        );
    }
    if (!gi_crear_departamento($subdireccion_id, $nombre, $sigla, $descripcion)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo guardar el departamento.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Departamento guardado correctamente con la sigla ' . esc_html(gi_normalizar_sigla($sigla)) . '.');
}

function gi_procesar_actualizar_departamento() {
    if (!isset($_POST['gi_actualizar_departamento'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para actualizar departamentos.');
    }
    $departamento_id = isset($_POST['departamento_id_editar']) ? intval($_POST['departamento_id_editar']) : 0;
    if ($departamento_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Departamento no válido.');
    }
    if (!isset($_POST['gi_actualizar_departamento_nonce']) || !wp_verify_nonce($_POST['gi_actualizar_departamento_nonce'], 'gi_actualizar_departamento_' . $departamento_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la actualización.');
    }

    // Confirmación escrita: debe coincidir el nombre ACTUAL (validado en
    // servidor, no solo en el navegador).
    $gi_actual = gi_obtener_departamento_por_id($departamento_id);
    if (!$gi_actual) {
        return array('tipo' => 'error', 'mensaje' => 'El registro no existe o ya fue eliminado.');
    }
    $gi_ok = gi_validar_confirmacion_escrita($gi_actual['nombre']);
    if ($gi_ok !== true) {
        return array('tipo' => 'error', 'titulo' => 'Edición cancelada', 'mensaje' => $gi_ok);
    }
    // La subdirección NO se puede cambiar al editar: se fuerza la original,
    // ignorando lo que llegue en el POST (defensa ante manipulación).
    $gi_dep_actual = gi_obtener_departamento_por_id($departamento_id);
    $subdireccion_id = $gi_dep_actual ? intval($gi_dep_actual['subdireccion_id']) : 0;
    $nombre = isset($_POST['nombre_departamento']) ? gi_sanitizar_texto($_POST['nombre_departamento']) : '';
    $sigla = isset($_POST['sigla_departamento']) ? gi_sanitizar_texto($_POST['sigla_departamento']) : '';
    $descripcion = isset($_POST['descripcion_departamento']) ? gi_sanitizar_descripcion($_POST['descripcion_departamento']) : '';

    if ($subdireccion_id <= 0 || $nombre === '' || $sigla === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes elegir una subdirección y escribir el nombre y la sigla del departamento.');
    }
    if (gi_normalizar_sigla($sigla) === '') {
        return array('tipo' => 'error', 'mensaje' => 'La sigla debe contener al menos una letra o número.');
    }
    if (gi_existe_sigla_departamento($sigla, $departamento_id)) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Esa sigla ya está ocupada',
            'mensaje' => 'La sigla <strong>' . esc_html(gi_normalizar_sigla($sigla)) . '</strong> ya la usa otro departamento. '
                . 'Cada sigla debe ser única porque forma parte del código de los documentos.',
        );
    }
    $choque = gi_existe_departamento_en_subdireccion($subdireccion_id, $nombre, $departamento_id);
    if ($choque) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Ese nombre ya está en uso aquí',
            'mensaje' => 'Otro departamento de esta subdirección ya se llama <strong>' . esc_html($choque['nombre']) . '</strong> '
                . '(sigla <strong>' . esc_html($choque['sigla']) . '</strong>).',
        );
    }
    if (!gi_actualizar_departamento($departamento_id, $subdireccion_id, $nombre, $sigla, $descripcion)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo actualizar el departamento.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Departamento actualizado correctamente.');
}

function gi_procesar_eliminar_departamento() {
    if (!isset($_POST['gi_eliminar_departamento'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para eliminar departamentos.');
    }
    $departamento_id = isset($_POST['departamento_id_eliminar']) ? intval($_POST['departamento_id_eliminar']) : 0;
    if ($departamento_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Departamento no válido.');
    }
    if (!isset($_POST['gi_eliminar_departamento_nonce']) || !wp_verify_nonce($_POST['gi_eliminar_departamento_nonce'], 'gi_eliminar_departamento_' . $departamento_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la eliminación.');
    }
    $resumen = gi_resumen_eliminacion('departamento', $departamento_id);
    if (!$resumen) {
        return array('tipo' => 'error', 'mensaje' => 'El departamento no existe o ya fue eliminado.');
    }

    $valido = gi_validar_confirmacion_escrita($resumen['nombre']);
    if ($valido !== true) {
        return array('tipo' => 'error', 'titulo' => 'Eliminación cancelada', 'mensaje' => $valido);
    }

    if (!gi_eliminar_departamento($departamento_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo eliminar el departamento.');
    }

    return array(
        'tipo' => 'success',
        'mensaje' => 'Departamento <strong>' . esc_html($resumen['nombre']) . '</strong> eliminado. '
            . esc_html(gi_texto_impacto($resumen)),
    );
}
