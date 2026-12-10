<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('approvals.manage');
render_header('Client Approvals', 'approvals', '../..');
?>
<div class="page-head">
  <div><h1>Client Approvals & Revisions</h1>
    <p class="subtitle">Awaiting client decisions, revision history and feedback.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Delivery for Approval</button>
  </div>
</div>

<div class="grid-2-1">
  <div class="card">
    <div class="card-head"><h2>Pending client decisions</h2></div>
    <div id="pendingList"><small class="muted">Loading…</small></div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Revision queue</h2></div>
    <div id="revisionList"><small class="muted">Loading…</small></div>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Approval history</h2></div>
  <div id="tableContainer"></div>
</div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;

async function loadPanels() {
  const [del, revs] = await Promise.all([
    U.api.list('deliveries', { per_page: 100 }),
    U.api.list('revisions', { per_page: 50 }),
  ]);
  const pending = del.rows.filter((d) => ['sent', 'viewed', 'uploaded'].includes(d.status));
  const revQueue = revs.rows.filter((r) => r.status !== 'completed');
  qs('#pendingList').innerHTML = pending.length ? pending.map((d) => `
    <div style="padding:10px 0;border-bottom:1px solid var(--border)">
      <div class="split" style="justify-content:space-between;align-items:center">
        <span><strong>${U.esc(d.video_title || d.project_name)}</strong> ${U.badge(d.status)}<br>
        <small class="muted">${U.esc(d.client_name || '')} · ${U.esc(d.version)} · sent ${U.fmtDate(d.delivery_date)}</small></span>
        <span class="row-actions">
          <button class="btn btn-sm btn-success" data-approve="${d.id}">Approve</button>
          <button class="btn btn-sm btn-danger" data-rev="${d.id}">Request revision</button>
        </span>
      </div>
    </div>`).join('') : '<div class="empty-state">No deliveries awaiting client decision.</div>';
  qs('#revisionList').innerHTML = revQueue.length ? revQueue.map((r) => `
    <div style="padding:9px 0;border-bottom:1px solid var(--border)">
      <strong>#${r.revision_no}</strong> ${U.esc(r.video_title || '')} ${r.charge_applied > 0 ? `<span class="badge amber">fee ${U.fmtMoney(r.charge_applied)}</span>` : ''}<br>
      <small class="muted">${U.esc(r.feedback || '')}</small><br>
      <button class="link-btn" data-revdone="${r.id}" style="margin-top:4px">Mark completed</button>
    </div>`).join('') : '<div class="empty-state">No open revisions. </div>';

  qsa('[data-approve]').forEach((b) => b.addEventListener('click', () => decide(b.dataset.approve, 'approved')));
  qsa('[data-rev]').forEach((b) => b.addEventListener('click', () => decide(b.dataset.rev, 'revision_requested')));
  qsa('[data-revdone]').forEach((b) => b.addEventListener('click', async () => {
    await U.api.update('revisions', b.dataset.revdone, { status: 'completed' });
    U.toast('success', 'Revision completed'); loadPanels(); window.__table.reload();
  }));
}
const qsa = (s, el = document) => [...el.querySelectorAll(s)];

async function decide(deliveryId, decision) {
  const msg = decision === 'approved'
    ? 'Approve this delivery? The video moves to final approval.'
    : 'Request a revision for this delivery?';
  const feedback = decision === 'revision_requested'
    ? prompt('Feedback for the revision (shared with the editor):') || ''
    : '';
  try {
    await U.api.create('approvals', { delivery_id: deliveryId, decision, feedback });
    U.toast('success', decision === 'approved' ? 'Marked approved' : 'Revision requested');
    loadPanels(); window.__table.reload();
  } catch (e) { U.toast('error', 'Failed', e.message); }
}

const PAGE = {
  resource: 'approvals', singular: 'approval', defaultSort: 'a.created_at',
  columns: [
    { key: 'video_title', label: 'Video', render: (r) => U.esc(r.video_title || '—') },
    { key: 'client_name', label: 'Client' },
    { key: 'version', label: 'Version' },
    { key: 'decision', label: 'Decision', render: (r) => U.badge(r.decision) },
    { key: 'feedback', label: 'Feedback', render: (r) => U.esc((r.feedback || '').slice(0, 60) || '—') },
    { key: 'decided_at', label: 'Decided', render: (r) => U.fmtDT(r.decided_at) },
  ],
  fields: [],
};
C.crudPage(PAGE);
loadPanels();
qs('#addBtn').addEventListener('click', () => { window.location.href = '../deliveries/index.php'; });
});
</script>
<?php render_footer('../..'); ?>
