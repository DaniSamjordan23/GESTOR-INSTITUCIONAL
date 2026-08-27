<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Controlador de Documentos (nivel 5).
 *
 * Crear documento (genera código automático + archivo vigente), renombrar, y
 * sustituir archivo (sube versión). No hay eliminación por diseño.
 */

/**
 * Crear un documento dentro de un par tipo-departamento.
 */
function gi_procesar_crear_documento() {
    if (!isset($_POST['gi_guardar_documento'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    if (!isset($_POST['gi_documento_nonce']) || !wp_verify_nonce($_POST['gi_documento_nonce'], 'gi_guardar_documento')) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }

    $tipo_departamento_id = isset($_POST['documento_tipo_departamento_id']) ? intval($_POST['documento_tipo_departamento_id']) : 0;
    $nombre = isset($_POST['nombre_documento']) ? gi_sanitizar_texto($_POST['nombre_documento']) : '';

    if ($tipo_departamento_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Debes seleccionar el departamento y el tipo de documento.');
    }
    if ($nombre === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes escribir el nombre del documento.');
    }

    $par = gi_obtener_par_tipo_departamento($tipo_departamento_id);
    if (!$par) {
        return array('tipo' => 'error', 'mensaje' => 'La combinación de tipo y departamento no es válida.');
    }

    // Un documento = un archivo. El archivo es obligatorio al crear.
    if (empty($_FILES['archivo_documento']) || !isset($_FILES['archivo_documento']['name'])
        || $_FILES['archivo_documento']['name'] === ''
        || intval($_FILES['archivo_documento']['error']) === UPLOAD_ERR_NO_FILE) {
        return array('tipo' => 'error', 'mensaje' => 'Debes adjuntar el archivo del documento.');
    }

    $archivo = gi_guardar_archivo_subido($_FILES['archivo_documento']);
    if (isset($archivo['error'])) {
        return array('tipo' => 'error', 'mensaje' => $archivo['error']);
    }

    $resultado = gi_crear_documento($tipo_departamento_id, $nombre, $archivo);
    if (!$resultado) {
        gi_borrar_archivo_fisico($archivo['ruta']);
        return array('tipo' => 'error', 'mensaje' => 'No se pudo guardar el documento.');
    }

    return array('tipo' => 'success', 'mensaje' => 'Documento creado con el código ' . esc_html($resultado['codigo']) . '.');
}

/**
 * Renombrar un documento (no toca el código ni el correlativo).
 */
function gi_procesar_renombrar_documento() {
    if (!isset($_POST['gi_renombrar_documento'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    $documento_id = isset($_POST['documento_id_editar']) ? intval($_POST['documento_id_editar']) : 0;
    if ($documento_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Documento no válido.');
    }
    if (!isset($_POST['gi_renombrar_documento_nonce']) || !wp_verify_nonce($_POST['gi_renombrar_documento_nonce'], 'gi_renombrar_documento_' . $documento_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }
    $nombre = isset($_POST['nombre_documento']) ? gi_sanitizar_texto($_POST['nombre_documento']) : '';
    if ($nombre === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes escribir el nombre del documento.');
    }

    // Confirmación escrita: debe coincidir el nombre ACTUAL del documento.
    $gi_actual = gi_obtener_documento_por_id($documento_id);
    if (!$gi_actual) {
        return array('tipo' => 'error', 'mensaje' => 'El documento no existe o ya fue eliminado.');
    }
    $gi_ok = gi_validar_confirmacion_escrita($gi_actual['nombre']);
    if ($gi_ok !== true) {
        return array('tipo' => 'error', 'titulo' => 'Edición cancelada', 'mensaje' => $gi_ok);
    }

    if (!gi_renombrar_documento($documento_id, $nombre)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo actualizar el nombre.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Nombre del documento actualizado. El código se mantiene.');
}

/**
 * Sustituir el archivo vigente de un documento (sube versión).
 */
function gi_procesar_sustituir_archivo() {
    if (!isset($_POST['gi_sustituir_archivo'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    $documento_id = isset($_POST['documento_id_editar']) ? intval($_POST['documento_id_editar']) : 0;
    if ($documento_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Documento no válido.');
    }
    if (!isset($_POST['gi_sustituir_archivo_nonce']) || !wp_verify_nonce($_POST['gi_sustituir_archivo_nonce'], 'gi_sustituir_archivo_' . $documento_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }

    $doc = gi_obtener_documento_por_id($documento_id);
    if (!$doc) {
        return array('tipo' => 'error', 'mensaje' => 'El documento no existe.');
    }

    if (empty($_FILES['archivo_documento']) || intval($_FILES['archivo_documento']['error']) === UPLOAD_ERR_NO_FILE) {
        return array('tipo' => 'error', 'mensaje' => 'Debes seleccionar el nuevo archivo.');
    }

    $archivo = gi_guardar_archivo_subido($_FILES['archivo_documento']);
    if (isset($archivo['error'])) {
        return array('tipo' => 'error', 'mensaje' => $archivo['error']);
    }

    $ruta_anterior = isset($doc['archivo_ruta']) ? $doc['archivo_ruta'] : '';

    $resultado = gi_sustituir_archivo_documento($documento_id, $archivo);
    if (!$resultado) {
        gi_borrar_archivo_fisico($archivo['ruta']);
        return array('tipo' => 'error', 'mensaje' => 'No se pudo sustituir el archivo.');
    }

    // Por ahora no se conserva histórico: borrar el archivo físico anterior.
    if ($ruta_anterior && $ruta_anterior !== $archivo['ruta']) {
        gi_borrar_archivo_fisico($ruta_anterior);
    }

    return array('tipo' => 'success', 'mensaje' => 'Archivo sustituido. El documento pasó a la versión ' . intval($resultado['version']) . '. El código se mantiene.');
}
