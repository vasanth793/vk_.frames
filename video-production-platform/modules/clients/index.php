<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('clients.manage');
render_header('Clients', 'clients', '../..');
?>
<div class="page-head">
  <div><h1>Clients</h1>
    <p class="subtitle">Your client relationships, projects and billing at a glance.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Client</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
const U = window.UI, C = window.CrudPage;

function clientActions(row) {
  return [
    C.rowAction('Edit', 'btn-outline', () => C.openEditor(PAGE, row)),
    C.rowAction('WhatsApp', 'wa-btn', () => C.whatsappModal('WhatsApp — ' + row.name, row.whatsapp || row.phone,
      `Hello ${row.name}, this is VK.Frames. `)),
    C.rowAction('Delete', 'btn-danger', async () => {
      if (!(await U.confirmDialog(`Delete client "${row.name}"? Their projects and invoices stay in the system.`))) return;
      try { await U.api.delete('clients', row.id); U.toast('success', 'Client deleted'); window.__table.reload(); }
      catch (e) { U.toast('error', 'Delete failed', e.message); }
    }),
  ];
}

const PAGE = {
  resource: 'clients', singular: 'client',
  columns: [
    { key: 'name', label: 'Client' },
    { key: 'brand_name', label: 'Brand' },
    { key: 'phone', label: 'Phone' },
    { key: 'email', label: 'Email' },
    { key: 'city', label: 'City' },
    { key: 'business_category', label: 'Category' },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(clientActions(r)) },
  ],
  filters: [{ name: 'status', label: 'Status', options: ['active', 'inactive'] }],
  fields: [
    { name: 'name', label: 'Client Name', required: true },
    { name: 'brand_name', label: 'Brand Name' },
    { name: 'email', label: 'Email', type: 'email' },
    { name: 'phone', label: 'Phone' },
    { name: 'whatsapp', label: 'WhatsApp Number' },
    { name: 'address', label: 'Address', span: 2 },
    { name: 'city', label: 'City' },
    { name: 'business_category', label: 'Business Category' },
    { name: 'website', label: 'Website' },
    { name: 'instagram', label: 'Instagram' },
    { name: 'youtube', label: 'YouTube' },
    { name: 'gstin', label: 'GSTIN' },
    { name: 'status', label: 'Status', type: 'select', options: [
      { value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }] },
    { name: 'notes', label: 'Notes', type: 'textarea', span: 2 },
  ],
  onRowClick: (row) => openClientDashboard(row),
};

async function openClientDashboard(row) {
  U.openModal({
    title: row.name, wide: true,
    body: `<div class="kpi-grid" style="margin-bottom:14px" id="cStats"></div>
           <h3>Recent activity & deliveries</h3><div id="cDetail"><small class="muted">Loading…</small></div>`,
    footer: (m) => { const b = U.mkBtn('Close', 'btn-outline'); b.onclick = () => m.remove(); return [b]; },
    onOpen: async (m) => {
      try {
        const [projects, invoices, deliveries] = await Promise.all([
          U.api.list('projects', { client_id: row.id, per_page: 100 }),
          U.api.list('invoices', { client_id: row.id, per_page: 100 }),
          U.api.list('deliveries', { project_id: '', q: row.brand_name || row.name, per_page: 20 }),
        ]);
        const billed = invoices.rows.reduce((a, i) => a + Number(i.grand_total), 0);
        const paid = invoices.rows.reduce((a, i) => a + Number(i.amount_paid), 0);
        const active = projects.rows.filter((p) => !['completed', 'cancelled'].includes(p.status)).length;
        const videos = projects.rows.length;
        qs('#cStats', m.body).innerHTML = `
          <div class="kpi"><div class="kpi-label">Total Projects</div><div class="kpi-value">${projects.rows.length}</div></div>
          <div class="kpi success"><div class="kpi-label">Active Projects</div><div class="kpi-value">${active}</div></div>
          <div class="kpi"><div class="kpi-label">Total Billed</div><div class="kpi-value">${U.fmtMoney(billed)}</div></div>
          <div class="kpi warning"><div class="kpi-label">Pending Balance</div><div class="kpi-value">${U.fmtMoney(Math.max(0, billed - paid))}</div></div>`;
        qs('#cDetail', m.body).innerHTML = `
          <div class="table-wrap"><table class="data"><thead><tr>
            <th>Project</th><th>Status</th><th>Deadline</th><th>Delivery</th></tr></thead><tbody>
            ${projects.rows.slice(0, 10).map((p) => `<tr><td>${U.esc(p.name)}</td>
              <td>${U.badge(p.status)}</td><td>${U.fmtDate(p.deadline)}</td>
              <td><a href="../deliveries/index.php">Deliveries →</a></td></tr>`).join('')}
          </tbody></table></div>`;
      } catch (e) { qs('#cDetail', m.body).textContent = 'Could not load: ' + e.message; }
    },
  });
}

C.crudPage(PAGE);
});
</script>
<?php render_footer('../..'); ?>
