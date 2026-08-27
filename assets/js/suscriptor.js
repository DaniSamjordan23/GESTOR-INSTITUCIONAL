/* =========================================================
   GESTOR INSTITUCIONAL — PORTAL DEL SUSCRIPTOR
   Cambio entre la vista de inicio y la de documentos.

   Sin recarga de página, pero registrando el cambio en el
   historial: el botón "atrás" del navegador funciona como el
   usuario espera, y la vista de documentos se puede enlazar
   con ?gi_vista=documentos
   ========================================================= */
(function () {
  'use strict';

  var raiz = document.querySelector('[data-gi-suscriptor]');
  if (!raiz) { return; }

  var paneles = raiz.querySelectorAll('[data-gi-panel]');

  function mostrar(vista, registrarEnHistorial) {
    var encontrada = false;

    Array.prototype.forEach.call(paneles, function (panel) {
      var esta = panel.getAttribute('data-gi-panel') === vista;
      if (esta) { encontrada = true; }
      panel.hidden = !esta;
    });

    if (!encontrada) { return; }

    if (registrarEnHistorial && window.history && window.history.pushState) {
      var url = new URL(window.location.href);
      if (vista === 'inicio') {
        url.searchParams.delete('gi_vista');
      } else {
        url.searchParams.set('gi_vista', vista);
      }
      window.history.pushState({ giVista: vista }, '', url.toString());
    }

    // Al cambiar de vista, volver arriba y llevar el foco al
    // encabezado nuevo para quien navega con teclado o lector.
    window.scrollTo({ top: 0, behavior: 'auto' });

    var panelActivo = raiz.querySelector('[data-gi-panel="' + vista + '"]');
    if (panelActivo) {
      var titulo = panelActivo.querySelector('h1');
      if (titulo) {
        titulo.setAttribute('tabindex', '-1');
        titulo.focus({ preventScroll: true });
      }
    }
  }

  // Tarjetas que abren una vista interna.
  raiz.addEventListener('click', function (evento) {
    var tarjeta = evento.target.closest('[data-gi-ir]');
    if (tarjeta && raiz.contains(tarjeta)) {
      evento.preventDefault();
      mostrar(tarjeta.getAttribute('data-gi-ir'), true);
      return;
    }

    var volver = evento.target.closest('[data-gi-volver]');
    if (volver && raiz.contains(volver)) {
      evento.preventDefault();
      mostrar('inicio', true);
    }
  });

  // Botón atrás / adelante del navegador.
  window.addEventListener('popstate', function (evento) {
    var vista = (evento.state && evento.state.giVista) ? evento.state.giVista : null;

    if (!vista) {
      var parametros = new URLSearchParams(window.location.search);
      vista = parametros.get('gi_vista') === 'documentos' ? 'documentos' : 'inicio';
    }

    mostrar(vista, false);
  });

  // Dejar asentada la vista de arranque en el historial para que
  // el primer "atrás" no saque al usuario de la página.
  var inicial = raiz.getAttribute('data-gi-vista-inicial') || 'inicio';
  if (window.history && window.history.replaceState) {
    window.history.replaceState({ giVista: inicial }, '');
  }
})();
