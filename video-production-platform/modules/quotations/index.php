<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('quotations.manage');
render_header('Quotations', 'quotations', '../..');
?>
<div class="page-head">
  <div><h1>Quotations & Estimates</h1>
    <p class="subtitle">Build estimates, send them, and convert approvals into projects.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Quotation</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const QSTATUS = ['draft','sent','approved','rejected','expired','converted'];
const opts = await U.api.list('options');
const clientOpts = opts.clients.map((c) => ({ value: c.id, label: c.name }));
const projectOpts = [{ value: '', label: '— None —' }, ...opts.projects.map((p) => ({ value: p.id, label: p.name }))];

function qActions(row) {
  const btns = [C.rowAction('Open', 'btn-outline', () => openQuote(row))];
  if (row.status === 'draft') btns.push(C.rowAction('Send', 'btn-primary', () => act(row, 'send')));
  if (row.status === 'sent') {
    btns.push(C.rowAction('Approve', 'btn-success', () => act(row, 'approve')));
    btns.push(C.rowAction('Reject', 'btn-danger', () => act(row, 'reject')));
  }
  if (row.status === 'approved') btns.push(C.rowAction('→ Project', 'btn-primary', () => act(row, 'convert')));
  btns.push(C.rowAction('Print', 'btn-outline', () => printQuote(row)));
  return btns;
}

async function act(row, action) {
  try {
    const r = await U.api.create('quotations', { action, id: row.id });
    if (action === 'convert') U.toast('success', 'Converted', 'Project #' + r.project_id + ' created.');
    else U.toast('success', 'Quotation ' + action);
    window.__table.reload();
  } catch (e) { U.toast('error', 'Action failed', e.message); }
}

const PAGE = {
  resource: 'quotations', singular: 'quotation', defaultSort: 'q.created_at',
  columns: [
    { key: 'quotation_no', label: 'Number' },
    { key: 'client_name', label: 'Client' },
    { key: 'issue_date', label: 'Issued', render: (r) => U.fmtDate(r.issue_date) },
    { key: 'valid_until', label: 'Valid Until', render: (r) => U.fmtDate(r.valid_until) },
    { key: 'subtotal', label: 'Subtotal', render: (r) => U.fmtMoney(r.subtotal) },
    { key: 'tax_percent', label: 'Tax %', render: (r) => Number(r.tax_percent) + '%' },
    { key: 'total', label: 'Total', render: (r) => `<strong>${U.fmtMoney(r.total)}</strong>` },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(qActions(r)) },
  ],
  filters: [{ name: 'status', label: 'Status', options: QSTATUS }],
  fields: [],
};

function itemsEditor(items = []) {
  const wrap = document.createElement('div');
  wrap.innerHTML = `
    <fieldset><legend>Line items</legend><div id="qiRows"></div>
    <button type="button" class="btn btn-outline btn-sm" id="qiAdd">+ Add item</button></fieldset>
    <div class="split">
      <div></div>
      <div id="qiTotals" style="text-align:right"></div>
    </div>`;
  const rows = qs('#qiRows', wrap);
  const addRow = (it = {}) => {
    const div = document.createElement('div');
    div.className = 'split qi-row';
    div.style.marginBottom = '8px';
    div.innerHTML = `
      <input class="input qi-desc" placeholder="Service description" value="${U.esc(it.description || '')}">
      <input class="input qi-count" type="number" min="1" placeholder="Videos" style="max-width:90px" value="${U.esc(it.video_count ?? 1)}">
      <input class="input qi-rate" type="number" step="0.01" placeholder="Rate/video" style="max-width:120px" value="${U.esc(it.rate_per_video ?? '')}">
      <button type="button" class="btn btn-sm btn-danger qi-del">✕</button>`;
    qs('.qi-del', div).onclick = () => { div.remove(); totals(); };
    qsa('input', div).forEach((i) => i.addEventListener('input', totals));
    rows.appendChild(div);
  };
  const collect = () => qsa('.qi-row', rows).map((r) => ({
    description: qs('.qi-desc', r).value,
    video_count: Number(qs('.qi-count', r).value) || 1,
    rate_per_video: Number(qs('.qi-rate', r).value) || 0,
  })).filter((i) => i.description.trim() !== '');
  const totals = () => {
    const sub = collect().reduce((a, i) => a + i.video_count * i.rate_per_video, 0);
    const tax = Number(wrap.parentElement.querySelector('[name="tax_percent"]')?.value || 0);
    const disc = Number(wrap.parentElement.querySelector('[name="discount"]')?.value || 0);
    const taxable = Math.max(0, sub - disc);
    qs('#qiTotals', wrap).innerHTML =
      `<div>Subtotal: <strong>${U.fmtMoney(sub)}</strong></div>
       <div>Discount: ${U.fmtMoney(disc)}</div>
       <div>Tax (${tax}%): ${U.fmtMoney(taxable * tax / 100)}</div>
       <div style="font-size:17px">Total: <strong>${U.fmtMoney(taxable * (1 + tax / 100))}</strong> <small class="muted">(indicative — server recalculates)</small></div>`;
  };
  (items.length ? items : [{}]).forEach(addRow);
  qs('#qiAdd', wrap).onclick = () => addRow();
  wrap.collect = collect;
  return wrap;
}
const qsa2 = qsa;

async function openQuote(row = null) {
  let items = [];
  if (row) {
    const r = await fetch(new URL('../../api/index.php?resource=quotations&id=' + row.id, location.href),
      { credentials: 'same-origin' }).then((x) => x.json());
    items = (r.rows?.[0]?.items) || [];
    if (!items.length) {
      const detail = await U.api.list('quotation_items', { quotation_id: row.id }).catch(() => ({ rows: [] }));
      items = detail.rows;
    }
  }
  const form = U.buildForm([
    { name: 'client_id', label: 'Client', type: 'select', required: true, options: clientOpts },
    { name: 'project_id', label: 'Project (optional)', type: 'select', options: projectOpts },
    { name: 'issue_date', label: 'Issue Date', type: 'date', required: true, value: new Date().toISOString().slice(0, 10) },
    { name: 'valid_until', label: 'Valid Until', type: 'date' },
    { name: 'discount', label: 'Discount', type: 'number', step: '0.01', value: 0 },
    { name: 'discount_type', label: 'Discount Type', type: 'select',
      options: [{ value: 'flat', label: 'Flat ₹' }, { value: 'percent', label: 'Percent %' }] },
    { name: 'tax_percent', label: 'Tax / GST %', type: 'number', step: '0.01', value: 18 },
    { name: 'terms', label: 'Terms & Conditions', type: 'textarea', span: 2 },
    { name: 'notes', label: 'Internal Notes', type: 'textarea', span: 2 },
  ], row || {});
  const editor = itemsEditor(items);
  form.appendChild(editor);

  U.openModal({
    title: row ? 'Edit quotation ' + row.quotation_no : 'New quotation', wide: true, body: form,
    onOpen: () => {
      qsa('[name="tax_percent"],[name="discount"]', form).forEach((i) => i.addEventListener('input', () => editor.__totals?.()));
    },
    footer: (m) => {
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      const save = U.mkBtn(row ? 'Save changes' : 'Create quotation', 'btn-primary');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        let v;
        try { v = form.collect(); } catch (e) { U.toast('warn', 'Check the form', e.message); return; }
        const payload = { ...v, items: editor.collect() };
        if (!payload.items.length) { U.toast('warn', 'Add at least one line item'); return; }
        try {
          if (row) await U.api.update('quotations', row.id, payload);
          else await U.api.create('quotations', payload);
          m.remove(); U.toast('success', 'Quotation saved'); window.__table.reload();
        } catch (e) { U.toast('error', 'Save failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

function printQuote(row) {
  U.openModal({
    title: 'Quotation ' + row.quotation_no, wide: true,
    body: `<div class="print-doc" id="printArea"><small class="muted">Loading…</small></div>`,
    footer: (m) => {
      const b = U.mkBtn('Print / Save as PDF', 'btn-primary');
      b.onclick = () => window.print();
      const c = U.mkBtn('Close', 'btn-outline');
      c.onclick = () => m.remove();
      return [c, b];
    },
    onOpen: async (m) => {
      const [q, items] = await Promise.all([
        U.api.list('quotations', { id: row.id }),
        U.api.list('quotation_items', { quotation_id: row.id }),
      ]);
      const d = q.rows[0];
      const biz = await U.api.list('settings').then((r) => Object.fromEntries(r.settings.map((s) => [s.setting_key, s.setting_value])));
      qs('#printArea', m.body).innerHTML = `
        <div class="doc-head">
          <div><h1>${U.esc(biz.business_name || 'VK.Frames')}</h1>
            <p style="margin:0">${U.esc(biz.business_address || '')}<br>${U.esc(biz.business_phone || '')} · ${U.esc(biz.business_email || '')}
            ${biz.business_gstin ? '<br>GSTIN: ' + U.esc(biz.business_gstin) : ''}</p></div>
          <div style="text-align:right"><h2>QUOTATION</h2>
            <p style="margin:0"><strong>${U.esc(d.quotation_no)}</strong><br>
            Issued: ${U.fmtDate(d.issue_date)}<br>Valid until: ${U.fmtDate(d.valid_until)}</p></div>
        </div>
        <p><strong>For:</strong> ${U.esc(d.client_name)}</p>
        <table><thead><tr><th>Description</th><th>Videos</th><th>Rate</th><th>Amount</th></tr></thead><tbody>
        ${items.rows.map((i) => `<tr><td>${U.esc(i.description)}</td><td>${i.video_count}</td>
          <td>${U.fmtMoney(i.rate_per_video)}</td><td>${U.fmtMoney(i.amount)}</td></tr>`).join('')}
        </tbody></table>
        <table class="doc-totals"><tbody>
          <tr><td>Subtotal</td><td style="text-align:right">${U.fmtMoney(d.subtotal)}</td></tr>
          <tr><td>Tax (${d.tax_percent}%)</td><td style="text-align:right">${U.fmtMoney(d.tax_amount)}</td></tr>
          <tr class="grand"><td>Total</td><td style="text-align:right">${U.fmtMoney(d.total)}</td></tr>
        </tbody></table>
        ${d.terms ? `<h3>Terms</h3><p>${U.esc(d.terms)}</p>` : ''}`;
    },
  });
}

C.crudPage(PAGE);
qs('#addBtn').addEventListener('click', () => openQuote());
});
</script>
<?php render_footer('../..'); ?>
