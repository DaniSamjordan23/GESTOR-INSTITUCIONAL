/**
 * Portal del Gestor Institucional.
 *
 * - Cards de subdirección que abren un modal.
 * - Dentro del modal: cards pequeñas de departamento que cambian el panel
 *   de tipos (solo un departamento visible a la vez).
 * - Acordeón de tipos de documento (solo uno abierto a la vez).
 * - Buscador general del portal y buscador dentro de cada modal.
 * - Visor de PDF.
 */
document.addEventListener('DOMContentLoaded', function () {

    var portal = document.getElementById('gi-front');
    if (!portal) { return; }
    var esPortalSuscriptor = Boolean(portal.closest('[data-gi-suscriptor]'));

    function normalizar(texto) {
        return (texto || '')
            .toString()
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function actualizarBloqueoPagina() {
        var hayDialogo = document.querySelector('.gi-front-modal.gi-front-modal-open, .gi-visor.gi-visor-abierto');
        document.documentElement.classList.toggle('gi-front-bloqueado', Boolean(hayDialogo));
        document.body.classList.toggle('gi-front-bloqueado', Boolean(hayDialogo));
    }

    /* =========================================================
       MODALES DE SUBDIRECCIÓN
       ========================================================= */

    function abrirModal(modal) {
        if (!modal) { return; }
        if (esPortalSuscriptor) {
            modal.classList.add('gi-front-modal-suscriptor');
        }
        // Algunos temas aplican "transform" a contenedores (incluido a veces el
        // propio body), lo que rompe position:fixed y hace que el modal se
        // desplace con el scroll. Para blindarlo, se mueve a un contenedor
        // propio colgado directamente de <html>, fuera de todo envoltorio del
        // tema. Se recuerda su sitio original para devolverlo al cerrar.
        if (!modal._giAncla) {
            modal._giAncla = document.createComment('gi-modal-ancla');
            modal.parentNode.insertBefore(modal._giAncla, modal);

            var capa = document.getElementById('gi-capa-modales');
            if (!capa) {
                capa = document.createElement('div');
                capa.id = 'gi-capa-modales';
                document.documentElement.appendChild(capa);
            }
            capa.appendChild(modal);
        }
        modal.classList.add('gi-front-modal-open');
        modal.setAttribute('aria-hidden', 'false');
        actualizarBloqueoPagina();
    }

    function cerrarModal(modal) {
        if (!modal) { return; }
        modal.classList.remove('gi-front-modal-open');
        modal.setAttribute('aria-hidden', 'true');

        // Devolver el modal a su ubicación original (si se movió al body al abrir).
        if (modal._giAncla && modal._giAncla.parentNode) {
            modal._giAncla.parentNode.insertBefore(modal, modal._giAncla);
            modal._giAncla.parentNode.removeChild(modal._giAncla);
            modal._giAncla = null;
        }

        actualizarBloqueoPagina();

        // Dejar el modal en su estado inicial para la próxima vez que se abra:
        // los tipos desplegados se cierran, y cualquier formulario o editor que
        // hubiera quedado abierto dentro se oculta. Si no, al reabrir aparecería
        // todo tal como se dejó, lo que confunde.
        Array.prototype.forEach.call(
            modal.querySelectorAll('.gi-front-abierto'),
            function (el) { el.classList.remove('gi-front-abierto'); }
        );
        Array.prototype.forEach.call(
            modal.querySelectorAll('.gi-front-form-tipos, .gi-front-form-dep, .gi-front-doc-editor'),
            function (el) { el.hidden = true; }
        );
    }

    function cerrarTodos() {
        var abiertos = document.querySelectorAll('.gi-front-modal.gi-front-modal-open');
        Array.prototype.forEach.call(abiertos, cerrarModal);
        cerrarVisor();
    }

    // El listener va en document (no en portal) porque al abrir un modal lo
    // movemos al <body> para esquivar transforms del tema; si el listener
    // estuviera en portal, dejaría de recibir los clics del modal.
    document.addEventListener('click', function (evento) {
        // Ignorar clics ajenos al gestor.
        if (!evento.target.closest('.gi-front, .gi-front-modal')) { return; }

        // En el portal del suscriptor la descarga se resuelve como Blob. Así
        // nunca se navega esta pestaña (algunos navegadores ignoran `download`
        // en URLs servidas por PHP) y las cookies de sesión se envían de forma
        // explícita en la petición.
        var enlaceDescarga = evento.target.closest('a[download]');
        if (esPortalSuscriptor && enlaceDescarga && enlaceDescarga.getAttribute('href') !== '#') {
            evento.preventDefault();
            enlaceDescarga.setAttribute('aria-busy', 'true');
            fetch(enlaceDescarga.href, { credentials: 'same-origin' })
                .then(function (respuesta) {
                    var tipo = respuesta.headers.get('content-type') || '';
                    if (!respuesta.ok || tipo.indexOf('text/html') !== -1) {
                        throw new Error('No se pudo validar la sesión de descarga.');
                    }
                    return respuesta.blob().then(function (archivo) {
                        return { archivo: archivo, disposicion: respuesta.headers.get('content-disposition') || '' };
                    });
                })
                .then(function (resultado) {
                    var coincidencia = resultado.disposicion.match(/filename\*=UTF-8''([^;]+)/i);
                    var nombre = coincidencia ? decodeURIComponent(coincidencia[1]) : 'documento';
                    var urlTemporal = URL.createObjectURL(resultado.archivo);
                    var guardar = document.createElement('a');
                    guardar.href = urlTemporal;
                    guardar.download = nombre;
                    document.body.appendChild(guardar);
                    guardar.click();
                    guardar.remove();
                    setTimeout(function () { URL.revokeObjectURL(urlTemporal); }, 1000);
                })
                .catch(function () {
                    window.alert('No fue posible descargar el documento. Actualice la página e inténtelo nuevamente.');
                })
                .then(function () { enlaceDescarga.removeAttribute('aria-busy'); });
            return;
        }

        // Abrir modal desde la card de subdirección
        var abrir = evento.target.closest('.gi-front-abrir');
        if (abrir) {
            abrirModal(document.getElementById(abrir.getAttribute('data-modal')));
            return;
        }

        // Cerrar modal (X o botón Cerrar)
        var cerrar = evento.target.closest('.gi-front-cerrar');
        if (cerrar) {
            cerrarModal(cerrar.closest('.gi-front-modal'));
            return;
        }

        /* ---------- Cards de departamento ---------- */
        var cardDep = evento.target.closest('.gi-front-card-dep');
        if (cardDep) {
            var modal = cardDep.closest('.gi-front-modal');
            var depId = cardDep.getAttribute('data-gi-dep');

            // Marcar la card activa (solo una a la vez)
            Array.prototype.forEach.call(
                modal.querySelectorAll('.gi-front-card-dep'),
                function (c) { c.classList.toggle('gi-front-dep-activo', c === cardDep); }
            );

            // Mostrar solo el panel de tipos de ese departamento
            Array.prototype.forEach.call(
                modal.querySelectorAll('[data-gi-dep-panel]'),
                function (p) { p.hidden = p.getAttribute('data-gi-dep-panel') !== depId; }
            );
            return;
        }

        /* ---------- Acciones de administrador ---------- */

        // Mostrar / ocultar el formulario de "Agregar documento"
        var btnAgregar = evento.target.closest('[data-gi-agregar]');
        if (btnAgregar) {
            var idPar = btnAgregar.getAttribute('data-gi-agregar');
            var form = document.querySelector('[data-gi-form-agregar="' + idPar + '"]');
            if (form) {
                form.hidden = !form.hidden;
                if (!form.hidden) {
                    var campo = form.querySelector('input[type="text"]');
                    if (campo) { campo.focus(); }
                }
            }
            return;
        }

        // Formulario de "Agregar departamento" dentro del modal
        var btnDep = evento.target.closest('[data-gi-agregar-dep]');
        if (btnDep) {
            var idSub = btnDep.getAttribute('data-gi-agregar-dep');
            var formDep = document.querySelector('[data-gi-form-dep="' + idSub + '"]');
            if (formDep) {
                formDep.hidden = !formDep.hidden;
                if (!formDep.hidden) {
                    var campoDep = formDep.querySelector('input[type="text"]');
                    if (campoDep) { campoDep.focus(); }
                }
            }
            return;
        }

        // Formulario de "Agregar tipos de documento" dentro del modal
        var btnTipos = evento.target.closest('[data-gi-agregar-tipos]');
        if (btnTipos) {
            var idDep = btnTipos.getAttribute('data-gi-agregar-tipos');
            var formTipos = document.querySelector('[data-gi-form-tipos="' + idDep + '"]');
            if (formTipos) {
                formTipos.hidden = !formTipos.hidden;
                if (!formTipos.hidden) {
                    var primera = formTipos.querySelector('input[type="checkbox"]');
                    if (primera) { primera.focus(); }
                }
            }
            return;
        }

        if (evento.target.closest('.gi-front-btn-cancelar-tipos')) {
            var formCerrarTipos = evento.target.closest('.gi-front-form-tipos');
            if (formCerrarTipos) { formCerrarTipos.hidden = true; }
            return;
        }

        if (evento.target.closest('.gi-front-btn-cancelar-dep')) {
            var formCerrar = evento.target.closest('.gi-front-form-dep');
            if (formCerrar) { formCerrar.hidden = true; }
            return;
        }

        if (evento.target.closest('.gi-front-btn-cancelar-agregar')) {
            var formCancelar = evento.target.closest('.gi-front-form-agregar');
            if (formCancelar) { formCancelar.hidden = true; }
            return;
        }

        // Mostrar / ocultar el editor de un documento
        var btnEditar = evento.target.closest('[data-gi-editar-doc]');
        if (btnEditar) {
            var idDoc = btnEditar.getAttribute('data-gi-editar-doc');
            var editor = document.querySelector('[data-gi-editor-doc="' + idDoc + '"]');
            if (editor) { editor.hidden = !editor.hidden; }
            return;
        }

        /* ---------- Acordeón de tipos ---------- */
        var cabecera = evento.target.closest('.gi-front-tipo-head');
        if (cabecera) {
            // closest y no parentElement: la cabecera va dentro de una fila
            // junto al botón de quitar, así que el padre directo ya no es
            // el contenedor del tipo.
            var tipo = cabecera.closest('.gi-front-tipo');
            var yaAbierto = tipo.classList.contains('gi-front-abierto');

            // Solo un tipo abierto a la vez dentro del mismo panel
            var panel = tipo.closest('.gi-front-tipos');
            if (panel) {
                Array.prototype.forEach.call(
                    panel.querySelectorAll('.gi-front-tipo'),
                    function (t) { t.classList.remove('gi-front-abierto'); }
                );
            }
            if (!yaAbierto) { tipo.classList.add('gi-front-abierto'); }
            return;
        }
    });

    // Algunos temas capturan la rueda antes de que llegue a `document`. Por eso
    // escuchamos en window durante la fase de captura: mientras este modal esté
    // abierto, la rueda desplaza su contenido aunque el puntero esté sobre la
    // cabecera, el pie, una tarjeta o el fondo oscuro. Nunca pasa a la página.
    // El admin y el portal del colaborador no pasan por este manejador.
    window.addEventListener('wheel', function (evento) {
        if (!esPortalSuscriptor) { return; }
        if (document.querySelector('.gi-visor.gi-visor-abierto')) { return; }
        var modal = document.querySelector('.gi-front-modal-suscriptor.gi-front-modal-open');
        if (!modal) { return; }
        var cuerpo = modal.querySelector('.gi-front-modal-body');
        if (!cuerpo) { return; }

        var desplazamiento = evento.deltaY;
        if (evento.deltaMode === 1) { desplazamiento *= 16; }
        if (evento.deltaMode === 2) { desplazamiento *= cuerpo.clientHeight; }
        cuerpo.scrollTop += desplazamiento;

        // También se bloquea en los extremos del scroll. De lo contrario, al
        // llegar arriba o abajo el navegador encadena el gesto con la página.
        evento.preventDefault();
        evento.stopPropagation();
    }, { capture: true, passive: false });

    // Clic en el fondo del modal para cerrarlo
    Array.prototype.forEach.call(document.querySelectorAll('.gi-front-modal'), function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) { cerrarModal(modal); }
        });
    });

    // Escape cierra lo que esté abierto
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { cerrarTodos(); }
    });

    /* =========================================================
       VISOR DE PDF
       ========================================================= */

    var visor = document.getElementById('gi-front-visor');
    var iframe = document.getElementById('gi-visor-iframe');
    var visorTitulo = document.getElementById('gi-visor-titulo');
    var visorCodigo = document.getElementById('gi-visor-codigo');
    var visorDescargar = document.getElementById('gi-visor-descargar');
    var visorNueva = document.getElementById('gi-visor-nueva');
    var visorCargando = document.getElementById('gi-visor-cargando');

    function cerrarVisor() {
        if (!visor) { return; }
        visor.classList.remove('gi-visor-abierto');
        visor.setAttribute('aria-hidden', 'true');
        if (iframe) { iframe.src = 'about:blank'; }

        // Volver a colocar el visor en su sitio original al cerrarlo.
        if (visor._giAnclaVisor && visor._giAnclaVisor.parentNode) {
            visor._giAnclaVisor.parentNode.insertBefore(visor, visor._giAnclaVisor);
            visor._giAnclaVisor.parentNode.removeChild(visor._giAnclaVisor);
            visor._giAnclaVisor = null;
        }
        actualizarBloqueoPagina();
    }

    function abrirVisor(url, titulo, codigo) {
        if (!visor || !iframe) { return; }

        // El modal de subdirección se cuelga directamente de <html> para
        // escapar de los contextos de apilamiento del tema. El visor debe vivir
        // en esa misma capa; de lo contrario, aunque tenga z-index, queda detrás
        // del modal por pertenecer a un contexto inferior.
        if (!visor._giAnclaVisor) {
            visor._giAnclaVisor = document.createComment('gi-visor-ancla');
            visor.parentNode.insertBefore(visor._giAnclaVisor, visor);
            var capaVisor = document.getElementById('gi-capa-modales');
            if (!capaVisor) {
                capaVisor = document.createElement('div');
                capaVisor.id = 'gi-capa-modales';
                document.documentElement.appendChild(capaVisor);
            }
            capaVisor.appendChild(visor);
        }

        if (visorTitulo) { visorTitulo.textContent = titulo || 'Documento'; }
        if (visorCodigo) {
            visorCodigo.textContent = codigo || '';
            visorCodigo.hidden = !codigo;
        }
        if (visorDescargar) { visorDescargar.setAttribute('href', url); }
        if (visorNueva) { visorNueva.setAttribute('href', url); }

        // Mostrar el aviso de carga hasta que el archivo aparezca.
        if (visorCargando) { visorCargando.hidden = false; }
        iframe.classList.remove('gi-visor-iframe-listo');

        iframe.onload = function () {
            if (visorCargando) { visorCargando.hidden = true; }
            iframe.classList.add('gi-visor-iframe-listo');
        };

        iframe.src = url;
        visor.classList.add('gi-visor-abierto');
        visor.setAttribute('aria-hidden', 'false');
        actualizarBloqueoPagina();

        // Red de seguridad: si el navegador no dispara "load" (pasa con
        // algunos visores de PDF integrados), quitar el aviso igualmente.
        setTimeout(function () {
            if (visorCargando) { visorCargando.hidden = true; }
            iframe.classList.add('gi-visor-iframe-listo');
        }, 2500);
    }

    // Se escucha en document porque al abrir una subdirección su modal se
    // mueve fuera de #gi-front. Un listener en `portal` deja de recibir el clic
    // del icono PDF en ese momento.
    document.addEventListener('click', function (evento) {
        var btnVer = evento.target.closest('[data-gi-visor]');
        if (btnVer) {
            evento.preventDefault();
            abrirVisor(
                btnVer.getAttribute('data-gi-visor'),
                btnVer.getAttribute('data-gi-titulo'),
                btnVer.getAttribute('data-gi-codigo')
            );
            return;
        }

        if (evento.target.closest('.gi-front-visor-cerrar')) {
            evento.preventDefault();
            cerrarVisor();
        }
    });

    // Seleccionar o deseleccionar de una vez todos los tipos disponibles. La
    // delegación también funciona después de mover el modal fuera del portal.
    document.addEventListener('change', function (evento) {
        var seleccionarTodos = evento.target.closest('[data-gi-seleccionar-todos]');
        if (seleccionarTodos) {
            var formulario = seleccionarTodos.closest('.gi-front-form-tipos');
            if (!formulario) { return; }
            Array.prototype.forEach.call(
                formulario.querySelectorAll('input[name="tipos_seleccionados[]"]'),
                function (casilla) { casilla.checked = seleccionarTodos.checked; }
            );
            seleccionarTodos.indeterminate = false;
            return;
        }

        if (evento.target.matches('input[name="tipos_seleccionados[]"]')) {
            var formularioTipos = evento.target.closest('.gi-front-form-tipos');
            if (!formularioTipos) { return; }
            var disponibles = formularioTipos.querySelectorAll('input[name="tipos_seleccionados[]"]');
            var marcados = formularioTipos.querySelectorAll('input[name="tipos_seleccionados[]"]:checked');
            var controlTodos = formularioTipos.querySelector('[data-gi-seleccionar-todos]');
            if (controlTodos) {
                controlTodos.checked = disponibles.length > 0 && marcados.length === disponibles.length;
                controlTodos.indeterminate = marcados.length > 0 && marcados.length < disponibles.length;
            }
        }
    });

    if (visor) {
        visor.addEventListener('click', function (e) {
            if (e.target === visor) { cerrarVisor(); }
        });
    }

    /* =========================================================
       REABRIR EL MODAL TRAS GUARDAR (solo en el panel)
       ========================================================= */

    var idReabrir = portal.getAttribute('data-gi-reabrir');
    if (idReabrir) {
        var modalReabrir = document.getElementById('gi-front-modal-' + idReabrir);
        if (modalReabrir) {
            abrirModal(modalReabrir);
            // Dejar visible el primer tipo, para que se vea el resultado.
            var primerTipo = modalReabrir.querySelector('.gi-front-tipo');
            if (primerTipo) { primerTipo.classList.add('gi-front-abierto'); }
            modalReabrir.scrollIntoView({ block: 'start' });
        }
    }

    /* =========================================================
       BUSCADOR GENERAL (filtra las cards de subdirección)
       ========================================================= */

    var buscadorPortal = document.getElementById('gi-front-buscar-portal');
    var avisoVacio = portal.querySelector('.gi-front-buscador-vacio');

    if (buscadorPortal) {
        buscadorPortal.addEventListener('input', function () {
            var termino = normalizar(buscadorPortal.value.trim());
            var visibles = 0;

            Array.prototype.forEach.call(portal.querySelectorAll('.gi-front-grupo'), function (grupo) {
                var cardsVisibles = 0;

                Array.prototype.forEach.call(grupo.querySelectorAll('.gi-front-card-sub'), function (card) {
                    var texto = normalizar(card.getAttribute('data-gi-buscar'));
                    var coincide = termino === '' || texto.indexOf(termino) !== -1;
                    card.hidden = !coincide;
                    if (coincide) { cardsVisibles++; }
                });

                grupo.hidden = cardsVisibles === 0;
                visibles += cardsVisibles;
            });

            if (avisoVacio) { avisoVacio.hidden = visibles > 0; }
        });
    }

    /* =========================================================
       BUSCADOR DENTRO DE CADA MODAL (filtra documentos)
       ========================================================= */

    Array.prototype.forEach.call(document.querySelectorAll('.gi-front-modal .gi-front-buscar-input'), function (input) {
        input.addEventListener('input', function () {
            var termino = normalizar(input.value.trim());
            var modal = input.closest('.gi-front-modal');
            if (!modal) { return; }

            // Solo el panel de departamento visible
            var panelVisible = modal.querySelector('[data-gi-dep-panel]:not([hidden])');
            if (!panelVisible) { return; }

            Array.prototype.forEach.call(panelVisible.querySelectorAll('.gi-front-tipo'), function (tipo) {
                var docs = tipo.querySelectorAll('[data-gi-doc]');
                var coincidencias = 0;

                Array.prototype.forEach.call(docs, function (doc) {
                    var texto = normalizar(doc.getAttribute('data-gi-doc'));
                    var coincide = termino === '' || texto.indexOf(termino) !== -1;
                    doc.hidden = !coincide;
                    if (coincide) { coincidencias++; }
                });

                if (termino === '') {
                    tipo.hidden = false;
                    tipo.classList.remove('gi-front-abierto');
                } else {
                    tipo.hidden = coincidencias === 0;
                    // Abrir automáticamente los tipos con coincidencias
                    if (coincidencias > 0) { tipo.classList.add('gi-front-abierto'); }
                }
            });
        });
    });
});
