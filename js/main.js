/* Violeta Andina — interacciones de la one page
   1. Animaciones de aparición al hacer scroll
   2. Encabezado con sombra al bajar
   3. Menú móvil
   4. Preguntas frecuentes con apertura suave
   5. Formulario de contacto (envío sin recargar la página)
*/
(function () {
  'use strict';

  document.documentElement.classList.add('js');
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* 1. Aparición al hacer scroll -------------------------------------- */
  var revealItems = document.querySelectorAll('.reveal');
  // Escalonado: los elementos hermanos aparecen uno tras otro
  revealItems.forEach(function (el) {
    var siblings = Array.prototype.filter.call(el.parentElement.children, function (c) {
      return c.classList.contains('reveal');
    });
    var index = siblings.indexOf(el);
    if (index > 0) el.style.setProperty('--delay', Math.min(index * 0.08, 0.4) + 's');
  });

  if ('IntersectionObserver' in window && !reduceMotion) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    revealItems.forEach(function (el) { observer.observe(el); });
  } else {
    revealItems.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* 2. Encabezado ------------------------------------------------------ */
  var header = document.querySelector('[data-header]');
  var onScroll = function () {
    if (header) header.classList.toggle('is-scrolled', window.scrollY > 8);
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* 3. Menú móvil ------------------------------------------------------ */
  var toggle = document.querySelector('[data-menu-toggle]');
  var menu = document.querySelector('[data-menu]');
  if (toggle && menu) {
    var setMenu = function (open) {
      toggle.setAttribute('aria-expanded', String(open));
      menu.classList.toggle('is-open', open);
    };
    toggle.addEventListener('click', function () {
      setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });
    menu.addEventListener('click', function (e) {
      if (e.target.closest('a')) setMenu(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        toggle.focus();
      }
    });
  }

  /* 4. Preguntas frecuentes con animación ----------------------------- */
  document.querySelectorAll('.faq details').forEach(function (details) {
    var summary = details.querySelector('summary');
    var body = details.querySelector('.faq-body');
    if (!summary || !body || reduceMotion || !body.animate) return;
    summary.addEventListener('click', function (e) {
      e.preventDefault();
      if (details.open) {
        var close = body.animate([{ height: body.offsetHeight + 'px', opacity: 1 }, { height: '0px', opacity: 0 }], { duration: 250, easing: 'ease' });
        close.onfinish = function () { details.open = false; };
      } else {
        details.open = true;
        body.animate([{ height: '0px', opacity: 0 }, { height: body.offsetHeight + 'px', opacity: 1 }], { duration: 300, easing: 'ease' });
      }
    });
  });

  /* 5. Formulario de contacto ----------------------------------------- */
  var form = document.querySelector('[data-form]');
  if (form) {
    var status = form.querySelector('[data-form-status]');
    var submit = form.querySelector('[data-form-submit]');
    var timeField = form.querySelector('[data-form-time]');
    var servicio = form.querySelector('#f-servicio');
    var submitLabel = submit ? submit.textContent : '';

    // Momento en que se cargó el formulario (los bots suelen enviar en menos de 3 segundos)
    if (timeField) timeField.value = String(Date.now());

    // Si la persona llega desde una tarjeta de servicio, se preselecciona
    document.querySelectorAll('[data-servicio]').forEach(function (link) {
      link.addEventListener('click', function () {
        if (servicio) servicio.value = link.getAttribute('data-servicio');
      });
    });

    var rules = {
      nombre: function (v) { return v.trim().length >= 2; },
      email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()); },
      mensaje: function (v) { return v.trim().length >= 5; }
    };

    var validateField = function (name) {
      var input = form.elements[name];
      var error = document.getElementById(input.id + '-error');
      var ok = rules[name](input.value);
      input.setAttribute('aria-invalid', ok ? 'false' : 'true');
      if (error) {
        error.hidden = ok;
        if (!ok) input.setAttribute('aria-describedby', error.id); else input.removeAttribute('aria-describedby');
      }
      return ok;
    };

    Object.keys(rules).forEach(function (name) {
      form.elements[name].addEventListener('blur', function () {
        if (this.value) validateField(name);
      });
    });

    var setStatus = function (text, type) {
      status.textContent = text;
      status.classList.remove('is-ok', 'is-error');
      if (type) status.classList.add(type);
    };

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var firstInvalid = null;
      Object.keys(rules).forEach(function (name) {
        if (!validateField(name) && !firstInvalid) firstInvalid = form.elements[name];
      });
      if (firstInvalid) {
        firstInvalid.focus();
        setStatus('Revisa los campos marcados.', 'is-error');
        return;
      }

      submit.disabled = true;
      submit.textContent = 'Enviando…';
      setStatus('', null);

      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json' }
      })
        .then(function (res) {
          return res.json().catch(function () { return { ok: false }; });
        })
        .then(function (data) {
          if (data && data.ok) {
            form.reset();
            if (timeField) timeField.value = String(Date.now());
            setStatus('¡Gracias! Recibimos tu mensaje y te respondemos en 24 a 48 horas.', 'is-ok');
          } else {
            setStatus((data && data.message) || 'No pudimos enviar tu mensaje. Intenta de nuevo o escríbenos por WhatsApp.', 'is-error');
          }
        })
        .catch(function () {
          setStatus('No pudimos enviar tu mensaje. Revisa tu conexión e intenta de nuevo.', 'is-error');
        })
        .finally(function () {
          submit.disabled = false;
          submit.textContent = submitLabel;
        });
    });
  }

  /* Año del footer */
  var year = document.querySelector('[data-year]');
  if (year) year.textContent = String(new Date().getFullYear());
})();
