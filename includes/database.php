<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Esquema de base de datos del Gestor Institucional.
 * --------------------------------------------------------------------------
 * Jerarquía:
 *   Proceso → Subdirección → Departamento → (Tipo de documento) → Documento
 *
 * El Tipo de documento es un CATÁLOGO reutilizable: se asigna a varios
 * departamentos mediante la tabla puente gi_tipo_departamento (relación N:N).
 * El Documento cuelga de esa relación (tipo_departamento_id), porque su código
 * necesita la sigla del tipo Y la del departamento a la vez.
 *
 * Tablas:
 *   gi_procesos              Nivel 1
 *   gi_subdirecciones        Nivel 2  (proceso_id)
 *   gi_departamentos         Nivel 3  (subdireccion_id, sigla única)
 *   gi_tipos_documento       Catálogo (sigla propia)
 *   gi_tipo_departamento     Puente N:N (tipo_documento_id, departamento_id)
 *   gi_documentos            (tipo_departamento_id, codigo, version, archivo)
 *   gi_versiones             Preparada, vacía por ahora (histórico futuro)
 */

/**
 * Prefijo completo de una tabla del plugin.
 */
function gi_tabla($nombre) {
    global $wpdb;
    return $wpdb->prefix . GI_PREFIJO_TABLA . $nombre;
}

/**
 * ¿Existe una tabla?
 */
function gi_tabla_existe($tabla_completa) {
    global $wpdb;
    $encontrada = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $tabla_completa));
    return $encontrada === $tabla_completa;
}

/**
 * ¿Existe una columna en una tabla?
 */
function gi_columna_existe($tabla_completa, $columna) {
    global $wpdb;
    $resultado = $wpdb->get_results(
        $wpdb->prepare("SHOW COLUMNS FROM `$tabla_completa` LIKE %s", $columna)
    );
    return !empty($resultado);
}

/**
 * Crear todas las tablas del plugin. Idempotente (dbDelta).
 */
function gi_crear_tablas() {
    global $wpdb;

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();

    $t_procesos          = gi_tabla('procesos');
    $t_subdirecciones    = gi_tabla('subdirecciones');
    $t_departamentos     = gi_tabla('departamentos');
    $t_tipos_documento   = gi_tabla('tipos_documento');
    $t_tipo_departamento = gi_tabla('tipo_departamento');
    $t_documentos        = gi_tabla('documentos');
    $t_versiones         = gi_tabla('versiones');

    /**
     * Nivel 1 — Procesos.
     * Nombre único (se valida en el repositorio; aquí índice de apoyo).
     */
    $sql_procesos = "CREATE TABLE $t_procesos (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        nombre VARCHAR(190) NOT NULL,
        descripcion TEXT NULL,
        estado TINYINT(1) NOT NULL DEFAULT 1,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY estado (estado),
        KEY nombre (nombre)
    ) $charset_collate;";

    /**
     * Nivel 2 — Subdirecciones. Cuelgan de un proceso.
     */
    $sql_subdirecciones = "CREATE TABLE $t_subdirecciones (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        proceso_id BIGINT(20) UNSIGNED NOT NULL,
        nombre VARCHAR(190) NOT NULL,
        descripcion TEXT NULL,
        estado TINYINT(1) NOT NULL DEFAULT 1,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY proceso_id (proceso_id),
        KEY estado (estado),
        KEY nombre (nombre)
    ) $charset_collate;";

    /**
     * Nivel 3 — Departamentos / servicios. Cuelgan de una subdirección.
     * sigla: obligatoria y única entre departamentos activos.
     */
    $sql_departamentos = "CREATE TABLE $t_departamentos (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        subdireccion_id BIGINT(20) UNSIGNED NOT NULL,
        nombre VARCHAR(190) NOT NULL,
        sigla VARCHAR(20) NOT NULL,
        descripcion TEXT NULL,
        estado TINYINT(1) NOT NULL DEFAULT 1,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY subdireccion_id (subdireccion_id),
        KEY sigla (sigla),
        KEY estado (estado),
        KEY nombre (nombre)
    ) $charset_collate;";

    /**
     * Catálogo — Tipos de documento. Reutilizables entre departamentos.
     * sigla: propia y fija (Manual = M en todos lados).
     */
    $sql_tipos_documento = "CREATE TABLE $t_tipos_documento (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        nombre VARCHAR(190) NOT NULL,
        sigla VARCHAR(20) NOT NULL,
        descripcion TEXT NULL,
        estado TINYINT(1) NOT NULL DEFAULT 1,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY sigla (sigla),
        KEY estado (estado),
        KEY nombre (nombre)
    ) $charset_collate;";

    /**
     * Puente N:N — Un tipo asignado a un departamento.
     * El documento cuelga de esta relación. El correlativo del código cuenta
     * dentro de cada par (tipo, departamento).
     */
    $sql_tipo_departamento = "CREATE TABLE $t_tipo_departamento (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        tipo_documento_id BIGINT(20) UNSIGNED NOT NULL,
        departamento_id BIGINT(20) UNSIGNED NOT NULL,
        estado TINYINT(1) NOT NULL DEFAULT 1,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY tipo_documento_id (tipo_documento_id),
        KEY departamento_id (departamento_id),
        KEY par (tipo_documento_id, departamento_id)
    ) $charset_collate;";

    /**
     * Nivel 5 — Documentos. Cuelgan de un par tipo-departamento.
     * codigo: generado (M-CM-1), permanente. version: entero, empieza en 1.
     * correlativo: el número del código, permanente por par.
     * archivo_*: el archivo VIGENTE (uno solo por documento).
     */
    $sql_documentos = "CREATE TABLE $t_documentos (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        tipo_departamento_id BIGINT(20) UNSIGNED NOT NULL,
        codigo VARCHAR(60) NOT NULL,
        correlativo INT UNSIGNED NOT NULL DEFAULT 1,
        nombre VARCHAR(255) NOT NULL,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        archivo_nombre_original VARCHAR(255) NULL,
        archivo_nombre_guardado VARCHAR(255) NULL,
        archivo_ruta VARCHAR(255) NULL,
        archivo_extension VARCHAR(20) NULL,
        archivo_tipo VARCHAR(120) NULL,
        archivo_tamano BIGINT(20) UNSIGNED NULL,
        estado TINYINT(1) NOT NULL DEFAULT 1,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        fecha_actualizacion DATETIME NULL,
        PRIMARY KEY  (id),
        KEY tipo_departamento_id (tipo_departamento_id),
        KEY codigo (codigo),
        KEY estado (estado)
    ) $charset_collate;";

    /**
     * Histórico de versiones — PREPARADA pero sin uso por ahora.
     *
     * Decisión acordada: por ahora al sustituir el archivo solo sube el número
     * de versión del documento y el archivo anterior se reemplaza. Esta tabla
     * queda creada para que, el día que se quiera conservar el histórico, se
     * active sin migrar nada. Nada del código actual escribe aquí todavía.
     */
    $sql_versiones = "CREATE TABLE $t_versiones (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        documento_id BIGINT(20) UNSIGNED NOT NULL,
        version INT UNSIGNED NOT NULL,
        archivo_nombre_original VARCHAR(255) NULL,
        archivo_nombre_guardado VARCHAR(255) NULL,
        archivo_ruta VARCHAR(255) NULL,
        archivo_extension VARCHAR(20) NULL,
        archivo_tipo VARCHAR(120) NULL,
        archivo_tamano BIGINT(20) UNSIGNED NULL,
        fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY documento_id (documento_id)
    ) $charset_collate;";

    dbDelta($sql_procesos);
    dbDelta($sql_subdirecciones);
    dbDelta($sql_departamentos);
    dbDelta($sql_tipos_documento);
    dbDelta($sql_tipo_departamento);
    dbDelta($sql_documentos);
    dbDelta($sql_versiones);

    update_option('gi_db_version', GI_VERSION);
}
