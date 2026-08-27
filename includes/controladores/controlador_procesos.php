<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Controlador de Procesos (nivel 1).
 */

function gi_procesar_crear_proceso() {
    if (!isset($_POST['gi_guardar_proceso'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    if (!isset($_POST['gi_proceso_nonce']) || !wp_verify_nonce($_POST['gi_proceso_nonce'], 'gi_guardar_proceso')) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }

    $nombre = isset($_POST['nombre_proceso']) ? gi_sanitizar_texto($_POST['nombre_proceso']) : '';
    $descripcion = isset($_POST['descripcion_proceso']) ? gi_sanitizar_descripcion($_POST['descripcion_proceso']) : '';

    if ($nombre === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes escribir el nombre del proceso.');
    }
    $choque = gi_existe_proceso($nombre);
    if ($choque) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Ese proceso ya existe',
            'mensaje' => 'Ya hay un proceso registrado como <strong>' . esc_html($choque['nombre']) . '</strong>. '
                . 'No se distinguen mayúsculas, acentos ni espacios de más, así que escribe un nombre diferente.',
        );
    }
    if (!gi_crear_proceso($nombre, $descripcion)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo guardar el proceso.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Proceso guardado correctamente.');
}

function gi_procesar_actualizar_proceso() {
    if (!isset($_POST['gi_actualizar_proceso'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para actualizar procesos.');
    }
    $proceso_id = isset($_POST['proceso_id_editar']) ? intval($_POST['proceso_id_editar']) : 0;
    if ($proceso_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Proceso no válido.');
    }
    if (!isset($_POST['gi_actualizar_proceso_nonce']) || !wp_verify_nonce($_POST['gi_actualizar_proceso_nonce'], 'gi_actualizar_proceso_' . $proceso_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la actualización.');
    }

    // Confirmación escrita: debe coincidir el nombre ACTUAL (validado en
    // servidor, no solo en el navegador).
    $gi_actual = gi_obtener_proceso_por_id($proceso_id);
    if (!$gi_actual) {
        return array('tipo' => 'error', 'mensaje' => 'El registro no existe o ya fue eliminado.');
    }
    $gi_ok = gi_validar_confirmacion_escrita($gi_actual['nombre']);
    if ($gi_ok !== true) {
        return array('tipo' => 'error', 'titulo' => 'Edición cancelada', 'mensaje' => $gi_ok);
    }
    $nombre = isset($_POST['nombre_proceso']) ? gi_sanitizar_texto($_POST['nombre_proceso']) : '';
    $descripcion = isset($_POST['descripcion_proceso']) ? gi_sanitizar_descripcion($_POST['descripcion_proceso']) : '';
    if ($nombre === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes escribir el nombre del proceso.');
    }
    $choque = gi_existe_proceso($nombre, $proceso_id);
    if ($choque) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Ese nombre ya está en uso',
            'mensaje' => 'Otro proceso ya se llama <strong>' . esc_html($choque['nombre']) . '</strong>. '
                . 'Elige un nombre distinto para este.',
        );
    }
    if (!gi_actualizar_proceso($proceso_id, $nombre, $descripcion)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo actualizar el proceso.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Proceso actualizado correctamente.');
}

function gi_procesar_eliminar_proceso() {
    if (!isset($_POST['gi_eliminar_proceso'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para eliminar procesos.');
    }
    $proceso_id = isset($_POST['proceso_id_eliminar']) ? intval($_POST['proceso_id_eliminar']) : 0;
    if ($proceso_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Proceso no válido.');
    }
    if (!isset($_POST['gi_eliminar_proceso_nonce']) || !wp_verify_nonce($_POST['gi_eliminar_proceso_nonce'], 'gi_eliminar_proceso_' . $proceso_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la eliminación.');
    }
    // Resumen real de lo que se va a perder, contado en la base de datos.
    $resumen = gi_resumen_eliminacion('proceso', $proceso_id);
    if (!$resumen) {
        return array('tipo' => 'error', 'mensaje' => 'El proceso no existe o ya fue eliminado.');
    }

    // Tercera puerta: el nombre escrito debe coincidir exacto.
    $valido = gi_validar_confirmacion_escrita($resumen['nombre']);
    if ($valido !== true) {
        return array('tipo' => 'error', 'titulo' => 'Eliminación cancelada', 'mensaje' => $valido);
    }

    if (!gi_eliminar_proceso($proceso_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo eliminar el proceso.');
    }

    return array(
        'tipo' => 'success',
        'mensaje' => 'Proceso <strong>' . esc_html($resumen['nombre']) . '</strong> eliminado. '
            . esc_html(gi_texto_impacto($resumen)),
    );
}
