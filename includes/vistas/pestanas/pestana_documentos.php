<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Pestaña "Documentos" — carga de documentos.
 *
 * FLUJO OBLIGATORIO Y EN CASCADA:
 *   Proceso → Subdirección → Departamento → Tipo de documento → subir
 *
 * Cada nivel se habilita solo cuando el anterior está elegido, y cada lista
 * muestra únicamente lo que cuelga de esa rama. Es a propósito: el destino de
 * un documento no se puede equivocar, porque el código que recibe es
 * permanente y los documentos no se eliminan.
 *
 * El formulario de subida aparece únicamente cuando la ruta está completa.
 */

$gi_arbol_docs = gi_obtener_arbol_documental();

// Pares tipo-departamento, con su ruta completa para poder mostrarla y
// restaurar la cadena tras subir.
$gi_pares = array();
foreach ($gi_arbol_docs as $gi_p) {
    foreach ($gi_p['subdirecciones'] as $gi_s) {
        foreach ($gi_s['departamentos'] as $gi_d) {
            foreach ($gi_d['tipos'] as $gi_t) {
                $gi_pares[intval($gi_t['par_id'])] = array(
                    'par_id'      => intval($gi_t['par_id']),
                    'proceso_id'  => intval($gi_p['id']),
                    'proceso'     => $gi_p['nombre'],
                    'sub_id'      => intval($gi_s['id']),
                    'sub'         => $gi_s['nombre'],
                    'dep_id'      => intval($gi_d['id']),
                    'dep'         => $gi_d['nombre'],
                    'dep_sigla'   => $gi_d['sigla'],
                    'tipo'        => $gi_t['nombre_tipo'],
                    'tipo_sigla'  => $gi_t['sigla_tipo'],
                    'documentos'  => $gi_t['documentos'],
                );
            }
        }
    }
}

// Destino activo (tras subir, para poder seguir cargando en el mismo sitio).
$gi_par_activo = 0;
if (isset($_POST['documento_tipo_departamento_id'])) {
    $gi_par_activo = intval($_POST['documento_tipo_departamento_id']);
} elseif (isset($_GET['doc_par'])) {
    $gi_par_activo = intval($_GET['doc_par']);
}
$gi_ruta_activa = isset($gi_pares[$gi_par_activo]) ? $gi_pares[$gi_par_activo] : null;
if (!$gi_ruta_activa) {
    $gi_par_activo = 0;
}
?>

<div id="gi-tab-documentos" class="gi-tab-contenido <?php echo $tab_activa === 'gi-tab-documentos' ? 'gi-tab-visible' : ''; ?>">

    <div class="gi-nivel-encabezado">
        <span class="gi-nivel-num"><?php echo gi_icono('subir', 18); ?></span>
        <div>
            <h2 class="gi-nivel-titulo">Cargar documentos</h2>
            <p class="gi-nivel-ayuda">Recorre la estructura hasta el tipo de documento y sube ahí todos los archivos que necesites.</p>
        </div>
        <?php echo gi_boton_limpiar('ir_documentos', 'Limpiar', false); ?>
    </div>

    <div class="gi-card">
        <?php gi_mostrar_aviso($mensaje_doc_crear); ?>
        <?php gi_mostrar_aviso($mensaje_doc_renombrar); ?>
        <?php gi_mostrar_aviso($mensaje_doc_sustituir); ?>

        <?php if (empty($procesos)) : ?>
            <p>Todavía no hay procesos. Empieza en la pestaña <strong>Procesos / Subdirecciones</strong>.</p>
        <?php elseif (empty($gi_pares)) : ?>
            <p>
                Ningún departamento tiene tipos de documento asignados todavía, así que no hay dónde guardar.
                Ve a <strong>Departamentos / Tipos</strong> y asigna al menos un tipo.
            </p>
        <?php else : ?>

            <div class="gi-destino">
                <p class="gi-paso-titulo"><span class="gi-paso-num">1</span> Elige el destino del documento</p>
                <p class="gi-destino-ayuda">Los cuatro pasos son obligatorios: cada uno se activa al completar el anterior.</p>

                <ol class="gi-ruta">
                    <li class="gi-ruta-paso">
                        <label for="gi_sel_proceso">Proceso</label>
                        <select id="gi_sel_proceso" required>
                            <option value="">Selecciona un proceso</option>
                            <?php foreach ($procesos as $gi_pr) : ?>
                                <option value="<?php echo esc_attr($gi_pr['id']); ?>"
                                    <?php selected($gi_ruta_activa ? $gi_ruta_activa['proceso_id'] : 0, intval($gi_pr['id'])); ?>>
                                    <?php echo esc_html($gi_pr['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </li>

                    <li class="gi-ruta-paso">
                        <label for="gi_sel_subdireccion">Subdirección</label>
                        <select id="gi_sel_subdireccion" required
                                data-gi-cascada-padre="gi_sel_proceso"
                                data-gi-texto-todos="Selecciona una subdirección"
                                data-gi-seleccion="<?php echo esc_attr($gi_ruta_activa ? $gi_ruta_activa['sub_id'] : ''); ?>">
                            <option value="">Primero elige el proceso</option>
                            <?php foreach ($subdirecciones as $gi_sb) : ?>
                                <option value="<?php echo esc_attr($gi_sb['id']); ?>" data-gi-padre="<?php echo esc_attr($gi_sb['proceso_id']); ?>">
                                    <?php echo esc_html($gi_sb['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="gi-ruta-vacio" id="gi-vacio-sub" hidden>
                            Este proceso no tiene subdirecciones. Créala en <strong>Procesos / Subdirecciones</strong>.
                        </p>
                    </li>

                    <li class="gi-ruta-paso">
                        <label for="gi_sel_departamento">Departamento</label>
                        <select id="gi_sel_departamento" required
                                data-gi-cascada-padre="gi_sel_subdireccion"
                                data-gi-texto-todos="Selecciona un departamento"
                                data-gi-seleccion="<?php echo esc_attr($gi_ruta_activa ? $gi_ruta_activa['dep_id'] : ''); ?>">
                            <option value="">Primero elige la subdirección</option>
                            <?php foreach ($departamentos as $gi_dp) : ?>
                                <option value="<?php echo esc_attr($gi_dp['id']); ?>" data-gi-padre="<?php echo esc_attr($gi_dp['subdireccion_id']); ?>">
                                    <?php echo esc_html($gi_dp['nombre'] . ' (' . $gi_dp['sigla'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="gi-ruta-vacio" id="gi-vacio-dep" hidden>
                            Esta subdirección no tiene departamentos. Créalo en <strong>Departamentos / Tipos</strong>.
                        </p>
                    </li>

                    <li class="gi-ruta-paso">
                        <label for="gi_sel_par">Tipo de documento</label>
                        <select id="gi_sel_par" required
                                data-gi-cascada-padre="gi_sel_departamento"
                                data-gi-texto-todos="Selecciona un tipo"
                                data-gi-seleccion="<?php echo esc_attr($gi_par_activo ? $gi_par_activo : ''); ?>">
                            <option value="">Primero elige el departamento</option>
                            <?php foreach ($gi_pares as $gi_par) : ?>
                                <option value="<?php echo esc_attr($gi_par['par_id']); ?>" data-gi-padre="<?php echo esc_attr($gi_par['dep_id']); ?>">
                                    <?php echo esc_html($gi_par['tipo'] . ' (' . $gi_par['tipo_sigla'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="gi-ruta-vacio" id="gi-vacio-par" hidden>
                            Este departamento no tiene tipos asignados. Asígnaselos en <strong>Departamentos / Tipos</strong>.
                        </p>
                    </li>
                </ol>
            </div>

            <div class="gi-sin-destino" id="gi-sin-destino">
                <?php echo gi_icono('archivo', 26); ?>
                <p>Completa los cuatro pasos para habilitar la subida.</p>
            </div>

            <?php foreach ($gi_pares as $gi_par) : ?>
                <?php $gi_siguiente = gi_siguiente_correlativo($gi_par['par_id']); ?>
                <div class="gi-panel-destino" data-gi-panel-par="<?php echo esc_attr($gi_par['par_id']); ?>" hidden>

                    <div class="gi-destino-resumen">
                        <div class="gi-destino-ruta-completa">
                            <span class="gi-destino-etiqueta">Vas a guardar en</span>
                            <span class="gi-destino-migas">
                                <?php echo esc_html($gi_par['proceso']); ?>
                                <span class="gi-miga-sep">›</span>
                                <?php echo esc_html($gi_par['sub']); ?>
                                <span class="gi-miga-sep">›</span>
                                <strong><?php echo esc_html($gi_par['dep'] . ' (' . $gi_par['dep_sigla'] . ')'); ?></strong>
                                <span class="gi-miga-sep">›</span>
                                <strong><?php echo esc_html($gi_par['tipo']); ?></strong>
                            </span>
                        </div>
                        <span class="gi-destino-codigo">
                            Próximo código: <code><?php echo esc_html($gi_par['tipo_sigla'] . '-' . $gi_par['dep_sigla'] . '-' . $gi_siguiente); ?></code>
                        </span>
                    </div>

                    <p class="gi-paso-titulo"><span class="gi-paso-num">2</span> Sube los archivos</p>

                    <form method="POST" enctype="multipart/form-data" class="gi-form-carga">
                        <?php wp_nonce_field('gi_guardar_documento', 'gi_documento_nonce'); ?>
                        <input type="hidden" name="documento_tipo_departamento_id" value="<?php echo esc_attr($gi_par['par_id']); ?>">

                        <table class="form-table">
                            <tr>
                                <th scope="row"><label>Archivo</label></th>
                                <td>
                                    <input type="file" name="archivo_documento"
                                           accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.drawio" required>
                                    <p class="description">
                                        Un archivo por documento. PDF, Word, Excel, PowerPoint o Draw.io, máximo 50 MB.
                                    </p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label>Nombre</label></th>
                                <td>
                                    <input type="text" name="nombre_documento" class="regular-text" placeholder="Nombre del documento" required>
                                    <p class="description">
                                        Nombre con el que se identificará el documento.
                                    </p>
                                </td>
                            </tr>
                        </table>

                        <p><button type="submit" name="gi_guardar_documento" class="button button-primary button-hero">Subir a <?php echo esc_html($gi_par['dep_sigla'] . ' › ' . $gi_par['tipo']); ?></button></p>
                    </form>

                    <div class="gi-lista-destino">
                        <h3>Documentos en este destino (<?php echo count($gi_par['documentos']); ?>)</h3>
                        <?php if (empty($gi_par['documentos'])) : ?>
                            <p class="description">Todavía no hay documentos aquí.</p>
                        <?php else : ?>
                            <table class="widefat striped">
                                <thead><tr><th>Código</th><th>Nombre</th><th>Formato</th><th>Versión</th></tr></thead>
                                <tbody>
                                    <?php foreach ($gi_par['documentos'] as $gi_doc) : ?>
                                        <?php $gi_e = isset($gi_doc['archivo_extension']) ? $gi_doc['archivo_extension'] : ''; ?>
                                        <tr>
                                            <td><code><strong><?php echo esc_html($gi_doc['codigo']); ?></strong></code></td>
                                            <td><?php echo esc_html($gi_doc['nombre']); ?></td>
                                            <td><span class="gi-front-ext <?php echo esc_attr(gi_clase_extension($gi_e)); ?>"><?php echo esc_html($gi_e !== '' ? strtoupper($gi_e) : '—'); ?></span></td>
                                            <td>v<?php echo intval($gi_doc['version']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <p class="description">Para renombrar o sustituir un archivo, usa la pestaña <strong>Organización</strong>.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php endif; ?>
    </div>
</div>
