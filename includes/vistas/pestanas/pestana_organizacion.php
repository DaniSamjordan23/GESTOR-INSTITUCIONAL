<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Pestaña "Organización" del panel de administración.
 *
 * Muestra la MISMA estructura visual que ve el usuario final en el portal
 * (cards de subdirección → modal → departamentos → tipos → documentos), pero
 * dentro del panel, para que el administrador no tenga que salir a la página
 * pública para revisarla.
 *
 * Reutiliza gi_render_estructura_documental(), así que si el portal cambia,
 * esta vista cambia igual: nunca se desincronizan.
 */

$gi_arbol = gi_obtener_arbol_documental();

// Totales reales para la cabecera: dicen de un vistazo qué hay cargado.
$gi_total_procesos = count($gi_arbol);
$gi_total_subs = 0;
$gi_total_deps = 0;
$gi_total_docs = 0;
foreach ($gi_arbol as $gi_p) {
    $gi_total_subs += count($gi_p['subdirecciones']);
    $gi_total_docs += intval($gi_p['total_documentos']);
    foreach ($gi_p['subdirecciones'] as $gi_s) {
        $gi_total_deps += count($gi_s['departamentos']);
    }
}

$gi_pagina_portal = gi_encontrar_pagina_portal();
$gi_pagina_usuario = gi_encontrar_pagina_suscriptor();
?>

<div id="gi-tab-organizacion" class="gi-tab-contenido <?php echo $tab_activa === 'gi-tab-organizacion' ? 'gi-tab-visible' : ''; ?>">

    <?php
    // Avisos de asignar/quitar tipos: al hacerlo desde el modal, este vuelve a
    // la organización y el resultado se muestra aquí arriba.
    if (isset($mensaje_asignar)) { gi_mostrar_aviso($mensaje_asignar); }
    if (isset($mensaje_quitar)) { gi_mostrar_aviso($mensaje_quitar); }
    ?>

    <div class="gi-org-cabecera">
        <div class="gi-org-cabecera-fila">
            <div class="gi-org-cabecera-texto">
                <h2>Organización</h2>
            </div>

            <div class="gi-org-enlaces">
                <?php if ($gi_pagina_portal) : ?>
                    <a class="gi-org-enlace" href="<?php echo esc_url(get_permalink($gi_pagina_portal)); ?>" target="_blank" rel="noopener">
                        Ver portal público <span aria-hidden="true">&rarr;</span>
                    </a>
                <?php endif; ?>
                <?php if ($gi_pagina_usuario) : ?>
                    <a class="gi-org-enlace" href="<?php echo esc_url(get_permalink($gi_pagina_usuario)); ?>" target="_blank" rel="noopener">
                        Ver página de usuario <span aria-hidden="true">&rarr;</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($gi_arbol)) : ?>
            <dl class="gi-org-totales">
                <div><dt>Procesos</dt><dd><?php echo intval($gi_total_procesos); ?></dd></div>
                <div><dt>Subdirecciones</dt><dd><?php echo intval($gi_total_subs); ?></dd></div>
                <div><dt>Departamentos</dt><dd><?php echo intval($gi_total_deps); ?></dd></div>
                <div><dt>Documentos</dt><dd><?php echo intval($gi_total_docs); ?></dd></div>
            </dl>
        <?php endif; ?>
    </div>

    <div class="gi-organizacion-lienzo">
        <?php
        if (empty($gi_arbol)) {
            echo '<div class="gi-card"><p>Todavía no hay procesos registrados. Crea uno en la pestaña <strong>Procesos / Subdirecciones</strong>.</p></div>';
        } else {
            // Misma función que usa el portal público, pero en modo administrador:
            // aquí sí aparecen las opciones de agregar y editar.
            echo gi_render_estructura_documental($gi_arbol, array('admin' => true));
        }
        ?>
    </div>
</div>
