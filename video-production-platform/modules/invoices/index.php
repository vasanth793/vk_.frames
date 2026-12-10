<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('invoices.manage');
render_header('Invoices', 'invoices', '../..');
?>
<div class="page-head">
  <div><h1>Invoices & Billing</h1>
    <p class="subtitle">Generate, send and reconcile invoices. Totals are recalculated server-side.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Invoice</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const ISTATUS = ['draft','sent','partial','paid','overdue','cancelled'];
const opts = await U.api.list('options');
const clientOpts = opts.clients.map((c) => ({ value: c.id, label: c.name }));
const projectOpts = [{ value: '', label: '— None —' }, ...opts.projects.map((p) => ({ value: p.id, label: p.name }))];

function invActions(row) {
  const btns = [C.rowAction('Open', 'btn-outline', () => openInvoice(row))];
  if (row.status === 'draft') btns.push(C.rowAction('Send', 'btn-primary', () => act(row, 'send')));
  if (row.balance > 0 && row.status !== 'cancelled') {
    btns.push(C.rowAction('Payment', 'btn-success', () => recordPayment(row)));
  }
  btns.push(C.rowAction('Print', 'btn-outline', () => printInvoice(row)));
  btns.push(C.rowAction('Duplicate', 'btn-outline', () => act(row, 'duplicate')));
  if (row.status !== 'cancelled') btns.push(C.rowAction('Cancel', 'btn-danger', () => act(row, 'cancel')));
  return btns;
}

async function act(row, action) {
  try {
    const r = await U.api.create('invoices', { action, id: row.id });
    if (action === 'duplicate') U.toast('success', 'Duplicated', 'New invoice #' + r.id);
    else U.toast('success', 'Invoice ' + action);
    window.__table.reload();
  } catch (e) { U.toast('error', 'Action failed', e.message); }
}

function recordPayment(row) {
  const form = U.buildForm([
    { name: 'amount', label: 'Amount (₹)', type: 'number', step: '0.01', required: true, value: row.balance },
    { name: 'payment_date', label: 'Payment Date', type: 'date', required: true, value: new Date().toISOString().slice(0, 10) },
    { name: 'payment_method', label: 'Method', type: 'select', options: [
      { value: 'upi', label: 'UPI' }, { value: 'cash', label: 'Cash' },
      { value: 'bank_transfer', label: 'Bank Transfer' }, { value: 'card', label: 'Card' },
      { value: 'other', label: 'Other' }] },
    { name: 'transaction_ref', label: 'Transaction Reference' },
    { name: 'notes', label: 'Notes', span: 2 },
  ]);
  U.openModal({
    title: `Record payment — ${row.invoice_no} (balance ${U.fmtMoney(row.balance)})`, body: form,
    footer: (m) => {
      const save = U.mkBtn('Record payment', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        try {
          const v = form.collect();
          await U.api.create('payments', { ...v, invoice_id: row.id, client_id: row.client_id, kind: 'payment' });
          m.remove(); U.toast('success', 'Payment recorded', 'Invoice balance updated.');
          window.__table.reload();
        } catch (e) { U.toast('error', 'Failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

const PAGE = {
  resource: 'invoices', singular: 'invoice', defaultSort: 'i.created_at',
  columns: [
    { key: 'invoice_no', label: 'Number' },
    { key: 'client_name', label: 'Client' },
    { key: 'project_name', label: 'Project', render: (r) => U.esc(r.project_name || '—') },
    { key: 'issue_date', label: 'Issued', render: (r) => U.fmtDate(r.issue_date) },
    { key: 'due_date', label: 'Due', render: (r) => U.fmtDate(r.due_date) },
    { key: 'grand_total', label: 'Total', render: (r) => U.fmtMoney(r.grand_total) },
    { key: 'amount_paid', label: 'Paid', render: (r) => U.fmtMoney(r.amount_paid) },
    { key: 'balance', label: 'Balance', render: (r) =>
      `<strong style="${r.balance > 0 ? 'color:var(--danger)' : 'color:var(--success)'}">${U.fmtMoney(r.balance)}</strong>` },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(invActions(r)) },
  ],
  filters: [{ name: 'status', label: 'Status', options: ISTATUS }],
  fields: [],
};

async function openInvoice(row) {
  const [inv, items, pays] = await Promise.all([
    U.api.list('invoices', { id: row.id }),
    U.api.list('invoice_items', { invoice_id: row.id }),
    U.api.list('payments', { invoice_id: row.id }).catch(() => ({ rows: [] })),
  ]);
  const d = inv.rows[0];
  U.openModal({
    title: 'Invoice ' + d.invoice_no, wide: true,
    body: `<div class="split">
        <div><p><strong>Client:</strong> ${U.esc(d.client_name)}<br>
          <strong>Issued:</strong> ${U.fmtDate(d.issue_date)} · <strong>Due:</strong> ${U.fmtDate(d.due_date)}<br>
          <strong>Status:</strong> ${U.badge(d.status)}</p></div>
        <div style="text-align:right">
          <p><strong>Total:</strong> ${U.fmtMoney(d.grand_total)}<br>
          <strong>Paid:</strong> ${U.fmtMoney(d.amount_paid)}<br>
          <strong style="color:${d.balance > 0 ? 'var(--danger)' : 'var(--success)'}">Balance:</strong> ${U.fmtMoney(d.balance)}</p></div>
      </div>
      <div class="table-wrap"><table class="data"><thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th>Amount</th></tr></thead>
      <tbody>${items.rows.map((i) => `<tr><td>${U.esc(i.description)}</td><td>${i.quantity}</td>
        <td>${U.fmtMoney(i.unit_price)}</td><td>${U.fmtMoney(i.amount)}</td></tr>`).join('')}</tbody></table></div>
      <h3 style="margin-top:16px">Payment history</h3>
      ${pays.rows.length ? `<div class="table-wrap"><table class="data"><thead><tr><th>Date</th><th>Method</th><th>Ref</th><th>Amount</th></tr></thead>
        <tbody>${pays.rows.map((p) => `<tr><td>${U.fmtDate(p.payment_date)}</td><td>${U.humanize(p.payment_method)}</td>
        <td>${U.esc(p.transaction_ref || '—')}</td><td style="color:${p.kind === 'refund' ? 'var(--danger)' : 'var(--success)'}">${U.fmtMoney(p.amount)}</td></tr>`).join('')}</tbody></table></div>`
        : '<small class="muted">No payments recorded yet.</small>'}`,
    footer: (m) => { const b = U.mkBtn('Close', 'btn-outline'); b.onclick = () => m.remove(); return [b]; },
  });
}

function itemsEditor(items = []) {
  const wrap = document.createElement('div');
  wrap.innerHTML = `
    <fieldset><legend>Line items</legend><div id="iiRows"></div>
    <button type="button" class="btn btn-outline btn-sm" id="iiAdd">+ Add item</button></fieldset>`;
  const rows = qs('#iiRows', wrap);
  const addRow = (it = {}) => {
    const div = document.createElement('div');
    div.className = 'split ii-row';
    div.style.marginBottom = '8px';
    div.innerHTML = `
      <input class="input ii-desc" placeholder="Service description" value="${U.esc(it.description || '')}">
      <input class="input ii-qty" type="number" step="0.01" min="0" placeholder="Qty" style="max-width:80px" value="${U.esc(it.quantity ?? 1)}">
      <input class="input ii-price" type="number" step="0.01" placeholder="Unit price" style="max-width:120px" value="${U.esc(it.unit_price ?? '')}">
      <button type="button" class="btn btn-sm btn-danger ii-del">✕</button>`;
    qs('.ii-del', div).onclick = () => div.remove();
    rows.appendChild(div);
  };
  (items.length ? items : [{}]).forEach(addRow);
  qs('#iiAdd', wrap).onclick = () => addRow();
  wrap.collect = () => qsa('.ii-row', rows).map((r) => ({
    description: qs('.ii-desc', r).value,
    quantity: Number(qs('.ii-qty', r).value) || 1,
    unit_price: Number(qs('.ii-price', r).value) || 0,
  })).filter((i) => i.description.trim() !== '');
  return wrap;
}
const qsa = (s, el = document) => [...el.querySelectorAll(s)];

async function openEditor(row = null) {
  let items = [];
  if (row) {
    const detail = await U.api.list('invoice_items', { invoice_id: row.id }).catch(() => ({ rows: [] }));
    items = detail.rows;
  }
  const form = U.buildForm([
    { name: 'client_id', label: 'Client', type: 'select', required: true, options: clientOpts },
    { name: 'project_id', label: 'Project', type: 'select', options: projectOpts },
    { name: 'issue_date', label: 'Issue Date', type: 'date', required: true, value: new Date().toISOString().slice(0, 10) },
    { name: 'due_date', label: 'Due Date', type: 'date' },
    { name: 'additional_charges', label: 'Additional Charges (₹)', type: 'number', step: '0.01', value: 0 },
    { name: 'discount', label: 'Discount', type: 'number', step: '0.01', value: 0 },
    { name: 'discount_type', label: 'Discount Type', type: 'select',
      options: [{ value: 'flat', label: 'Flat ₹' }, { value: 'percent', label: 'Percent %' }] },
    { name: 'tax_percent', label: 'Tax / GST %', type: 'number', step: '0.01', value: 18 },
    { name: 'notes', label: 'Notes on invoice', type: 'textarea', span: 2 },
  ], row || {});
  const editor = itemsEditor(items);
  form.appendChild(editor);
  U.openModal({
    title: row ? 'Edit invoice' : 'New invoice', wide: true, body: form,
    footer: (m) => {
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      const save = U.mkBtn(row ? 'Save changes' : 'Create invoice', 'btn-primary');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        let v;
        try { v = form.collect(); } catch (e) { U.toast('warn', 'Check the form', e.message); return; }
        const payload = { ...v, items: editor.collect() };
        if (!payload.items.length) { U.toast('warn', 'Add at least one line item'); return; }
        try {
          if (row) await U.api.update('invoices', row.id, payload);
          else await U.api.create('invoices', payload);
          m.remove(); U.toast('success', 'Invoice saved'); window.__table.reload();
        } catch (e) { U.toast('error', 'Save failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

function printInvoice(row) {
  U.openModal({
    title: 'Invoice ' + row.invoice_no, wide: true,
    body: `<div class="print-doc" id="printArea"><small class="muted">Loading…</small></div>`,
    footer: (m) => {
      const b = U.mkBtn('Print / Save as PDF', 'btn-primary');
      b.onclick = () => window.print();
      const c = U.mkBtn('Close', 'btn-outline');
      c.onclick = () => m.remove();
      return [c, b];
    },
    onOpen: async (m) => {
      const [inv, items, pays] = await Promise.all([
        U.api.list('invoices', { id: row.id }),
        U.api.list('invoice_items', { invoice_id: row.id }),
        U.api.list('payments', { invoice_id: row.id }).catch(() => ({ rows: [] })),
      ]);
      const d = inv.rows[0];
      const settings = await U.api.list('settings');
      const biz = Object.fromEntries(settings.settings.map((s) => [s.setting_key, s.setting_value]));
      qs('#printArea', m.body).innerHTML = `
        <div class="doc-head">
          <div><h1>${U.esc(biz.business_name || 'VK.Frames')}</h1>
            <p style="margin:0">${U.esc(biz.business_address || '')}<br>${U.esc(biz.business_phone || '')} · ${U.esc(biz.business_email || '')}
            ${biz.business_gstin && Number(biz.gst_enabled) ? '<br>GSTIN: ' + U.esc(biz.business_gstin) : ''}</p></div>
          <div style="text-align:right"><h2>TAX INVOICE</h2>
            <p style="margin:0"><strong>${U.esc(d.invoice_no)}</strong><br>
            Issued: ${U.fmtDate(d.issue_date)}<br>Due: ${U.fmtDate(d.due_date)}</p></div>
        </div>
        <p><strong>Billed to:</strong> ${U.esc(d.client_name)}</p>
        <table><thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th>Amount</th></tr></thead><tbody>
        ${items.rows.map((i) => `<tr><td>${U.esc(i.description)}</td><td>${i.quantity}</td>
          <td>${U.fmtMoney(i.unit_price)}</td><td>${U.fmtMoney(i.amount)}</td></tr>`).join('')}
        </tbody></table>
        <table class="doc-totals"><tbody>
          <tr><td>Subtotal (incl. additional charges)</td><td style="text-align:right">${U.fmtMoney(d.subtotal)}</td></tr>
          <tr><td>Discount</td><td style="text-align:right">− ${U.fmtMoney(d.discount_type === 'percent' ? d.subtotal * d.discount / 100 : d.discount)}</td></tr>
          <tr><td>Tax (${d.tax_percent}%)</td><td style="text-align:right">${U.fmtMoney(d.tax_amount)}</td></tr>
          <tr class="grand"><td>Grand Total</td><td style="text-align:right">${U.fmtMoney(d.grand_total)}</td></tr>
          <tr><td>Amount paid</td><td style="text-align:right">${U.fmtMoney(d.amount_paid)}</td></tr>
          <tr class="grand"><td>Balance due</td><td style="text-align:right">${U.fmtMoney(d.balance)}</td></tr>
        </tbody></table>
        ${pays.rows.length ? `<h3>Payments received</h3><table><thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Amount</th></tr></thead>
          <tbody>${pays.rows.map((p) => `<tr><td>${U.fmtDate(p.payment_date)}</td><td>${U.humanize(p.payment_method)}</td>
          <td>${U.esc(p.transaction_ref || '—')}</td><td>${U.fmtMoney(p.amount)}</td></tr>`).join('')}</tbody></table>` : ''}
        ${d.notes ? `<p><em>${U.esc(d.notes)}</em></p>` : ''}`;
    },
  });
}

C.crudPage(PAGE);
qs('#addBtn').addEventListener('click', () => openEditor());
});
</script>
<?php render_footer('../..'); ?>
