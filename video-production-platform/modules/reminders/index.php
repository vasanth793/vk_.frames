<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('reminders.manage');
render_header('Reminders', 'reminders', '../..');
?>
<div class="page-head">
  <div><h1>Reminders</h1>
    <p class="subtitle">Exact-time, 15-minute, 1-hour and daily alerts. Server cron delivers them even when you are offline.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-outline" id="enableAlerts">🔔 Enable browser alerts</button>
    <button class="btn btn-primary" id="addBtn">+ New Reminder</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const CATS = ['shoot','editing_deadline','client_followup','payment','invoice_due','final_delivery','team_task','custom'];
const REPEATS = ['none','daily','weekly','monthly'];

qs('#enableAlerts').addEventListener('click', async () => {
  if (!('Notification' in window)) { U.toast('warn', 'Not supported', 'This browser has no Notification API.'); return; }
  const p = await Notification.requestPermission();
  if (p === 'granted') {
    U.toast('success', 'Browser alerts enabled');
    new Notification('VK.Frames', { body: 'You will now receive reminder alerts in this browser.' });
  } else U.toast('warn', 'Permission not granted');
});

function remActions(row) {
  const btns = [C.rowAction('Edit', 'btn-outline', () => C.openEditor(PAGE, row))];
  if (row.status === 'pending') {
    btns.push(C.rowAction('Done', 'btn-success', async () => {
      try { await U.api.update('reminders', row.id, { status: 'completed' }); window.__table.reload(); }
      catch (e) { U.toast('error', 'Failed', e.message); }
    }));
    btns.push(C.rowAction('Snooze 1h', 'btn-outline', async () => {
      try {
        const d = new Date(Date.now() + 3600e3);
        await U.api.update('reminders', row.id, { snoozed_until: d.toISOString().slice(0, 19).replace('T', ' ') });
        U.toast('success', 'Snoozed for 1 hour'); window.__table.reload();
      } catch (e) { U.toast('error', 'Failed', e.message); }
    }));
  }
  return btns;
}

const PAGE = {
  resource: 'reminders', singular: 'reminder', defaultSort: 'remind_at',
  columns: [
    { key: 'title', label: 'Reminder' },
    { key: 'category', label: 'Category', render: (r) => U.badge(r.category) },
    { key: 'remind_at', label: 'Remind At', render: (r) => U.fmtDT(r.remind_at) },
    { key: 'alert_offsets', label: 'Alerts', render: (r) =>
      String(r.alert_offsets || '').replace(/[{}]/g, '').split(',').filter(Boolean)
        .map((a) => `<span class="tag">${U.esc(a)}</span>`).join('') },
    { key: 'repeat_rule', label: 'Repeat', render: (r) => U.humanize(r.repeat_rule) },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'actions', label: '', sort: false, render: (r) => C.actionsCell(remActions(r)) },
  ],
  filters: [
    { name: 'status', label: 'Status', options: ['pending', 'completed', 'dismissed'] },
    { name: 'category', label: 'Category', options: CATS },
  ],
  fields: [
    { name: 'title', label: 'Reminder Title', required: true, span: 2 },
    { name: 'category', label: 'Category', type: 'select', options: CATS.map((c) => ({ value: c, label: U.humanize(c) })) },
    { name: 'remind_at', label: 'Remind At', type: 'datetime-local', required: true },
    { name: 'repeat_rule', label: 'Repeat', type: 'select', options: REPEATS.map((r) => ({ value: r, label: U.humanize(r) })) },
    { name: 'notes', label: 'Notes', type: 'textarea', span: 2 },
    { name: 'status', label: 'Status', type: 'select',
      options: ['pending', 'completed', 'dismissed'].map((s) => ({ value: s, label: U.humanize(s) })) },
  ],
};

// multi-select for alert offsets
C.crudPage(PAGE);
qs('#addBtn').addEventListener('click', () => {
  const form = U.buildForm(PAGE.fields);
  const offsets = document.createElement('div');
  offsets.className = 'field span-2';
  offsets.innerHTML = `<label>Alert offsets (browser + server)</label>
    <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:13px">
      ${['exact', '15m', '1h', '1d'].map((o) => `<label style="text-transform:none;font-weight:400">
        <input type="checkbox" name="offset" value="${o}" ${o === 'exact' ? 'checked' : ''} style="width:auto"> ${o}</label>`).join('')}
    </div>`;
  form.appendChild(offsets);
  U.openModal({
    title: 'New reminder', body: form,
    footer: (m) => {
      const save = U.mkBtn('Create', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        try {
          const v = form.collect();
          const chosen = [...form.querySelectorAll('input[name="offset"]:checked')].map((c) => c.value);
          await U.api.create('reminders', { ...v, alert_offsets: chosen });
          m.remove(); U.toast('success', 'Reminder created'); window.__table.reload();
        } catch (e) { U.toast('error', 'Failed', e.message); }
      };
      return [cancel, save];
    },
  });
});

// Browser notifications for due reminders (best-effort, in addition to server cron)
async function pollDue() {
  if (!('Notification' in window) || Notification.permission !== 'granted') return;
  try {
    const { rows } = await U.api.list('reminders', { status: 'pending', per_page: 50 });
    const now = Date.now();
    rows.forEach((r) => {
      const t = new Date(r.remind_at.replace(' ', 'T')).getTime();
      if (t <= now && t > now - 5 * 60e3 && !window.__firedReminders?.has(r.id)) {
        (window.__firedReminders ??= new Set()).add(r.id);
        new Notification('⏰ ' + r.title, { body: r.notes || 'Reminder due now.' });
        try { ping(); } catch {}
      }
    });
  } catch {}
}
function ping() {
  const ctx = new (window.AudioContext || window.webkitAudioContext)();
  const o = ctx.createOscillator(); const g = ctx.createGain();
  o.connect(g); g.connect(ctx.destination);
  o.frequency.value = 880; g.gain.setValueAtTime(0.08, ctx.currentTime);
  g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.5);
  o.start(); o.stop(ctx.currentTime + 0.5);
}
setInterval(pollDue, 60000);
pollDue();
});
</script>
<?php render_footer('../..'); ?>
