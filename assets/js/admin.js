/* SurgiMed — back-office */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  // Sidebar mobile
  const tg = $('#sbToggle'), ov = $('#sbOverlay');
  if (tg) tg.addEventListener('click', () => document.body.classList.toggle('sb-open'));
  if (ov) ov.addEventListener('click', () => document.body.classList.remove('sb-open'));

  // Confirmations
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-confirm]');
    if (b && !window.confirm(b.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
  }, true);

  // Lignes cliquables
  $$('tr[data-href]').forEach((tr) => tr.addEventListener('click', (e) => {
    if (e.target.closest('a, button, input, form')) return;
    location.href = tr.dataset.href;
  }));

  // Interrupteurs (visible / vedette)
  const csrf = ($('#csrf') || {}).value || ($('input[name=_csrf]') || {}).value || '';
  $$('.switch[data-toggle-url]').forEach((sw) => sw.addEventListener('click', async () => {
    sw.classList.add('busy');
    try {
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('field', sw.dataset.field);
      const r = await fetch(sw.dataset.toggleUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const j = await r.json();
      if (j.ok) {
        sw.classList.toggle('on', !!j.value);
        if (sw.dataset.field === 'active') sw.closest('tr')?.classList.toggle('dim', !j.value);
      }
    } catch (err) { alert('Erreur réseau, veuillez réessayer.'); }
    sw.classList.remove('busy');
  }));

  // Formulaire article : mode de prix + soldes
  const form = $('#productForm');
  if (form) {
    const modeInputs = $$('input[name=price_mode]', form);
    const syncMode = () => {
      const m = (modeInputs.find((i) => i.checked) || {}).value || 'price';
      $$('[data-mode]', form).forEach((el) => { el.hidden = el.dataset.mode !== m; });
    };
    modeInputs.forEach((i) => i.addEventListener('change', syncMode));

    const onSale = $('#on_sale'), saleField = $('#saleField'), price = $('#price'), sale = $('#sale_price'), hint = $('#saleHint');
    const num = (v) => parseFloat(String(v).replace(/\s/g, '').replace(',', '.'));
    const syncSale = () => {
      if (!onSale) return;
      saleField.hidden = !onSale.checked;
      const p = num(price.value), s = num(sale.value);
      if (hint) hint.textContent = p > 0 && s > 0 && s < p ? `Remise affichée : -${Math.round((1 - s / p) * 100)} %` : '';
    };
    [onSale, price, sale].forEach((el) => el && el.addEventListener('input', syncSale));
    syncSale();

    // Aperçu des nouvelles photos (+ dépôt par glisser)
    const fileInput = $('#images'), preview = $('#imgPreview'), addZone = $('.img-add');
    const showPreview = () => {
      preview.innerHTML = '';
      Array.from(fileInput.files).forEach((f) => {
        if (!f.type.startsWith('image/')) return;
        const fig = document.createElement('figure');
        const img = document.createElement('img');
        img.src = URL.createObjectURL(f);
        const cap = document.createElement('figcaption');
        cap.textContent = 'Nouvelle';
        fig.append(img, cap);
        preview.append(fig);
      });
    };
    if (fileInput) {
      fileInput.addEventListener('change', showPreview);
      ['dragenter', 'dragover'].forEach((ev) => addZone.addEventListener(ev, (e) => { if (e.dataTransfer.types.includes('Files')) { e.preventDefault(); addZone.classList.add('drop'); } }));
      ['dragleave', 'drop'].forEach((ev) => addZone.addEventListener(ev, () => addZone.classList.remove('drop')));
      addZone.addEventListener('drop', (e) => {
        if (!e.dataTransfer.files.length) return;
        e.preventDefault();
        fileInput.files = e.dataTransfer.files;
        showPreview();
      });
    }

    // Suppression : retour visuel
    $$('.img-del input', form).forEach((cb) => cb.addEventListener('change', () => cb.closest('.img-item').classList.toggle('to-delete', cb.checked)));

    // Réordonner les photos existantes
    const grid = $('#imgGrid');
    let dragged = null;
    $$('.img-item', grid).forEach((it) => {
      it.addEventListener('dragstart', (e) => { dragged = it; it.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; });
      it.addEventListener('dragend', () => { it.classList.remove('dragging'); $$('.img-item', grid).forEach((x) => x.classList.remove('over')); dragged = null; });
      it.addEventListener('dragover', (e) => { if (!dragged || dragged === it) return; e.preventDefault(); it.classList.add('over'); });
      it.addEventListener('dragleave', () => it.classList.remove('over'));
      it.addEventListener('drop', (e) => {
        if (!dragged || dragged === it) return;
        e.preventDefault();
        it.classList.remove('over');
        const items = $$('.img-item', grid);
        if (items.indexOf(dragged) < items.indexOf(it)) it.after(dragged); else it.before(dragged);
      });
    });

    // Avertir si on quitte sans enregistrer
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }

  // Onglets paramètres
  const tabs = $$('.tabs .tab');
  if (tabs.length) {
    const input = $('#tabInput');
    tabs.forEach((t) => t.addEventListener('click', () => {
      tabs.forEach((x) => x.classList.toggle('active', x === t));
      $$('.tab-pane').forEach((p) => { p.hidden = p.dataset.pane !== t.dataset.tab; });
      if (input) input.value = t.dataset.tab;
      history.replaceState(null, '', '?onglet=' + t.dataset.tab);
    }));
  }

  // Modèle de réponse devis
  const useTpl = $('#useTemplate');
  if (useTpl) useTpl.addEventListener('click', () => {
    const ta = $('#reply');
    if (ta.value.trim() && !confirm('Remplacer le texte actuel par le modèle ?')) return;
    ta.value = $('#replyTemplate').content.textContent;
    ta.focus();
  });

  // Fermer les messages flash automatiquement
  setTimeout(() => $$('.flash-success').forEach((f) => { f.style.transition = 'opacity .5s'; f.style.opacity = '0'; setTimeout(() => f.remove(), 500); }), 5000);
})();

/* Notifications en direct : nouvelles commandes, devis et messages */
(function () {
  'use strict';
  const url = document.body.dataset.notifUrl;
  if (!url) return;
  const base = document.body.dataset.base;
  const box = document.getElementById('toasts');
  const btn = document.getElementById('notifBtn');
  const badge = document.getElementById('notifCount');
  const title = document.title;
  const KEY = 'sm_notif_seen';
  let seen = JSON.parse(localStorage.getItem(KEY) || 'null');

  const beep = () => {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      [880, 1320].forEach((f, i) => {
        const o = ctx.createOscillator(), g = ctx.createGain();
        o.frequency.value = f; o.connect(g); g.connect(ctx.destination);
        g.gain.setValueAtTime(.0001, ctx.currentTime + i * .18);
        g.gain.exponentialRampToValueAtTime(.25, ctx.currentTime + i * .18 + .02);
        g.gain.exponentialRampToValueAtTime(.0001, ctx.currentTime + i * .18 + .16);
        o.start(ctx.currentTime + i * .18); o.stop(ctx.currentTime + i * .18 + .17);
      });
    } catch (e) {}
  };
  const toast = (text, href) => {
    const t = document.createElement('a');
    t.className = 'toast'; t.href = href; t.textContent = text;
    box.append(t);
    setTimeout(() => t.classList.add('out'), 9000);
    setTimeout(() => t.remove(), 9600);
  };
  const notify = (text, href) => {
    toast(text, href);
    if ('Notification' in window && Notification.permission === 'granted') {
      const n = new Notification('SurgiMed', { body: text, icon: base.replace(/admin$/, '') + 'assets/img/logo-icon.png' });
      n.onclick = () => { window.focus(); location.href = href; };
    }
  };
  const refreshBtn = () => {
    if (!btn) return;
    const on = 'Notification' in window && Notification.permission === 'granted';
    btn.classList.toggle('on', on);
    btn.title = on ? 'Notifications du navigateur activées' : 'Cliquez pour activer les notifications du navigateur';
  };
  if (btn) btn.addEventListener('click', () => {
    if ('Notification' in window && Notification.permission !== 'granted') Notification.requestPermission().then(refreshBtn);
    else location.href = base + '/commandes?status=new';
  });
  refreshBtn();

  const poll = async () => {
    try {
      const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
      if (!r.ok) return;
      const d = await r.json();
      const ids = { o: d.last_order ? +d.last_order.id : 0, q: d.last_quote ? +d.last_quote.id : 0, m: d.last_message ? +d.last_message.id : 0 };
      if (seen) {
        let ding = false;
        if (ids.o > seen.o) { ding = true; notify(`Nouvelle commande ${d.last_order.order_number} — ${d.last_order.first_name} ${d.last_order.last_name}`, `${base}/commandes/${ids.o}`); }
        if (ids.q > seen.q) { ding = true; notify(`Nouvelle demande de devis — ${d.last_quote.company || d.last_quote.name}`, `${base}/devis/${ids.q}`); }
        if (ids.m > seen.m) { ding = true; notify(`Nouveau message de ${d.last_message.name}`, `${base}/messages/${ids.m}`); }
        if (ding) beep();
      }
      seen = ids;
      localStorage.setItem(KEY, JSON.stringify(ids));
      const total = d.orders + d.quotes + d.messages;
      if (badge) { badge.hidden = !total; badge.textContent = total; }
      document.title = total ? `(${total}) ${title}` : title;
    } catch (e) {}
  };
  poll();
  setInterval(poll, 30000);
})();
