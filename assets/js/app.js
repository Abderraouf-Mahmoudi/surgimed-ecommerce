/* SurgiMed — interactions front (vanilla JS, sans dépendance) */
(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const S = window.SURGIMED || { base: '', csrf: '' };

  /* ---- Header au scroll, progression, retour haut ---- */
  const header = $('#header'), progress = $('#pageProgress'), toTop = $('#toTop'), sticky = $('#stickyBuy');
  const buyBox = $('.pdp-buy');
  let ticking = false;
  function onScroll() {
    const y = window.scrollY, h = document.documentElement.scrollHeight - innerHeight;
    header && header.classList.toggle('scrolled', y > 10);
    progress && (progress.style.width = (h > 0 ? (y / h) * 100 : 0) + '%');
    toTop && toTop.classList.toggle('show', y > 700);
    if (sticky && buyBox) {
      const r = buyBox.getBoundingClientRect();
      sticky.classList.toggle('show', r.bottom < 0);
    }
    ticking = false;
  }
  addEventListener('scroll', () => { if (!ticking) { requestAnimationFrame(onScroll); ticking = true; } }, { passive: true });
  onScroll();
  toTop && toTop.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));

  /* ---- Menu mobile ---- */
  const nav = $('#mainnav'), overlay = $('#navOverlay');
  const openNav = (o) => { nav && nav.classList.toggle('open', o); overlay && overlay.classList.toggle('open', o); document.body.style.overflow = o ? 'hidden' : ''; document.body.classList.toggle('nav-open', o); };
  $('#burger') && $('#burger').addEventListener('click', () => openNav(true));
  $('#navClose') && $('#navClose').addEventListener('click', () => openNav(false));
  overlay && overlay.addEventListener('click', () => openNav(false));

  /* ---- Filtres mobile ---- */
  const filters = $('#filters');
  const filterOverlay = $('.nav-overlay[data-close-filters]');
  const openFilters = (o) => { filters && filters.classList.toggle('open', o); filterOverlay && filterOverlay.classList.toggle('open', o); };
  $$('[data-open-filters]').forEach(b => b.addEventListener('click', () => openFilters(true)));
  $$('[data-close-filters]').forEach(b => b.addEventListener('click', () => openFilters(false)));
  $$('[data-autosubmit]').forEach(i => i.addEventListener('change', () => i.form.submit()));

  /* ---- Reveal au scroll ---- */
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
    $$('.reveal').forEach((el, i) => {
      if (!el.style.getPropertyValue('--d') && el.classList.contains('pcard')) el.style.setProperty('--d', (i % 4) * 70 + 'ms');
      io.observe(el);
    });
    /* compteurs */
    const co = new IntersectionObserver((entries) => {
      entries.forEach(en => {
        if (!en.isIntersecting) return;
        const el = en.target, target = +el.dataset.count, suf = el.dataset.suffix || '+', t0 = performance.now(), dur = 1600;
        const step = (t) => {
          const p = Math.min(1, (t - t0) / dur), v = Math.round(target * (1 - Math.pow(1 - p, 3)));
          el.textContent = v + (p === 1 ? suf : '');
          if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step); co.unobserve(el);
      });
    }, { threshold: .6 });
    $$('[data-count]').forEach(el => co.observe(el));
  } else {
    $$('.reveal').forEach(el => el.classList.add('in'));
  }

  /* ---- Effet tilt/lumière sur l'image hero ---- */
  const tilt = $('.tilt');
  if (tilt && matchMedia('(hover: hover)').matches) {
    tilt.addEventListener('mousemove', (e) => {
      const r = tilt.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      tilt.style.transform = `perspective(1000px) rotateY(${(x - .5) * 8}deg) rotateX(${(.5 - y) * 8}deg)`;
      tilt.style.setProperty('--mx', x * 100 + '%'); tilt.style.setProperty('--my', y * 100 + '%');
    });
    tilt.addEventListener('mouseleave', () => { tilt.style.transform = ''; });
  }

  /* ---- Onglets ---- */
  $$('.tabs').forEach(tabs => {
    $$('.tab[data-tab]', tabs).forEach(btn => btn.addEventListener('click', () => {
      $$('.tab[data-tab]', tabs).forEach(b => b.classList.toggle('active', b === btn));
      const scope = tabs.parentElement.parentElement;
      $$('.tab-panel', scope).forEach(p => p.classList.toggle('active', p.id === btn.dataset.tab));
      $$('#' + btn.dataset.tab + ' .reveal').forEach(el => el.classList.add('in'));
    }));
  });

  /* ---- Quantités ---- */
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-qty]');
    if (!b) return;
    const input = b.parentElement.querySelector('input');
    const min = input.min !== '' ? +input.min : 1;
    input.value = Math.max(min, Math.min(+input.max || 9999, (+input.value || 0) + +b.dataset.qty));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });

  /* ---- Toasts ---- */
  function toast(msg, type = 'success') {
    const t = document.createElement('div');
    t.className = 'toast toast-' + type;
    t.innerHTML = '<span></span><button class="toast-close" aria-label="Fermer">&times;</button>';
    t.firstChild.textContent = msg;
    document.body.appendChild(t);
    requestAnimationFrame(() => t.classList.add('show'));
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 600); }, 3500);
  }
  $$('.toast.show').forEach(t => setTimeout(() => { t.classList.remove('show'); }, 5000));
  document.addEventListener('click', (e) => { const c = e.target.closest('.toast-close'); if (c) c.parentElement.classList.remove('show'); });

  function setBadge(sel, n) {
    $$(sel).forEach(b => { b.textContent = n; b.hidden = !n; b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump'); });
  }

  /* ---- Ajout panier / devis en AJAX ---- */
  const mini = $('#miniCart');
  let miniTimer;
  async function postForm(form) {
    const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
    return res.json();
  }
  document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (form.matches('[data-cart-form]')) {
      e.preventDefault();
      const btn = form.querySelector('button[type=submit]'); btn && (btn.disabled = true);
      try {
        const d = await postForm(form);
        if (d.ok) {
          setBadge('[data-cart-count]', d.count);
          if (mini && d.product) {
            $('#miniCartImg').src = d.product.image; $('#miniCartName').textContent = d.product.name;
            mini.classList.add('show'); clearTimeout(miniTimer); miniTimer = setTimeout(() => mini.classList.remove('show'), 4000);
          } else toast(d.message);
          flyToCart(form);
        } else toast(d.message || 'Erreur', 'error');
      } catch (err) { form.submit(); }
      btn && (btn.disabled = false);
    } else if (form.matches('[data-quote-form]')) {
      e.preventDefault();
      try {
        const d = await postForm(form);
        if (d.ok) {
          setBadge('[data-quote-count]', d.count);
          if (form.dataset.redirect) { location.href = form.dataset.redirect; return; }
          toast(d.message);
        } else toast(d.message || 'Erreur', 'error');
      } catch (err) { form.submit(); }
    } else if (form.matches('[data-ajax]')) {
      e.preventDefault();
      try { const d = await postForm(form); toast(d.message, d.ok ? 'success' : 'error'); if (d.ok) form.reset(); } catch (err) { form.submit(); }
    }
  });

  function flyToCart(form) {
    const card = form.closest('.pcard, .pdp, .sticky-buy');
    const img = card && card.querySelector('img');
    const target = $('.cart-link');
    if (!img || !target || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const a = img.getBoundingClientRect(), b = target.getBoundingClientRect();
    const clone = img.cloneNode();
    Object.assign(clone.style, { position: 'fixed', left: a.left + 'px', top: a.top + 'px', width: a.width + 'px', height: a.height + 'px', objectFit: 'cover', borderRadius: '16px', zIndex: 500, transition: 'all .8s cubic-bezier(.6,-0.2,.4,1)', pointerEvents: 'none', opacity: 1 });
    document.body.appendChild(clone);
    requestAnimationFrame(() => Object.assign(clone.style, { left: b.left + b.width / 2 - 15 + 'px', top: b.top + b.height / 2 - 15 + 'px', width: '30px', height: '30px', opacity: .3, borderRadius: '50%' }));
    setTimeout(() => clone.remove(), 850);
  }

  /* ---- Panier : mise à jour auto des quantités ---- */
  const cartForm = $('#cartForm');
  if (cartForm) {
    let t;
    cartForm.addEventListener('change', (e) => {
      if (!e.target.matches('[data-autosave]')) return;
      clearTimeout(t);
      t = setTimeout(() => cartForm.submit(), 600);
    });
  }

  /* ---- Toggle (création de compte au checkout) ---- */
  $$('[data-toggle]').forEach(cb => cb.addEventListener('change', () => { const t = $(cb.dataset.toggle); t && t.classList.toggle('open', cb.checked); }));

  /* ---- Galerie produit + lightbox ---- */
  const gal = $('#galleryMain');
  if (gal) {
    const imgs = $$('img', gal), thumbs = $$('.thumb');
    let idx = 0;
    const show = (i) => {
      idx = (i + imgs.length) % imgs.length;
      imgs.forEach((im, k) => im.classList.toggle('active', k === idx));
      thumbs.forEach((th, k) => th.classList.toggle('active', k === idx));
    };
    thumbs.forEach(th => th.addEventListener('click', () => show(+th.dataset.thumb)));
    $$('[data-gal]', gal).forEach(b => b.addEventListener('click', (e) => { e.stopPropagation(); show(idx + +b.dataset.gal); }));
    const lb = $('#lightbox'), lbImg = lb && $('img', lb);
    const lbShow = () => { lbImg.src = imgs[idx].src; };
    gal.addEventListener('click', () => { if (!lb) return; lbShow(); lb.classList.add('open'); });
    lb && lb.addEventListener('click', (e) => {
      if (e.target.closest('.lb-nav')) { show(idx + (e.target.closest('.next') ? 1 : -1)); lbShow(); return; }
      if (e.target !== lbImg) lb.classList.remove('open');
    });
    document.addEventListener('keydown', (e) => {
      if (!lb || !lb.classList.contains('open')) return;
      if (e.key === 'Escape') lb.classList.remove('open');
      if (e.key === 'ArrowRight') { show(idx + 1); lbShow(); }
      if (e.key === 'ArrowLeft') { show(idx - 1); lbShow(); }
    });
    let sx = null;
    gal.addEventListener('touchstart', (e) => { sx = e.touches[0].clientX; }, { passive: true });
    gal.addEventListener('touchend', (e) => { if (sx === null) return; const dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 40) show(idx + (dx < 0 ? 1 : -1)); sx = null; });
  }

  /* ---- Recherche instantanée ---- */
  const si = $('#searchInput'), box = $('#searchSuggest');
  const stg = $('#searchToggle'), sform = si ? si.closest('form') : null;
  if (stg && sform) {
    stg.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = sform.classList.toggle('open');
      if (open) setTimeout(() => si.focus(), 50);
    });
    document.addEventListener('click', (e) => { if (sform.classList.contains('open') && !sform.contains(e.target)) sform.classList.remove('open'); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') sform.classList.remove('open'); });
  }
  if (si && box) {
    let t, ctrl;
    si.addEventListener('input', () => {
      clearTimeout(t);
      const q = si.value.trim();
      if (q.length < 2) { box.classList.remove('open'); return; }
      t = setTimeout(async () => {
        ctrl && ctrl.abort(); ctrl = new AbortController();
        try {
          const r = await fetch(S.base + '/api/recherche?q=' + encodeURIComponent(q), { signal: ctrl.signal });
          const d = await r.json();
          box.innerHTML = '';
          if (!d.items.length) { box.innerHTML = '<a class="s-all">Aucun résultat — appuyez sur Entrée</a>'; }
          d.items.forEach(it => {
            const a = document.createElement('a'); a.href = it.url;
            a.innerHTML = '<img alt=""><span class="s-name"></span><span class="s-price"></span>';
            a.querySelector('img').src = it.image;
            a.querySelector('.s-name').textContent = it.name;
            const sm = document.createElement('small'); sm.textContent = it.cat || ''; a.querySelector('.s-name').appendChild(sm);
            a.querySelector('.s-price').textContent = it.price;
            box.appendChild(a);
          });
          if (d.items.length) { const all = document.createElement('a'); all.className = 's-all'; all.href = d.all; all.textContent = 'Voir tous les résultats →'; box.appendChild(all); }
          box.classList.add('open');
        } catch (err) { /* ignore */ }
      }, 220);
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('.search')) box.classList.remove('open'); });
    si.addEventListener('focus', () => { if (box.children.length && si.value.trim().length >= 2) box.classList.add('open'); });
  }
})();
