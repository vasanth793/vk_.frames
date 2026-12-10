<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('payments.manage');
render_header('Payments', 'payments', '../..');
?>
<div class="page-head">
  <div><h1>Payments</h1>
    <p class="subtitle">Cash, UPI, bank transfers, advances and refunds.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ Record Payment</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const METHODS = ['cash','upi','bank_transfer','card','other'];
const KINDS = ['payment','advance','refund'];
const opts = await U.api.list('options');
const clientOpts = opts.clients.map((c) => ({ value: c.id, label: c.name }));
const invoiceOpts = [{ value: '', label: '— No specific invoice —' },
  ...opts.invoices.map((i) => ({ value: i.id, label: i.invoice_no }))];

function payActions(row) {
  return [
    C.rowAction('Receipt', 'btn-outline', () => receipt(row)),
    C.rowAction('Delete', 'btn-danger', async () => {
      if (!(await U.confirmDialog('Delete this payment? The invoice balance will be recalculated.'))) return;
      try { await U.api.delete('payments', row.id); U.toast('success', 'Payment deleted'); window.__table.reload(); }
      catch (e) { U.toast('error', 'Delete failed', e.message); }
    }),
  ];
}

function receipt(row) {
  U.openModal({
    title: 'Payment receipt', width: '480px',
    body: `<div class="print-doc">
      <div class="doc-head"><div><h1 style="font-size:22px">Payment Receipt</h1></div>
        <div style="text-align:right"><strong>#P-${String(row.id).padStart(5, '0')}</strong><br>
        ${U.fmtDate(row.payment_date)}</div></div>
      <p><strong>Received from:</strong> ${U.esc(row.client_name)}<br>
      <strong>Amount:</strong> <span style="font-size:19px;font-weight:800">${U.fmtMoney(row.amount)}</span><br>
      <strong>Method:</strong> ${U.humanize(row.payment_method)}<br>
      <strong>Reference:</strong> ${U.esc(row.transaction_ref || '—')}<br>
      <strong>Towards invoice:</strong> ${U.esc(row.invoice_no || 'Advance / general')}</p>
      <p class="muted">Thank you for your business.</p></div>`,
    footer: (m) => {
      const b = U.mkBtn('Print', 'btn-primary');
      b.onclick = () => window.print();
      const c = U.mkBtn('Close', 'btn-outline');
      c.onclick = () => m.remove();
      return [c, b];
    },
  });
}

const PAGE = {
  resource: 'payments', singular: 'payment', defaultSort: 'p.payment_date',
  columns: [
    { key: 'payment_date', label: 'Date', render: (r) => U.fmtDate(r.payment_date) },
    { key: 'client_name', label: 'Client' },
    { key: 'invoice_no', label: 'Invoice', render: (r) => U.esc(r.invoice_no || '—') },
    { key: 'amount', label: 'Amount', render: (r) =>
      `<strong style="color:${r.kind === 'refund' ? 'var(--danger)' : 'var(--success)'}">${U.fmtMoney(r.amount)}</strong>` },
    { key: 'payment_method', label: 'Method', render: (r) => U.humanize(r.payment_method) },
    { key: 'kind', label: 'Type', render: (r) => U.badge(r.kind) },
    { key: 'transaction_ref', label: 'Reference', render: (r) => U.esc(r.transaction_ref || '—') },
    { key: 'actions', label: '', sort: false, render: (r) => C.actionsCell(payActions(r)) },
  ],
  filters: [
    { name: 'payment_method', label: 'Method', options: METHODS },
    { name: 'kind', label: 'Type', options: KINDS },
  ],
  fields: [],
  onRowClick: (row) => receipt(row),
};

function openPayment(row = null) {
  const form = U.buildForm([
    { name: 'client_id', label: 'Client', type: 'select', required: true, options: clientOpts },
    { name: 'invoice_id', label: 'Invoice', type: 'select', options: invoiceOpts },
    { name: 'amount', label: 'Amount (₹)', type: 'number', step: '0.01', required: true },
    { name: 'payment_date', label: 'Payment Date', type: 'date', required: true, value: new Date().toISOString().slice(0, 10) },
    { name: 'payment_method', label: 'Method', type: 'select',
      options: METHODS.map((m) => ({ value: m, label: U.humanize(m) })) },
    { name: 'kind', label: 'Type', type: 'select', options: KINDS.map((k) => ({ value: k, label: U.humanize(k) })), value: 'payment' },
    { name: 'transaction_ref', label: 'Transaction Reference', span: 2 },
    { name: 'notes', label: 'Notes', type: 'textarea', span: 2 },
  ], row || {});
  form.querySelector('[name="invoice_id"]').addEventListener('change', (e) => {
    const inv = opts.invoices.find((i) => String(i.id) === e.target.value);
    if (inv) form.querySelector('[name="client_id"]').value = inv.client_id;
  });
  U.openModal({
    title: 'Record payment', body: form,
    footer: (m) => {
      const save = U.mkBtn('Record', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        try {
          await U.api.create('payments', form.collect());
          m.remove(); U.toast('success', 'Payment recorded'); window.__table.reload();
        } catch (e) { U.toast('error', 'Failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

C.crudPage(PAGE);
qs('#addBtn').addEventListener('click', () => openPayment());
});
</script>
<?php render_footer('../..'); ?>
