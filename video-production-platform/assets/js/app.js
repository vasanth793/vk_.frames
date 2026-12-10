/* =====================================================================
   VK.Frames — core front-end platform
   Vanilla ES6. API client, tables, modals, forms, charts, kanban,
   calendar, toasts, notifications, theme + global search.
   ===================================================================== */
(() => {
'use strict';
const { base, csrf } = window.VKF;

/* ------------------------------------------------------------- utils */
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) =>
  ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const fmtMoney = (n) => {
  const num = Number(n || 0);
  return '₹' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};
const fmtDate = (d) => d ? new Date(d.replace(' ', 'T')).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : '—';
const fmtDT = (d) => d ? new Date(d.replace(' ', 'T')).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
const qs = (sel, el = document) => el.querySelector(sel);
const qsa = (sel, el = document) => [...el.querySelectorAll(sel)];

/* ---------------------------------------------------------------- API */
async function apiCall(resource, { method = 'GET', params = {}, body = null } = {}) {
  const url = new URL(`${base}/api/index.php`, window.location.href);
  url.searchParams.set('resource', resource);
  Object.entries(params).forEach(([k, v]) => { if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v); });
  const opts = { method, headers: { 'X-CSRF-Token': csrf }, credentials: 'same-origin' };
  if (body) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
  const res = await fetch(url, opts);
  let data;
  try { data = await res.json(); } catch { data = { ok: false, error: 'Unexpected server response.' }; }
  if (!res.ok || data.ok === false) {
    const err = new Error(data.error || `Request failed (${res.status})`);
    err.status = res.status;
    throw err;
  }
  return data;
}
const api = {
  list: (resource, params = {}) => apiCall(resource, { params }),
  get: (resource, id) => apiCall(resource, { params: { id } }),
  create: (resource, body) => apiCall(resource, { method: 'POST', body }),
  update: (resource, id, body) => apiCall(resource, { method: 'PUT', params: { id }, body }),
  delete: (resource, id) => apiCall(resource, { method: 'DELETE', params: { id } }),
};

/* ------------------------------------------------------------- toasts */
function toast(type, title, msg = '') {
  const box = qs('#toasts'); if (!box) return;
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `<div><div class="t-title">${esc(title)}</div>${msg ? `<div class="t-msg">${esc(msg)}</div>` : ''}</div>`;
  box.appendChild(el);
  setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .3s'; setTimeout(() => el.remove(), 320); }, 4200);
}

function confirmDialog(message, { danger = true, okLabel = 'Delete' } = {}) {
  return new Promise((resolve) => {
    const m = openModal({
      title: 'Please confirm', width: '420px',
      body: `<p style="margin:0">${esc(message)}</p>`,
      footer: (mEl) => {
        const cancel = mkBtn('Cancel', 'btn-outline'), ok = mkBtn(okLabel, danger ? 'btn-danger' : 'btn-primary');
        cancel.onclick = () => { mEl.remove(); resolve(false); };
        ok.onclick = () => { mEl.remove(); resolve(true); };
        return [cancel, ok];
      },
    });
  });
}
function mkBtn(label, cls = 'btn-outline') {
  const b = document.createElement('button');
  b.className = `btn ${cls}`; b.type = 'button'; b.textContent = label; return b;
}

/* ------------------------------------------------------------- modals */
function openModal({ title, body, footer = null, wide = false, width = null, onOpen = null }) {
  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.innerHTML = `
    <div class="modal ${wide ? 'wide' : ''}" ${width ? `style="max-width:${width}"` : ''} role="dialog" aria-modal="true" aria-label="${esc(title)}">
      <div class="modal-head"><h3>${esc(title)}</h3><button class="btn-icon" data-close aria-label="Close">✕</button></div>
      <div class="modal-body"></div>
      <div class="modal-foot" hidden></div>
    </div>`;
  const close = () => backdrop.remove();
  backdrop.addEventListener('click', (ev) => { if (ev.target === backdrop || ev.target.hasAttribute('data-close')) close(); });
  document.addEventListener('keydown', function escKey(ev) {
    if (ev.key === 'Escape') { close(); document.removeEventListener('keydown', escKey); }
  });
  const bodyEl = qs('.modal-body', backdrop);
  if (typeof body === 'string') bodyEl.innerHTML = body; else bodyEl.appendChild(body);
  const footEl = qs('.modal-foot', backdrop);
  if (footer) {
    footEl.hidden = false;
    const btns = footer(backdrop);
    (Array.isArray(btns) ? btns : [btns]).forEach((b) => footEl.appendChild(b));
  }
  document.body.appendChild(backdrop);
  if (onOpen) onOpen(backdrop);
  return { el: backdrop, close, body: bodyEl };
}

/* -------------------------------------------------------------- forms */
/** fields: [{name,label,type,required,options,value,span,hint,min,max,step,placeholder}] */
function buildForm(fields, values = {}) {
  const form = document.createElement('form');
  form.className = 'form-grid';
  form.setAttribute('autocomplete', 'off');
  fields.forEach((f) => {
    const wrap = document.createElement('div');
    wrap.className = `field ${f.span === 2 ? 'span-2' : ''}`;
    const id = `f_${f.name}`;
    wrap.innerHTML = `<label for="${id}">${esc(f.label)}${f.required ? ' *' : ''}</label>`;
    let input;
    if (f.type === 'select') {
      input = document.createElement('select');
      input.innerHTML = (f.options || []).map((o) =>
        `<option value="${esc(o.value)}">${esc(o.label)}</option>`).join('');
    } else if (f.type === 'textarea') {
      input = document.createElement('textarea');
    } else {
      input = document.createElement('input');
      input.type = f.type || 'text';
      if (f.min !== undefined) input.min = f.min;
      if (f.max !== undefined) input.max = f.max;
      if (f.step !== undefined) input.step = f.step;
    }
    input.id = id; input.name = f.name;
    if (f.placeholder) input.placeholder = f.placeholder;
    const val = values[f.name] ?? f.value ?? '';
    if (f.type !== 'password' || val) input.value = val ?? '';
    if (f.required) input.required = true;
    wrap.appendChild(input);
    if (f.hint) { const h = document.createElement('p'); h.className = 'hint'; h.textContent = f.hint; wrap.appendChild(h); }
    form.appendChild(wrap);
  });
  form.collect = () => {
    const out = {};
    let valid = true;
    for (const f of fields) {
      const el = form.elements[f.name];
      if (!el) continue;
      let v = el.value;
      if (f.required && String(v).trim() === '') { el.focus(); el.reportValidity?.(); valid = false; continue; }
      if ((f.type === 'number') && v !== '') v = Number(v);
      out[f.name] = v === '' ? null : v;
    }
    if (!valid) throw new Error('Please fill all required fields.');
    return out;
  };
  return form;
}

/* ------------------------------------------------------------- badges */
const BADGES = {
  // generic status colors: key prefix → badge class
  new: 'cream', draft: 'gray', sent: 'amber', viewed: 'amber', approved: 'green',
  paid: 'green', completed: 'green', delivered: 'green', done: 'green', active: 'green',
  converted: 'green', final_delivery: 'green', approved_q: 'green',
  partial: 'amber', planning: 'amber', scheduled: 'amber', production: 'amber',
  editing: 'amber', review: 'amber', in_progress: 'amber', assigned: 'amber',
  preparing: 'gray', uploaded: 'gray', not_started: 'gray', contacted: 'gray',
  interested: 'amber', quotation_sent: 'amber', negotiation: 'amber',
  revision: 'red', revision_requested: 'red', overdue: 'red', lost: 'red',
  cancelled: 'gray', rejected: 'red', expired: 'gray', inactive: 'gray',
  low: 'gray', medium: 'amber', high: 'red', urgent: 'red',
  todo: 'gray', pending: 'amber', requested: 'amber',
  client_meeting: 'amber', video_shoot: 'green', editing_deadline: 'amber',
  review_meeting: 'amber', payment_followup: 'red', team_meeting: 'cream',
  final_delivery: 'red', invoice_due: 'red',
};
const badge = (value, labelMap = {}) => {
  const label = labelMap[value] ?? humanize(value);
  return `<span class="badge ${BADGES[value] || 'gray'}">${esc(label)}</span>`;
};
const humanize = (s) => String(s ?? '').replaceAll('_', ' ').replace(/\b\w/g, (c) => c.toUpperCase());

/* -------------------------------------------------------------- table */
function buildTable(container, config) {
  const state = { page: 1, perPage: config.perPage || 15, search: '', sort: config.defaultSort || '', dir: 'desc', filters: {} };
  container.innerHTML = `
    <div class="filter-bar">
      <input class="input t-search" type="search" placeholder="${esc(config.searchPlaceholder || 'Search…')}" aria-label="Search table">
      <div class="t-filters" style="display:flex;gap:10px;flex-wrap:wrap"></div>
      <span class="muted t-count" style="margin-left:auto"></span>
    </div>
    <div class="table-wrap"><table class="data"><thead></thead><tbody></tbody></table></div>
    <div class="pagination"></div>`;
  const tbody = qs('tbody', container);
  const thead = qs('thead', container);
  const filterBar = qs('.t-filters', container);

  (config.filters || []).forEach((f) => {
    const sel = document.createElement('select');
    sel.className = 'input';
    sel.innerHTML = `<option value="">${esc(f.label)}: all</option>` +
      f.options.map((o) => `<option value="${esc(o)}">${esc(humanize(o))}</option>`).join('');
    sel.onchange = () => { state.filters[f.name] = sel.value; state.page = 1; load(); };
    filterBar.appendChild(sel);
  });

  thead.innerHTML = '<tr>' + config.columns.map((c, i) =>
    `<th data-i="${i}" ${c.sort !== false ? 'class="sortable"' : ''}>${esc(c.label)}</th>`).join('') + '</tr>';
  qsa('th', thead).forEach((th) => th.addEventListener('click', () => {
    const col = config.columns[+th.dataset.i];
    if (col.sort === false) return;
    if (state.sort === col.key) state.dir = state.dir === 'asc' ? 'desc' : 'asc';
    else { state.sort = col.key; state.dir = 'asc'; }
    qsa('th', thead).forEach((t) => t.classList.remove('sorted-asc', 'sorted-desc'));
    th.classList.add(state.dir === 'asc' ? 'sorted-asc' : 'sorted-desc');
    load();
  }));

  qs('.t-search', container).addEventListener('input', debounce((e) => {
    state.search = e.target.value; state.page = 1; load();
  }, 300));

  async function load() {
    tbody.innerHTML = '<tr><td colspan="' + config.columns.length + '" class="muted">Loading…</td></tr>';
    try {
      const params = { page: state.page, per_page: state.perPage, q: state.search,
                       sort: state.sort, dir: state.dir, ...state.filters, ...(config.params || {}) };
      const data = await api.list(config.resource, params);
      const rows = data.rows || [];
      qs('.t-count', container).textContent = `${data.total ?? rows.length} record${(data.total ?? rows.length) === 1 ? '' : 's'}`;
      if (!rows.length) {
        tbody.innerHTML = `<tr><td colspan="${config.columns.length}">
          <div class="empty-state"><div class="es-icon">🗂</div>No records found.</div></td></tr>`;
      } else {
        tbody.innerHTML = rows.map((row, idx) => '<tr data-idx="' + idx + '">' + config.columns.map((c) =>
          `<td>${c.render ? c.render(row, data) : esc(row[c.key] ?? '—')}</td>`).join('') + '</tr>').join('');
        qsa('tr[data-idx]', tbody).forEach((tr) => {
          const row = rows[+tr.dataset.idx];
          if (config.onRowClick) tr.style.cursor = 'pointer';
          tr.addEventListener('click', (ev) => {
            if (ev.target.closest('button, a, select, input')) return;
            config.onRowClick?.(row);
          });
        });
      }
      renderPager(data.total || 0, data.pages || 1, data.page || state.page);
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="${config.columns.length}">
        <div class="empty-state">⚠ ${esc(err.message)}</div></td></tr>`;
    }
  }

  function renderPager(total, pages, current) {
    const pg = qs('.pagination', container);
    pg.innerHTML = '';
    const add = (label, page, dis = false, cur = false) => {
      const b = document.createElement('button');
      b.textContent = label; b.disabled = dis;
      if (cur) b.className = 'current';
      b.onclick = () => { state.page = page; load(); };
      pg.appendChild(b);
    };
    add('‹', current - 1, current <= 1);
    const win = 2;
    for (let p = Math.max(1, current - win); p <= Math.min(pages, current + win); p++) add(p, p, false, p === current);
    add('›', current + 1, current >= pages);
  }
  load();
  return { reload: load, state };
}

/* -------------------------------------------------------------- charts */
const NS = 'http://www.w3.org/2000/svg';
function svgEl(tag, attrs = {}) {
  const el = document.createElementNS(NS, tag);
  Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
  return el;
}

/** Grouped/simple bar chart. series: [{name, color, values:[]}] */
function barChart(el, labels, series, { height = 220, money = false } = {}) {
  el.classList.add('chart-wrap');
  const W = Math.max(560, labels.length * 72), H = height, padL = 54, padB = 34, padT = 14;
  const maxV = Math.max(1, ...series.flatMap((s) => s.values));
  const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H + padB + padT}` });
  for (let i = 0; i <= 4; i++) {
    const y = padT + (H - padT) * i / 4;
    svg.appendChild(svgEl('line', { x1: padL, x2: W - 6, y1: y, y2: y, stroke: 'currentColor', opacity: .1 }));
    const t = svgEl('text', { x: padL - 8, y: y + 4, 'text-anchor': 'end', 'font-size': 10, fill: 'currentColor', opacity: .55 });
    t.textContent = money ? compact(maxV * (4 - i) / 4) : Math.round(maxV * (4 - i) / 4);
    svg.appendChild(t);
  }
  const groupW = W - padL - 10, slot = groupW / Math.max(1, labels.length);
  labels.forEach((lb, i) => {
    const bw = (slot * 0.62) / series.length;
    series.forEach((s, si) => {
      const v = s.values[i] || 0;
      const bh = (v / maxV) * (H - padT * 2);
      const x = padL + slot * i + slot * 0.19 + si * bw;
      const rect = svgEl('rect', { x, y: H - bh, width: bw - 2.5, height: Math.max(1, bh), rx: 4, fill: s.color });
      rect.appendChild(svgEl('title', {})).textContent = `${s.name}: ${money ? fmtMoney(v) : v} — ${lb}`;
      svg.appendChild(rect);
    });
    const t = svgEl('text', { x: padL + slot * i + slot / 2, y: H + 18, 'text-anchor': 'middle', 'font-size': 10.5, fill: 'currentColor', opacity: .65 });
    t.textContent = lb; svg.appendChild(t);
  });
  el.innerHTML = ''; el.appendChild(svg);
  legend(el, series);
}

/** Smooth area line chart. series: [{name,color,values:[]}] */
function lineChart(el, labels, series, { height = 220, money = false } = {}) {
  el.classList.add('chart-wrap');
  const W = Math.max(560, labels.length * 64), H = height, padL = 54, padB = 30, padT = 14;
  const maxV = Math.max(1, ...series.flatMap((s) => s.values));
  const svg = svgEl('svg', { viewBox: `0 0 ${W} ${H + padB}` });
  for (let i = 0; i <= 4; i++) {
    const y = padT + (H - padT) * i / 4;
    svg.appendChild(svgEl('line', { x1: padL, x2: W - 6, y1: y, y2: y, stroke: 'currentColor', opacity: .1 }));
    const t = svgEl('text', { x: padL - 8, y: y + 4, 'text-anchor': 'end', 'font-size': 10, fill: 'currentColor', opacity: .55 });
    t.textContent = money ? compact(maxV * (4 - i) / 4) : Math.round(maxV * (4 - i) / 4);
    svg.appendChild(t);
  }
  const stepX = (W - padL - 10) / Math.max(1, labels.length - 1);
  const xAt = (i) => padL + stepX * i, yAt = (v) => H - (v / maxV) * (H - padT * 2);
  series.forEach((s) => {
    const pts = s.values.map((v, i) => `${xAt(i)},${yAt(v)}`).join(' ');
    const area = svgEl('polygon', { points: `${padL},${H} ${pts} ${xAt(s.values.length - 1)},${H}`, fill: s.color, opacity: .12 });
    svg.appendChild(area);
    svg.appendChild(svgEl('polyline', { points: pts, fill: 'none', stroke: s.color, 'stroke-width': 2.5, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
    s.values.forEach((v, i) => {
      const c = svgEl('circle', { cx: xAt(i), cy: yAt(v), r: 3.2, fill: s.color });
      c.appendChild(svgEl('title', {})).textContent = `${s.name}: ${money ? fmtMoney(v) : v} — ${labels[i]}`;
      svg.appendChild(c);
    });
  });
  labels.forEach((lb, i) => {
    if (labels.length > 14 && i % Math.ceil(labels.length / 12) !== 0) return;
    const t = svgEl('text', { x: xAt(i), y: H + 18, 'text-anchor': 'middle', 'font-size': 10, fill: 'currentColor', opacity: .6 });
    t.textContent = lb; svg.appendChild(t);
  });
  el.innerHTML = ''; el.appendChild(svg);
  legend(el, series);
}

/** Donut chart. data: [{name, value, color}] */
function donutChart(el, data, { money = false } = {}) {
  el.classList.add('chart-wrap');
  const total = data.reduce((a, d) => a + d.value, 0);
  const size = 230, cx = size / 2, cy = size / 2, r = 88, sw = 30;
  const svg = svgEl('svg', { viewBox: `0 0 ${size} ${size}` });
  if (total <= 0) {
    svg.appendChild(svgEl('circle', { cx, cy, r, fill: 'none', stroke: 'currentColor', opacity: .1, 'stroke-width': sw }));
  } else {
    let angle = -Math.PI / 2;
    data.forEach((d) => {
      if (d.value <= 0) return;
      const frac = d.value / total, a2 = angle + frac * Math.PI * 2;
      const large = frac > .5 ? 1 : 0;
      const x1 = cx + r * Math.cos(angle), y1 = cy + r * Math.sin(angle);
      const x2 = cx + r * Math.cos(a2 - .001), y2 = cy + r * Math.sin(a2 - .001);
      svg.appendChild(svgEl('path', {
        d: `M ${x1} ${y1} A ${r} ${r} 0 ${large} 1 ${x2} ${y2}`,
        fill: 'none', stroke: d.color, 'stroke-width': sw, 'stroke-linecap': 'butt',
      })).appendChild(svgEl('title', {})).textContent = `${d.name}: ${money ? fmtMoney(d.value) : d.value}`;
      angle = a2;
    });
  }
  const t1 = svgEl('text', { x: cx, y: cy - 3, 'text-anchor': 'middle', 'font-size': 19, fill: 'currentColor', 'font-weight': 700 });
  t1.textContent = money ? compact(total) : total; svg.appendChild(t1);
  const t2 = svgEl('text', { x: cx, y: cy + 16, 'text-anchor': 'middle', 'font-size': 10.5, fill: 'currentColor', opacity: .6 });
  t2.textContent = money ? 'Total ₹' : 'Total'; svg.appendChild(t2);
  el.innerHTML = ''; el.appendChild(svg);
  legend(el, data.map(({ name, value, color }) => ({ name, color, values: [value] })));
}

function legend(el, series) {
  const lg = document.createElement('div');
  lg.className = 'chart-legend';
  lg.innerHTML = series.map((s) => `<span><span class="dot" style="background:${s.color}"></span>${esc(s.name)}</span>`).join('');
  el.appendChild(lg);
}
const compact = (n) => {
  n = Number(n) || 0;
  if (n >= 1e7) return (n / 1e7).toFixed(1) + 'Cr';
  if (n >= 1e5) return (n / 1e5).toFixed(1) + 'L';
  if (n >= 1e3) return (n / 1e3).toFixed(1) + 'k';
  return String(Math.round(n));
};

/* ------------------------------------------------------------- kanban */
function kanban(el, columns, items, { onDrop, cardRender } = {}) {
  el.classList.add('kanban');
  el.innerHTML = columns.map((c) => `
    <div class="kanban-col" data-col="${esc(c.key)}">
      <h3><span>${esc(c.label)}</span><span>${items.filter((i) => i.status === c.key).length}</span></h3>
      <div class="kanban-cards"></div>
    </div>`).join('');
  items.forEach((item) => {
    const col = qs(`.kanban-col[data-col="${item.status}"] .kanban-cards`, el);
    if (!col) return;
    const card = document.createElement('div');
    card.className = 'kanban-card'; card.draggable = true; card.dataset.id = item.id;
    card.innerHTML = cardRender ? cardRender(item) : esc(item.title ?? '');
    card.addEventListener('dragstart', () => card.classList.add('dragging'));
    card.addEventListener('dragend', () => card.classList.remove('dragging'));
    col.appendChild(card);
  });
  qsa('.kanban-col', el).forEach((col) => {
    col.addEventListener('dragover', (ev) => { ev.preventDefault(); col.classList.add('drag-over'); });
    col.addEventListener('dragleave', () => col.classList.remove('drag-over'));
    col.addEventListener('drop', async (ev) => {
      ev.preventDefault(); col.classList.remove('drag-over');
      const card = qs('.dragging', el);
      if (!card || col.dataset.col === card.closest('.kanban-col').dataset.col) return;
      qs('.kanban-cards', col).appendChild(card);
      qsa('.kanban-col h3 span:last-child', el).forEach((c, i) => {});
      try { await onDrop(card.dataset.id, col.dataset.col); }
      catch (err) { toast('error', 'Move failed', err.message); kanban(el, columns, items, { onDrop, cardRender }); }
    });
  });
}

/* ----------------------------------------------------------- calendar */
function calendar(el, events, { onEventClick, onDayClick } = {}) {
  const viewDate = el._calDate || new Date();
  el._calDate = viewDate;
  const y = viewDate.getFullYear(), m = viewDate.getMonth();
  const first = new Date(y, m, 1), startDow = first.getDay();
  const daysInMonth = new Date(y, m + 1, 0).getDate();
  const cells = [];
  for (let i = 0; i < startDow; i++) cells.push(new Date(y, m, i - startDow + 1, 'other'));
  for (let d = 1; d <= daysInMonth; d++) cells.push(new Date(y, m, d));
  while (cells.length % 7 !== 0) cells.push(new Date(y, m + 1, cells.length - daysInMonth - startDow + 1));
  const todayStr = new Date().toDateString();
  const dayKey = (d) => d.toISOString().slice(0, 10);
  const evByDay = {};
  events.forEach((ev) => { (evByDay[ev.start_at.slice(0, 10)] ??= []).push(ev); });

  el.innerHTML = `
    <div class="cal-head card-head">
      <h3>${viewDate.toLocaleDateString('en-IN', { month: 'long', year: 'numeric' })}</h3>
      <div class="page-actions">
        <button class="btn btn-outline btn-sm" data-nav="-1">‹ Prev</button>
        <button class="btn btn-outline btn-sm" data-nav="today">Today</button>
        <button class="btn btn-outline btn-sm" data-nav="1">Next ›</button>
      </div>
    </div>
    <div class="calendar-grid">
      ${['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((d) => `<div class="cal-dow">${d}</div>`).join('')}
      ${cells.map((d) => {
        const key = dayKey(d), other = d.getMonth() !== m;
        const evs = (evByDay[key] || []).slice(0, 4);
        return `<div class="cal-cell ${other ? 'other' : ''} ${d.toDateString() === todayStr ? 'today' : ''}" data-day="${key}">
          <div class="cal-day-num">${d.getDate()}</div>
          ${evs.map((ev) => `<span class="cal-event cat-${esc(ev.category)}" data-ev="${ev.id}"
             title="${esc(ev.title)} · ${esc((ev.start_at || '').slice(11, 16))}">${esc(ev.start_at.slice(11, 16)) ? esc(ev.start_at.slice(11, 16)) + ' ' : ''}${esc(ev.title)}</span>`).join('')}
          ${evs.length > 4 ? `<small>+${evs.length - 4} more</small>` : ''}
        </div>`;
      }).join('')}
    </div>`;
  qsa('[data-nav]', el).forEach((b) => b.addEventListener('click', () => {
    const n = b.dataset.nav;
    el._calDate = n === 'today' ? new Date() : new Date(y, m + Number(n), 1);
    calendar(el, events, { onEventClick, onDayClick });
  }));
  qsa('.cal-event', el).forEach((s) => s.addEventListener('click', (ev) => {
    ev.stopPropagation();
    onEventClick?.(events.find((e2) => String(e2.id) === s.dataset.ev));
  }));
  qsa('.cal-cell', el).forEach((c) => c.addEventListener('click', () => onDayClick?.(c.dataset.day)));
}

/* ------------------------------------------------------ shell widgets */
function initShell() {
  // theme toggle
  const themeBtn = qs('#themeToggle');
  if (themeBtn) themeBtn.addEventListener('click', () => {
    const html = document.documentElement;
    const next = html.dataset.theme === 'dark' ? 'light' : 'dark';
    html.dataset.theme = next;
    api.update('profile', 0, { theme: next }).catch(() => {});
    document.dispatchEvent(new CustomEvent('vkf:theme', { detail: next }));
  });

  // sidebar collapse / mobile
  const shell = qs('#appShell');
  qs('#sidebarCollapse')?.addEventListener('click', () => shell.classList.toggle('collapsed'));
  qs('#menuToggle')?.addEventListener('click', () => shell.classList.toggle('sidebar-open'));
  document.addEventListener('click', (ev) => {
    if (shell.classList.contains('sidebar-open') && !ev.target.closest('.sidebar, #menuToggle'))
      shell.classList.remove('sidebar-open');
  });

  // notifications
  const bell = qs('#notifBell'), panel = qs('#notifPanel');
  if (bell && panel) {
    const list = qs('#notifList', panel), badgeEl = qs('#notifBadge');
    const loadNotifs = async () => {
      try {
        const { rows, unread } = await api.list('notifications', { per_page: 8 });
        badgeEl.hidden = !(unread > 0); badgeEl.textContent = unread;
        list.innerHTML = rows.length ? rows.map((n) => `
          <div class="notif-item ${n.is_read ? '' : 'unread'}" data-id="${n.id}" data-link="${esc(n.link || '')}">
            <div class="n-title">${esc(n.title)}</div>
            ${n.body ? `<div class="n-body">${esc(n.body)}</div>` : ''}
            <div class="n-time">${esc(fmtDT(n.created_at))}</div>
          </div>`).join('')
          : '<div class="empty-state" style="padding:24px">No notifications yet.</div>';
        qsa('.notif-item', list).forEach((item) => item.addEventListener('click', async () => {
          try { await api.update('notifications', item.dataset.id, { is_read: 1 }); } catch {}
          if (item.dataset.link) window.location.href = item.dataset.link;
          loadNotifs();
        }));
      } catch { /* silent */ }
    };
    bell.addEventListener('click', () => { panel.hidden = !panel.hidden; if (!panel.hidden) loadNotifs(); });
    document.addEventListener('click', (ev) => {
      if (!panel.hidden && !ev.target.closest('.notif-wrap')) panel.hidden = true;
    });
    qs('#markAllRead', panel)?.addEventListener('click', async () => {
      try { await api.create('notifications', { action: 'mark_all_read' }); loadNotifs(); } catch {}
    });
    loadNotifs();
    setInterval(loadNotifs, 45000);
  }

  // global search
  const gInput = qs('#globalSearch'), gRes = qs('#searchResults');
  if (gInput && gRes) {
    gInput.addEventListener('input', debounce(async () => {
      const q = gInput.value.trim();
      if (q.length < 2) { gRes.hidden = true; return; }
      try {
        const { groups } = await api.list('search', { q });
        const html = groups.map((g) => {
          const items = g.items.map((it) =>
            '<a class="sr-item" href="' + esc(it.url) + '">' +
            '<span class="sr-type">' + esc(g.label) + '</span><br>' + esc(it.title) +
            (it.sub ? ' <small class="muted">· ' + esc(it.sub) + '</small>' : '') + '</a>').join('');
          return '<div style="padding:6px 11px 2px"><small class="muted" style="text-transform:uppercase;letter-spacing:1px;font-size:10px">' + esc(g.label) + '</small></div>' + items;
        }).join('');
        gRes.innerHTML = groups.length ? html
          : '<div class="empty-state" style="padding:18px">No matches.</div>';
        gRes.hidden = false;
      } catch { gRes.hidden = true; }
    }, 300));
    document.addEventListener('click', (ev) => { if (!ev.target.closest('.global-search')) gRes.hidden = true; });
  }
}

function debounce(fn, ms) {
  let t; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

/* -------------------------------------------------------------- boot */
document.addEventListener('DOMContentLoaded', initShell);

window.UI = { api, toast, confirmDialog, openModal, mkBtn, buildForm, buildTable,
  barChart, lineChart, donutChart, kanban, calendar, badge, humanize,
  fmtMoney, fmtDate, fmtDT, esc, debounce, qs, qsa };
})();
