<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('leads.manage');
render_header('Leads & Enquiries', 'leads', '../..');
?>
<div class="page-head">
  <div><h1>Leads & Enquiries</h1>
    <p class="subtitle">Track every enquiry from first contact to conversion.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Lead</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
const U = window.UI, C = window.CrudPage;
const STATUS = ['new','contacted','interested','quotation_sent','negotiation','converted','lost'];
const SOURCES = ['Instagram','Referral','Website','Walk-in','Google','WhatsApp','YouTube','Other'];

function leadActions(row) {
  const btns = [C.rowAction('Edit', 'btn-outline', () => C.openEditor(PAGE, row))];
  if (row.status !== 'converted' && row.status !== 'lost') {
    btns.push(C.rowAction('Convert', 'btn-success', async () => {
      if (!(await U.confirmDialog(`Convert lead "${row.contact_name}" into a client?`, { okLabel: 'Convert', danger: false }))) return;
      try {
        const r = await U.api.create('leads', { action: 'convert', id: row.id });
        U.toast('success', 'Converted', 'Client #' + r.client_id + ' created.');
        window.__table.reload();
      } catch (e) { U.toast('error', 'Conversion failed', e.message); }
    }));
    btns.push(C.rowAction('Lost', 'btn-danger', async () => {
      if (!(await U.confirmDialog('Mark this lead as lost?', { okLabel: 'Mark lost' }))) return;
      try { await U.api.update('leads', row.id, { status: 'lost' }); window.__table.reload(); }
      catch (e) { U.toast('error', 'Update failed', e.message); }
    }));
  }
  if (row.whatsapp || row.phone) {
    btns.push(C.rowAction('WhatsApp', 'wa-btn', () => C.whatsappModal('WhatsApp — ' + row.contact_name,
      row.whatsapp || row.phone,
      `Hello ${row.contact_name}, this is ${'VK.Frames'}. Following up on your enquiry for ${row.service_required || 'video services'}.`)));
  }
  return btns;
}

const PAGE = {
  resource: 'leads', singular: 'lead',
  columns: [
    { key: 'contact_name', label: 'Contact' },
    { key: 'business_name', label: 'Business' },
    { key: 'service_required', label: 'Service' },
    { key: 'estimated_budget', label: 'Budget', sort: 'estimated_budget', render: (r) => U.fmtMoney(r.estimated_budget) },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'follow_up_date', label: 'Follow-up', sort: 'follow_up_date', render: (r) => U.fmtDate(r.follow_up_date) },
    { key: 'lead_source', label: 'Source' },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(leadActions(r)) },
  ],
  filters: [{ name: 'status', label: 'Status', options: STATUS }],
  fields: [
    { name: 'contact_name', label: 'Contact Name', required: true },
    { name: 'business_name', label: 'Business Name' },
    { name: 'phone', label: 'Phone' },
    { name: 'whatsapp', label: 'WhatsApp' },
    { name: 'email', label: 'Email', type: 'email' },
    { name: 'service_required', label: 'Service Required' },
    { name: 'estimated_budget', label: 'Estimated Budget', type: 'number', step: '0.01' },
    { name: 'lead_source', label: 'Lead Source', type: 'select',
      options: [{ value: '', label: '—' }, ...SOURCES.map((s) => ({ value: s, label: s }))] },
    { name: 'status', label: 'Status', type: 'select', required: true,
      options: STATUS.map((s) => ({ value: s, label: U.humanize(s) })) },
    { name: 'follow_up_date', label: 'Follow-up Date', type: 'date' },
    { name: 'notes', label: 'Notes', type: 'textarea', span: 2 },
  ],
  onRowClick: (row) => {
    U.openModal({
      title: row.contact_name, wide: true,
      body: `<div class="grid-2">
        <div><h3>Lead details</h3>
          <p><strong>Business:</strong> ${U.esc(row.business_name || '—')}<br>
          <strong>Phone:</strong> ${U.esc(row.phone || '—')}<br>
          <strong>WhatsApp:</strong> ${U.esc(row.whatsapp || '—')}<br>
          <strong>Email:</strong> ${U.esc(row.email || '—')}<br>
          <strong>Service:</strong> ${U.esc(row.service_required || '—')}<br>
          <strong>Budget:</strong> ${U.fmtMoney(row.estimated_budget)}<br>
          <strong>Source:</strong> ${U.esc(row.lead_source || '—')}<br>
          <strong>Status:</strong> ${U.badge(row.status)}<br>
          <strong>Owner:</strong> ${U.esc(row.owner_name || '—')}<br>
          <strong>Follow-up:</strong> ${U.fmtDate(row.follow_up_date)}</p>
        </div>
        <div><h3>Notes</h3><p>${U.esc(row.notes || '—')}</p>
          <h3>History</h3><div id="leadHistory" class="timeline"><small class="muted">Loading…</small></div></div>
      </div>`,
      footer: (m) => { const b = U.mkBtn('Close', 'btn-outline'); b.onclick = () => m.remove(); return [b]; },
      onOpen: async (m) => {
        try {
          const { rows } = await U.api.list('lead_history', { lead_id: row.id });
          qs('#leadHistory', m.body).innerHTML = rows.length ? rows.map((h) =>
            `<div class="timeline-item"><strong>${U.esc(h.action)}</strong><br>
             <small class="muted">${U.esc(h.created_at)}${h.notes ? ' · ' + U.esc(h.notes) : ''}</small></div>`).join('')
            : '<small class="muted">No history yet.</small>';
        } catch { qs('#leadHistory', m.body).textContent = 'History unavailable.'; }
      },
    });
  },
};
C.crudPage(PAGE);
});
</script>
<?php render_footer('../..'); ?>
