/* Bhokluma: small progressive enhancements. The site still works without this file. */
(function () {
  'use strict';
  var doc = document;

  var hero = doc.querySelector('[data-hero-carousel]');
  if (hero) {
    var track = hero.querySelector('[data-hero-track]');
    var slides = Array.from(hero.querySelectorAll('[data-hero-slide]'));
    var steps = Array.from(hero.querySelectorAll('[data-hero-step]'));
    var controls = hero.querySelector('[data-hero-controls]');
    var rotate = hero.querySelector('[data-hero-rotate]');
    var playIcon = rotate.querySelector('[data-hero-play]');
    var pauseIcon = rotate.querySelector('[data-hero-pause]');
    var heroMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var rotating = !heroMotion.matches && !(navigator.connection && navigator.connection.saveData);
    var heroVisible = !window.IntersectionObserver;
    var current = 0;
    var timer;

    function scheduleSlide() {
      window.clearTimeout(timer);
      if (!rotating || !heroVisible || doc.hidden || track.matches(':hover, :focus-within')) return;
      timer = window.setTimeout(function () {
        showSlide((current + 1) % slides.length);
      }, 6500);
    }

    function showSlide(index) {
      slides[current].setAttribute('inert', '');
      slides[current].setAttribute('aria-hidden', 'true');
      steps[current].removeAttribute('aria-current');
      current = index;
      slides[current].removeAttribute('inert');
      slides[current].removeAttribute('aria-hidden');
      steps[current].setAttribute('aria-current', 'true');
      track.style.transform = 'translateX(' + (-100 * current) + '%)';
      scheduleSlide();
    }

    function updateRotation() {
      rotate.setAttribute('aria-label', rotating ? rotate.dataset.pause : rotate.dataset.play);
      rotate.title = rotate.getAttribute('aria-label');
      playIcon.hidden = rotating;
      pauseIcon.hidden = !rotating;
      scheduleSlide();
    }

    slides.forEach(function (slide, index) {
      if (index > 0) slide.setAttribute('aria-hidden', 'true');
      slide.hidden = false;
    });
    steps.forEach(function (button, index) {
      button.addEventListener('click', function () {
        rotating = false;
        showSlide(index);
        updateRotation();
      });
    });
    rotate.addEventListener('click', function () {
      rotating = !rotating;
      updateRotation();
    });
    track.addEventListener('mouseenter', scheduleSlide);
    track.addEventListener('mouseleave', scheduleSlide);
    track.addEventListener('focusin', scheduleSlide);
    track.addEventListener('focusout', function () { window.setTimeout(scheduleSlide, 0); });
    doc.addEventListener('visibilitychange', scheduleSlide);
    if (window.IntersectionObserver) {
      var heroObserver = new IntersectionObserver(function (entries) {
        heroVisible = entries[0].isIntersecting;
        scheduleSlide();
      }, { threshold: 0.2 });
      heroObserver.observe(hero);
    }
    heroMotion.addEventListener('change', function () {
      if (heroMotion.matches) rotating = false;
      updateRotation();
    });
    controls.hidden = false;
    updateRotation();
  }

  if (window.IntersectionObserver && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var reveal = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          reveal.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    doc.querySelectorAll('.home-featured, .kitchen-feature, .home-quote, .storefront .location-card')
      .forEach(function (section) { reveal.observe(section); });
  }

  var kitchen = doc.querySelector('[data-kitchen-feature]');
  if (kitchen) {
    var footage = kitchen.querySelector('video');
    var playback = kitchen.querySelector('.kitchen-toggle');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var playWhenVisible = !reduceMotion.matches && !(navigator.connection && navigator.connection.saveData);
    var visible = false;

    function updatePlayback() {
      if (visible && !doc.hidden && playWhenVisible) {
        footage.play().catch(function () {});
      } else {
        footage.pause();
      }
    }

    function labelPlayback() {
      playback.textContent = footage.paused ? playback.dataset.play : playback.dataset.pause;
    }

    playback.hidden = false;
    playback.addEventListener('click', function () {
      playWhenVisible = footage.paused;
      visible = true;
      updatePlayback();
    });
    footage.addEventListener('play', labelPlayback);
    footage.addEventListener('pause', labelPlayback);
    footage.addEventListener('error', function () { playback.hidden = true; });
    doc.addEventListener('visibilitychange', updatePlayback);
    if (window.IntersectionObserver) {
      var kitchenObserver = new IntersectionObserver(function (entries) {
        visible = entries[0].isIntersecting;
        updatePlayback();
      }, { threshold: 0.2 });
      kitchenObserver.observe(kitchen);
    }
  }

  /* Save the theme without reloading an in-progress form. */
  var themeLink = doc.querySelector('.theme-link');
  if (themeLink && window.fetch) {
    themeLink.addEventListener('click', function (event) {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      if (themeLink.hasAttribute('aria-busy')) return;
      themeLink.setAttribute('aria-busy', 'true');
      var destination = new URL(themeLink.href);
      fetch(destination, { headers: { 'X-Bhokluma-Preference': 'theme' } }).then(function (response) {
        if (!response.ok) throw new Error('Theme preference could not be saved.');
        var dark = destination.searchParams.get('theme') === 'dark';
        var label = dark ? themeLink.dataset.lightLabel : themeLink.dataset.darkLabel;
        doc.documentElement.dataset.theme = dark ? 'dark' : 'light';
        var themeColor = doc.querySelector('meta[name="theme-color"]');
        themeColor.content = dark ? themeColor.dataset.dark : themeColor.dataset.light;
        themeLink.setAttribute('aria-label', label);
        themeLink.title = label;
        destination.searchParams.set('theme', dark ? 'light' : 'dark');
        themeLink.href = destination.search;
        var current = new URL(window.location.href);
        current.searchParams.delete('theme');
        window.history.replaceState(window.history.state, '', current);
      }).catch(function () {
        window.location.assign(themeLink.href);
      }).finally(function () {
        themeLink.removeAttribute('aria-busy');
      });
    });
  }

  /* Mobile navigation */
  var toggle = doc.querySelector('.nav-toggle');
  var nav = doc.getElementById('site-nav');
  if (toggle && nav) {
    var setOpen = function (open) {
      nav.classList.toggle('open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? toggle.dataset.closeLabel : toggle.dataset.openLabel);
    };
    toggle.addEventListener('click', function () {
      setOpen(!nav.classList.contains('open'));
    });
    doc.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('open')) {
        setOpen(false);
        toggle.focus();
      }
    });
  }

  /* Admin sidebar (same pattern) */
  var sideToggle = doc.querySelector('.side-toggle');
  var sidebar = doc.getElementById('admin-nav');
  if (sideToggle && sidebar) {
    sideToggle.addEventListener('click', function () {
      var open = !sidebar.classList.contains('open');
      sidebar.classList.toggle('open', open);
      sideToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      sideToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    });
  }

  /* Flash messages: close button + auto dismiss */
  [].forEach.call(doc.querySelectorAll('.toast'), function (toast) {
    var closeBtn = toast.querySelector('.toast-close');
    var closed = false;
    var close = function () {
      if (closed) return;
      closed = true;
      toast.classList.add('leaving');
      setTimeout(function () { toast.remove(); }, 220);
    };
    if (closeBtn) closeBtn.addEventListener('click', close);
    setTimeout(close, toast.classList.contains('toast-error') ? 9000 : 5500);
  });

  /* Quantity steppers on the menu */
  [].forEach.call(doc.querySelectorAll('.stepper'), function (stepper) {
    var input = stepper.querySelector('input[type="number"]');
    if (!input) return;
    var min = parseInt(input.min, 10) || 1;
    var max = parseInt(input.max, 10) || 10;
    stepper.addEventListener('click', function (e) {
      var btn = e.target.closest('button[data-step]');
      if (!btn) return;
      var next = (parseInt(input.value, 10) || min) + parseInt(btn.getAttribute('data-step'), 10);
      input.value = Math.max(min, Math.min(max, next));
    });
  });

  /* Confirm dialogs: <form data-confirm="Are you sure?"> */
  doc.addEventListener('submit', function (e) {
    var form = e.target;
    var message = form.getAttribute && form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) e.preventDefault();
  });

  /* Auto-submit selects: <select data-autosubmit> */
  doc.addEventListener('change', function (event) {
    if (event.target.matches('[data-autosubmit]')) event.target.form.submit();
  });

  /* Stop double submits on important forms: <form data-once> */
  var onceForms = doc.querySelectorAll('form[data-once]');
  [].forEach.call(onceForms, function (form) {
    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var btn = form.querySelector('[type="submit"]');
      if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
    });
  });
  window.addEventListener('pageshow', function () {
    [].forEach.call(onceForms, function (form) {
      var btn = form.querySelector('[type="submit"]');
      if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
    });
  });

  /* Live character counter: <textarea data-counter="counterId"> */
  [].forEach.call(doc.querySelectorAll('textarea[data-counter]'), function (area) {
    var out = doc.getElementById(area.getAttribute('data-counter'));
    if (!out) return;
    var max = area.getAttribute('maxlength');
    var update = function () { out.textContent = area.value.length + (max ? ' / ' + max : ''); };
    area.addEventListener('input', update);
    update();
  });

  /* Gallery lightbox: <a data-lightbox href="full-image.jpg" data-title="..."> */
  var links = [].slice.call(doc.querySelectorAll('a[data-lightbox]'));
  if (links.length) {
    var labels = links[0].closest('.gallery').dataset;
    var box = doc.createElement('div');
    box.className = 'lightbox';
    box.hidden = true;
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.setAttribute('aria-label', labels.viewerLabel);
    box.innerHTML =
      '<button type="button" class="lb-btn lb-close">&times;</button>' +
      '<button type="button" class="lb-btn lb-prev">&lsaquo;</button>' +
      '<figure><img alt=""><figcaption></figcaption></figure>' +
      '<button type="button" class="lb-btn lb-next">&rsaquo;</button>';
    doc.body.appendChild(box);

    var img = box.querySelector('img');
    var caption = box.querySelector('figcaption');
    var closeBtn = box.querySelector('.lb-close');
    var prevBtn = box.querySelector('.lb-prev');
    var nextBtn = box.querySelector('.lb-next');
    closeBtn.setAttribute('aria-label', labels.closeLabel);
    prevBtn.setAttribute('aria-label', labels.previousLabel);
    nextBtn.setAttribute('aria-label', labels.nextLabel);
    var current = 0;
    var opener = null;

    var show = function (i) {
      current = (i + links.length) % links.length;
      img.src = links[current].getAttribute('href');
      img.alt = links[current].getAttribute('data-title') || '';
      caption.textContent = links[current].getAttribute('data-title') || '';
    };
    var open = function (i, from) {
      opener = from;
      show(i);
      box.hidden = false;
      doc.body.style.overflow = 'hidden';
      closeBtn.focus();
    };
    var close = function () {
      box.hidden = true;
      doc.body.style.overflow = '';
      img.removeAttribute('src');
      if (opener) opener.focus();
    };

    links.forEach(function (link, i) {
      link.addEventListener('click', function (e) {
        e.preventDefault();
        open(i, link);
      });
    });
    closeBtn.addEventListener('click', close);
    prevBtn.addEventListener('click', function () { show(current - 1); });
    nextBtn.addEventListener('click', function () { show(current + 1); });
    box.addEventListener('click', function (e) { if (e.target === box) close(); });
    doc.addEventListener('keydown', function (e) {
      if (box.hidden) return;
      if (e.key === 'Escape') close();
      else if (e.key === 'ArrowLeft') show(current - 1);
      else if (e.key === 'ArrowRight') show(current + 1);
      else if (e.key === 'Tab') {
        // keep keyboard focus inside the viewer
        var items = box.querySelectorAll('button');
        var first = items[0];
        var last = items[items.length - 1];
        if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
  }
})();
