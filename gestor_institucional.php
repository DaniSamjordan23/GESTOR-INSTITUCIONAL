<?php
/**
 * Plugin Name: Gestor Institucional
 * Description: Gestor documental institucional con jerarquía Proceso → Subdirección → Departamento → Tipo de documento → Documento, códigos automáticos y control de versiones.
 * Version: 2.16.6
 * Author: —
 * Text Domain: gestor-institucional
 *
 * NOTA DE CONVIVENCIA:
 * Este plugin usa el prefijo interno "gi_" (funciones) y "gi_" (tablas), por lo
 * que puede instalarse junto al gestor anterior ("gd_") sin colisiones. Son dos
 * plugins independientes.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Constantes base del plugin.
 */
define('GI_VERSION', '2.16.6');
define('GI_PLUGIN_FILE', __FILE__);
define('GI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GI_PREFIJO_TABLA', 'gi_');

/**
 * Carga de dependencias.
 */
require_once GI_PLUGIN_DIR . 'includes/database.php';
require_once GI_PLUGIN_DIR . 'includes/helpers.php';
require_once GI_PLUGIN_DIR . 'includes/roles.php';
require_once GI_PLUGIN_DIR . 'includes/eliminacion.php';
require_once GI_PLUGIN_DIR . 'includes/upload_handler.php';
require_once GI_PLUGIN_DIR . 'includes/descargas.php';
require_once GI_PLUGIN_DIR . 'includes/migracion.php';
require_once GI_PLUGIN_DIR . 'includes/activator.php';

// Repositorios (capa de datos).
require_once GI_PLUGIN_DIR . 'includes/repositories/proceso_repository.php';
require_once GI_PLUGIN_DIR . 'includes/repositories/subdireccion_repository.php';
require_once GI_PLUGIN_DIR . 'includes/repositories/departamento_repository.php';
require_once GI_PLUGIN_DIR . 'includes/repositories/tipo_documento_repository.php';
require_once GI_PLUGIN_DIR . 'includes/repositories/documento_repository.php';
require_once GI_PLUGIN_DIR . 'includes/repositories/arbol_repository.php';

// Portal público (frontend).
require_once GI_PLUGIN_DIR . 'includes/frontend/portal.php';
require_once GI_PLUGIN_DIR . 'includes/frontend/portal_suscriptor.php';

// Separación de roles: el suscriptor solo ve su página, nunca wp-admin.
require_once GI_PLUGIN_DIR . 'includes/seguridad.php';

// Controladores.
require_once GI_PLUGIN_DIR . 'includes/controladores/controlador_procesos.php';
require_once GI_PLUGIN_DIR . 'includes/controladores/controlador_subdirecciones.php';
require_once GI_PLUGIN_DIR . 'includes/controladores/controlador_departamentos.php';
require_once GI_PLUGIN_DIR . 'includes/controladores/controlador_tipos.php';
require_once GI_PLUGIN_DIR . 'includes/controladores/controlador_asignaciones.php';
require_once GI_PLUGIN_DIR . 'includes/controladores/controlador_documentos.php';

// Interfaz de administración.
if (is_admin()) {
    require_once GI_PLUGIN_DIR . 'includes/recursos_admin.php';
    require_once GI_PLUGIN_DIR . 'includes/admin_menu.php';
}

/**
 * Activación: crea las tablas.
 */
register_activation_hook(__FILE__, 'gi_activar_plugin');

/**
 * En cada carga del admin, verifica que el esquema esté al día (idempotente).
 */
add_action('admin_init', 'gi_verificar_esquema', 1);
