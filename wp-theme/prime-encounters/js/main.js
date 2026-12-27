/* Prime Encounters — interactions & motion. Vanilla JS, no dependencies. */
(function () {
  'use strict';
  var doc = document.documentElement;
  doc.classList.remove('no-js');
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };

  /* ---------- A long word in a block heading must not leave the screen ---------- */
  var fitCtx = document.createElement('canvas').getContext('2d');
  function fitHeadings() {
    $$('.h-display').forEach(function (h) {
      h.style.fontSize = '';
      var room = h.clientWidth;
      if (!room || !fitCtx) return;
      var c = getComputedStyle(h), size = parseFloat(c.fontSize), sp = parseFloat(c.letterSpacing) || 0, widest = 0;
      fitCtx.font = c.fontStyle + ' ' + c.fontWeight + ' ' + size + 'px ' + c.fontFamily;
      h.innerText.split(/\s+/).forEach(function (w) {
        if (c.textTransform === 'uppercase') w = w.toUpperCase();
        widest = Math.max(widest, fitCtx.measureText(w).width + sp * w.length);
      });
      if (widest > room) h.style.fontSize = Math.floor(size * room / widest * 0.98) + 'px';
    });
  }
  fitHeadings();
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitHeadings);
  var fitWidth = window.innerWidth;
  window.addEventListener('resize', function () { if (window.innerWidth !== fitWidth) { fitWidth = window.innerWidth; fitHeadings(); } });

  /* ---------- Motion layer (rounds 29-31): off only in the page editor. Phones in battery saving mode report
     "reduce motion", so that setting is ignored on purpose (client request) ---------- */
  var editing = document.body.classList.contains('compose-mode') || document.body.classList.contains('vc_editor');
  var motion = 'IntersectionObserver' in window && !editing;
  if (motion) {
    doc.classList.add('motion');
    // headings come up word by word; the text itself stays the same for search engines
    $$('.h-display[data-reveal]').forEach(function (h) {
      var i = 0;
      (function walk(node) {
        Array.prototype.slice.call(node.childNodes).forEach(function (c) {
          if (c.nodeType === 1) { walk(c); return; }
          if (c.nodeType !== 3 || !c.nodeValue.trim()) return;
          var f = document.createDocumentFragment();
          c.nodeValue.split(/([ \t\r\n]+)/).forEach(function (t) {
            if (!t) return;
            if (/^[ \t\r\n]+$/.test(t)) { f.appendChild(document.createTextNode(' ')); return; }
            var w = document.createElement('span'), n = document.createElement('span');
            w.className = 'w'; n.textContent = t; n.style.setProperty('--i', i++); w.appendChild(n); f.appendChild(w);
          });
          node.replaceChild(f, c);
        });
      })(h);
      if (i) h.classList.add('is-split');
    });
    // photos keep moving slowly while they are on the screen
    var live = new IntersectionObserver(function (es) {
      es.forEach(function (e) { e.target.classList.toggle('is-live', e.isIntersecting); });
    });
    $$('.framed__img, .contact__img, .collage__main, .collage__private').forEach(function (el) { live.observe(el); });
  }

  /* ---------- Reveal on scroll ---------- */
  var revealEls = $$('[data-reveal]');
  // a photo that is still loading waits for its file (0.5 s at most), otherwise the effect is not seen
  function reveal(el) {
    var img = motion && $('img', el);
    var done = function () { el.classList.add('is-in'); };
    if (!img || img.complete) { done(); return; }
    img.addEventListener('load', done, { once: true }); setTimeout(done, 500);
  }
  if ('IntersectionObserver' in window) {    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (!e.isIntersecting) return;
        // cards in a horizontal track reveal together: off-screen cards must not
        // stay shifted down (it made swiping jump up/down on mobile)
        var track = e.target.parentElement && e.target.parentElement.closest('[data-track]');
        var group = track ? $$('[data-reveal]', track) : [e.target];
        group.forEach(function (el) { reveal(el); io.unobserve(el); });
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    revealEls.forEach(function (el) { io.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('is-in'); });
  }

  /* ---------- Header: solid on scroll, hide on scroll down ---------- */
  var header = $('[data-header]');
  var toTop = $('[data-to-top]');
  var readBar = $('[data-read-progress]');
  var article = $('[data-article]');
  var lastY = window.scrollY;
  var ticking = false;
  var parallax = $$(motion ? '[data-parallax], .contact__img, .collage__main' : '[data-parallax]');

  function onScroll() {
    var y = window.scrollY;
    var vh = window.innerHeight;
    if (header) {
      header.classList.toggle('is-solid', y > 40);
      // the header stays pinned: no hide-on-scroll (client request, round 7)
    }
    if (toTop) toTop.classList.toggle('is-visible', y > vh * 1.5);
    if (readBar && article) {
      var r = article.getBoundingClientRect();
      var total = r.height - vh * 0.6;
      var p = Math.min(1, Math.max(0, -r.top / (total > 0 ? total : 1)));
      readBar.style.transform = 'scaleX(' + p + ')';
    }
    parallax.forEach(function (el) {
      var rect = el.getBoundingClientRect();
      if (rect.bottom < 0 || rect.top > vh) return;
      var c = (rect.top + rect.height / 2 - vh / 2) / vh; // -1..1
      el.style.setProperty('--py', (c * -14).toFixed(1) + 'px');
    });
    lastY = y;
    ticking = false;
  }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();
  if (toTop) toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

  /* ---------- Menu ---------- */
  var menu = $('[data-menu]');
  var burger = $('[data-menu-open]');
  function setMenu(open) {
    if (!menu) return;
    menu.classList.toggle('is-open', open);
    menu.setAttribute('aria-hidden', String(!open));
    if (burger) burger.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('is-locked', open);
  }
  if (burger) burger.addEventListener('click', function () { setMenu(true); });
  $$('[data-menu-close], .menu__nav a').forEach(function (el) { el.addEventListener('click', function () { setMenu(false); }); });

  /* ---------- Ripple on buttons ---------- */
  document.addEventListener('pointerdown', function (e) {
    var b = e.target.closest('.btn');
    if (!b) return;
    var r = b.getBoundingClientRect();
    var s = Math.max(r.width, r.height) * 2.2;
    var dot = document.createElement('span');
    dot.className = 'ripple';
    dot.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
    b.appendChild(dot);
    setTimeout(function () { dot.remove(); }, 800);
  });

  /* ---------- Accordions (one open at a time) ---------- */
  $$('[data-accordion]').forEach(function (acc) {
    var items = $$('.acc__item', acc);
    items.forEach(function (item) {
      var head = $('.acc__head', item);
      head.addEventListener('click', function () {
        var willOpen = !item.classList.contains('is-open');
        items.forEach(function (it) {
          it.classList.remove('is-open');
          $('.acc__head', it).setAttribute('aria-expanded', 'false');
        });
        if (willOpen) { item.classList.add('is-open'); head.setAttribute('aria-expanded', 'true'); }
      });
    });
  });

  /* ---------- Carousels (native scroll-snap + drag + counter/progress) ---------- */
  $$('[data-carousel]').forEach(function (car) {
    var track = $('[data-track]', car);
    var cards = Array.prototype.slice.call(track.children);
    var count = $('[data-count]', car);
    var bar = $('[data-bar]', car);
    var prev = $('[data-prev]', car);
    var next = $('[data-next]', car);
    var n = cards.length;

    function step() { return cards.length > 1 ? cards[1].offsetLeft - cards[0].offsetLeft : track.clientWidth; }
    function update() {
      var max = track.scrollWidth - track.clientWidth;
      car.classList.toggle('is-static', max < 4);
      var i = Math.round(track.scrollLeft / step());
      if (track.scrollLeft >= max - 4) i = n - 1;
      i = Math.max(0, Math.min(n - 1, i));
      if (count) count.textContent = pad(i + 1) + ' / ' + pad(n);
      if (bar) bar.style.transform = 'scaleX(' + ((i + 1) / n) + ')';
      if (prev) prev.disabled = track.scrollLeft < 4;
      if (next) next.disabled = track.scrollLeft > max - 4;
    }
    track.addEventListener('scroll', function () { requestAnimationFrame(update); }, { passive: true });
    window.addEventListener('resize', update);
    update();
    if (prev) prev.addEventListener('click', function () { glide(-1); });
    if (next) next.addEventListener('click', function () { glide(1); });

    // mouse drag on desktop
    var down = false, sx = 0, sl = 0, moved = false;
    track.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      down = true; moved = false; sx = e.clientX; sl = track.scrollLeft;
    });
    window.addEventListener('pointermove', function (e) {
      if (!down) return;
      var dx = e.clientX - sx;
      if (Math.abs(dx) > 5) { moved = true; track.classList.add('is-dragging'); }
      if (moved) track.scrollLeft = sl - dx;
    });
    window.addEventListener('pointerup', function () {
      if (!down) return;
      down = false;
      if (moved) {
        var target = Math.round(track.scrollLeft / step()) * step();
        track.classList.remove('is-dragging');
        track.scrollLeft = track.scrollLeft; // keep position, then snap smoothly
        track.scrollTo({ left: target, behavior: 'smooth' });
      }
    });
    track.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);

    // moves by one card on its own while it is on the screen; waits after a touch, under the mouse and with keyboard focus
    var raf = 0, auto = null, hold = 0, AUTO = 3000;
    function stop() { if (raf) { cancelAnimationFrame(raf); raf = 0; track.style.scrollSnapType = ''; } }
    function glide(d) {
      stop();
      var max = track.scrollWidth - track.clientWidth, from = track.scrollLeft, t0 = performance.now();
      var to = Math.max(0, Math.min(max, (Math.round(from / step()) + d) * step()));
      if (d > 0 && from >= max - 4) to = 0;
      track.style.scrollSnapType = 'none';
      (function move(t) {
        var k = Math.min(1, Math.max(0, (t - t0) / 900)), e = 1 - Math.pow(1 - k, 4);
        track.scrollLeft = from + (to - from) * e;
        if (k < 1) raf = requestAnimationFrame(move); else { raf = 0; track.style.scrollSnapType = ''; }
      })(t0);
    }
    function touched() { hold = Date.now() + 5000; stop(); }
    ['pointerdown', 'touchstart', 'wheel'].forEach(function (n) { track.addEventListener(n, touched, { passive: true }); });
    track.addEventListener('touchend', function () { hold = Date.now() + 5000; }, { passive: true });
    if (motion) {
      new IntersectionObserver(function (es) {
        clearInterval(auto);
        if (es[es.length - 1].isIntersecting) auto = setInterval(function () {
          if (document.hidden || down || Date.now() < hold || track.scrollWidth - track.clientWidth < 4) return;
          if (car.matches(':focus-within') || (window.matchMedia('(hover: hover)').matches && car.matches(':hover'))) return;
          glide(1);
        }, AUTO);
      }, { threshold: 0.35 }).observe(track);
    }
  });

  /* ---------- Stacked slider (Elite Travel) ---------- */
  $$('[data-stack]').forEach(function (st) {
    var slides = $$('.stack__slide', st);
    var n = slides.length;
    var segs = $$('[data-segs] i', st);
    var count = $('[data-count]', st);
    var cur = 0, timer = null, AUTO = 3200;
    st.style.setProperty('--auto', AUTO / 1000 + 's');
    function render(dir) {
      slides.forEach(function (s, i) {
        var pos = (i - cur + n) % n;
        if (dir > 0 && pos === n - 1) {
          s.dataset.pos = 'out';
          setTimeout(function () { if (s.dataset.pos === 'out') { s.style.transition = 'none'; s.dataset.pos = '3'; s.offsetWidth; s.style.transition = ''; } }, 900);
        } else {
          s.dataset.pos = pos > 3 ? '3' : String(pos);
        }
      });
      segs.forEach(function (g, i) {
        g.classList.toggle('is-done', i < cur);
        g.classList.remove('is-active');
      });
      if (segs[cur]) { void segs[cur].offsetWidth; segs[cur].classList.add('is-active'); }
      if (count) count.textContent = pad(cur + 1) + ' / ' + pad(n);
    }
    function go(d) { cur = (cur + d + n) % n; render(d); restart(); }
    function restart() { clearTimeout(timer); timer = setTimeout(function () { go(1); }, AUTO); }
    $('[data-next]', st).addEventListener('click', function () { go(1); });
    $('[data-prev]', st).addEventListener('click', function () { go(-1); });
    var stage = $('.stack__stage', st), x0 = null;
    stage.addEventListener('pointerdown', function (e) { x0 = e.clientX; });
    stage.addEventListener('pointerup', function (e) { if (x0 === null) return; var dx = e.clientX - x0; x0 = null; if (Math.abs(dx) > 40) go(dx < 0 ? 1 : -1); });
    stage.addEventListener('click', function () { go(1); });
    // autoplay only while visible
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (es) {
        if (es[0].isIntersecting) { st.classList.remove('is-paused'); restart(); }
        else { st.classList.add('is-paused'); clearTimeout(timer); }
      }, { threshold: 0.3 }).observe(st);
    }
    render(0);
  });

  /* ---------- Testimonials ---------- */
  $$('[data-quotes]').forEach(function (q) {
    var items = $$('.quote', q);
    var n = items.length, cur = 0, timer = null;
    var count = $('[data-count]', q);
    var bar = $('[data-bar]', q);
    function show(i, dir) {
      var old = items[cur];
      cur = (i + n) % n;
      var nw = items[cur];
      if (old !== nw) {
        old.classList.remove('is-active', 'from-left');
        old.classList.add('is-leaving');
        old.classList.toggle('to-right', dir < 0);
        setTimeout(function () { old.classList.remove('is-leaving', 'to-right'); }, 900);
        nw.classList.toggle('from-left', dir < 0);
        void nw.offsetWidth;
        nw.classList.add('is-active');
      }
      if (count) count.innerHTML = pad(cur + 1) + '&nbsp; / &nbsp;' + pad(n);
      if (bar) bar.style.transform = 'translateX(' + (cur * 24) + 'px)';
      restart();
    }
    function restart() { clearTimeout(timer); timer = setTimeout(function () { show(cur + 1, 1); }, 8000); }
    $('[data-next]', q).addEventListener('click', function () { show(cur + 1, 1); });
    $('[data-prev]', q).addEventListener('click', function () { show(cur - 1, -1); });
    var x0 = null, stage = $('.quotes__stage', q);
    stage.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    stage.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; x0 = null; if (Math.abs(dx) > 40) show(cur + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1); });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (es) { if (es[0].isIntersecting) restart(); else clearTimeout(timer); }, { threshold: 0.3 }).observe(q);
    }
  });

  /* ---------- Modal ---------- */
  var modal = $('[data-modal]');
  var lastFocus = null;
  var MSG = {
    enquiry: ['PRIVATE ENQUIRY', 'Thank you', 'Your request has been sent. Our concierge will contact you personally within 24 hours, in complete confidence.'],
    subscribe: ['THE JOURNAL', 'Welcome', 'You are subscribed. Expect our finest stories and private invitations — never more than twice a month.']
  };
  function openModal(kind) {
    if (!modal) return;
    var own = (window.PE && window.PE.msg) || {};   // texts from Settings > Prime Encounters
    var m = own[kind] || MSG[kind] || MSG.enquiry;
    var c = $('.btn[data-modal-close] span', modal); if (c && own.close) c.textContent = own.close;
    $('[data-modal-eyebrow]', modal).textContent = m[0];
    $('[data-modal-title]', modal).textContent = m[1];
    $('[data-modal-text]', modal).textContent = m[2];
    lastFocus = document.activeElement;
    modal.classList.remove('is-open'); void modal.offsetWidth;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('is-locked');
    setTimeout(function () { var x = $('.modal__x', modal); if (x) x.focus({ preventScroll: true }); }, 100);
  }
  function closeModal() {
    if (!modal || !modal.classList.contains('is-open')) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('is-locked');
    if (lastFocus) lastFocus.focus({ preventScroll: true });
  }
  $$('[data-modal-close]').forEach(function (b) { b.addEventListener('click', closeModal); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal(); setMenu(false); } });
  window.bmOpenModal = openModal;

  /* ---------- Forms (static preview: modal only; WordPress: admin-ajax) ---------- */
  $$('[data-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var ok = true;
      $$('input[required], textarea[required]', form).forEach(function (f) {
        var valid = f.value.trim() !== '' && (f.type !== 'email' || /^\S+@\S+\.\S+$/.test(f.value));
        var wrap = f.closest('.field, .nl-field');
        if (wrap) wrap.classList.toggle('is-error', !valid);
        if (!valid && ok) { f.focus(); ok = false; }
      });
      if (!ok) return;
      var kind = form.getAttribute('data-form');
      if (window.PE && window.PE.ajax) {
        /* WordPress: send to admin-ajax (theme inc/forms.php) */
        var fd = new FormData(form);
        fd.append('action', 'pe_' + kind);
        fd.append('nonce', window.PE.nonce);
        var btn = $('button[type="submit"]', form); if (btn) btn.disabled = true;
        fetch(window.PE.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (j) {
            if (j && j.success) { openModal(kind); form.reset(); }
            else { window.alert((j && j.data && j.data.message) || 'Sorry, something went wrong. Please try again or email us.'); }
          })
          .catch(function () { window.alert('Sorry, something went wrong. Please try again or email us.'); })
          .then(function () { if (btn) btn.disabled = false; });
        return;
      }
      openModal(kind);
      form.reset();
    });
    form.addEventListener('input', function (e) { var w = e.target.closest('.field, .nl-field'); if (w) w.classList.remove('is-error'); });
  });

  /* ---------- Articles list: category tabs ---------- */
  var tabs = $('[data-tabs]');
  if (tabs) {
    var cards = $$('[data-cat]');
    var applyTab = function (btn) {
      var cat = btn.getAttribute('data-filter');
      $$('button', tabs).forEach(function (b) { b.classList.toggle('is-active', b === btn); b.setAttribute('aria-selected', String(b === btn)); });
      var k = 0;
      cards.forEach(function (c) {
        var show = cat === 'all' || c.getAttribute('data-cat') === cat;
        c.classList.toggle('is-hidden', !show);
        c.classList.remove('is-filtering');
        if (show) { void c.offsetWidth; c.style.setProperty('--fd', (k++ * 0.07) + 's'); c.classList.add('is-filtering'); c.classList.add('is-in'); }
      });
    };
    $$('button', tabs).forEach(function (b) { b.addEventListener('click', function () { applyTab(b); }); });
    var fromHash = function (scroll) {
      var hash = location.hash.replace('#', '');
      var btn = hash && $('[data-filter="' + hash + '"]', tabs);
      if (!btn) return;
      applyTab(btn);
      if (scroll) tabs.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };
    fromHash(false);
    // footer links (VIDEOS, CITY GUIDE…) on this same page only change the hash
    window.addEventListener('hashchange', function () { fromHash(true); });
  }
  var more = $('[data-more]');
  if (more) {
    more.addEventListener('click', function () {
      var hidden = $$('[data-cat].is-more');
      hidden.forEach(function (c, i) { c.classList.remove('is-more', 'is-hidden'); c.style.setProperty('--fd', (i * 0.08) + 's'); c.classList.add('is-filtering', 'is-in'); });
      more.closest('.more-wrap').remove();
    });
  }

  /* ---------- Article: table of contents highlight + share ---------- */
  var toc = $$('.toc a');
  if (toc.length && 'IntersectionObserver' in window) {
    var map = {};
    toc.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
    var obs = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (e.isIntersecting) { toc.forEach(function (a) { a.classList.remove('is-active'); }); var a = map[e.target.id]; if (a) a.classList.add('is-active'); }
      });
    }, { rootMargin: '-20% 0px -70% 0px' });
    Object.keys(map).forEach(function (id) { var h = document.getElementById(id); if (h) obs.observe(h); });
  }
  var copy = $('[data-copy]');
  if (copy) {
    copy.addEventListener('click', function () {
      var done = function () { var t = $('.copied'); if (t) { t.classList.add('is-on'); setTimeout(function () { t.classList.remove('is-on'); }, 1800); } };
      if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(done, done); else done();
    });
  }

  /* ---------- Hero slider ---------- */
  (function () {
    var root = $('[data-hero-slider]'); if (!root) return;
    var slides = $$('.hero__slide', root), dots = $$('.hero__dots i');
    var n = slides.length, cur = 0, timer = null, T = 4500;
    if (n < 2) return;
    function load(sl) {
      $$('[data-srcset]', sl).forEach(function (e) { e.srcset = e.getAttribute('data-srcset'); e.removeAttribute('data-srcset'); });
      $$('img[data-src]', sl).forEach(function (e) { e.src = e.getAttribute('data-src'); e.removeAttribute('data-src'); });
    }
    function mark() {
      dots.forEach(function (d, i) { d.classList.remove('is-on'); d.classList.toggle('is-done', i < cur); });
      if (dots[cur]) { void dots[cur].offsetWidth; dots[cur].classList.add('is-on'); }
    }
    function go(i) {
      root.classList.add('is-moving');
      var old = slides[cur];
      old.classList.remove('is-active'); old.classList.add('is-leaving');
      setTimeout(function () { old.classList.remove('is-leaving'); }, 1700);
      cur = (i + n) % n; slides[cur].classList.remove('is-leaving'); load(slides[cur]); load(slides[(cur + 1) % n]);
      slides[cur].classList.add('is-active'); mark(); plan();
    }
    function plan() { clearTimeout(timer); timer = setTimeout(function () { go(cur + 1); }, T); }
    document.documentElement.style.setProperty('--hero-t', T / 1000 + 's');
    window.addEventListener('load', function () { load(slides[1]); setTimeout(function () { slides.forEach(load); }, 1500); });
    document.addEventListener('visibilitychange', function () { if (document.hidden) clearTimeout(timer); else plan(); });
    // swipe on touch screens
    var x0 = null, hero = root.parentNode;
    hero.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    hero.addEventListener('touchend', function (e) {
      if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 50) go(cur + (dx < 0 ? 1 : -1));
    }, { passive: true });
    mark(); plan();
  })();

  /* ---------- Video pop-up: any element with data-video ---------- */
  (function () {
    var box = null, last = null;
    function close() {
      if (!box) return;
      document.removeEventListener('keydown', key); box.remove(); box = null;
      document.documentElement.classList.remove('has-video');
      if (last) last.focus({ preventScroll: true });
    }
    function key(e) { if (e.key === 'Escape') close(); }
    function open(el) {
      close(); last = el;
      box = document.createElement('div'); box.className = 'vbox'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true'); box.setAttribute('aria-label', 'Video');
      box.innerHTML = '<button class="vbox__x" type="button" aria-label="Close video"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 2l16 16M18 2L2 18" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button><div class="vbox__frame"></div>';
      var file = el.getAttribute('data-video-type') === 'file', v = document.createElement(file ? 'video' : 'iframe');
      if (file) { v.controls = true; v.autoplay = true; v.playsInline = true; } else { v.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media'; v.allowFullscreen = true; v.title = 'Video'; }
      v.src = el.getAttribute('data-video'); box.lastChild.appendChild(v);
      box.addEventListener('click', function (e) { if (e.target === box || e.target.closest('.vbox__x')) close(); });
      document.body.appendChild(box); document.documentElement.classList.add('has-video');
      document.addEventListener('keydown', key); box.firstChild.focus({ preventScroll: true });
    }
    document.addEventListener('click', function (e) { var el = e.target.closest('[data-video]'); if (el) { e.preventDefault(); open(el); } });
    document.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('figure[data-video]')) { e.preventDefault(); open(e.target); } });
  })();

  /* ---------- Cookie notice ---------- */
  (function () {
    var box = $('[data-cookie]'); if (!box) return;
    var KEY = 'pe-cookie-consent', saved = null;
    try { saved = localStorage.getItem(KEY); } catch (e) {}
    window.PE_CONSENT = saved;
    if (saved) return;
    setTimeout(function () { box.hidden = false; }, 1200);
    function choose(v) {
      try { localStorage.setItem(KEY, v); } catch (e) {}
      window.PE_CONSENT = v; box.hidden = true;
      document.dispatchEvent(new CustomEvent('pe:consent', { detail: v }));
    }
    $('[data-cookie-yes]', box).addEventListener('click', function () { choose('accepted'); });
    $('[data-cookie-no]', box).addEventListener('click', function () { choose('declined'); });
  })();
})();
