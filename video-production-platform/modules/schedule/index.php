<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('schedule.manage');
render_header('Calendar & Schedule', 'schedule', '../..');
?>
<div class="page-head">
  <div><h1>Calendar & Schedule</h1>
    <p class="subtitle">Shoots, meetings, deadlines and deliveries in one calendar.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Event</button>
  </div>
</div>
<div class="card"><div id="calendar"></div></div>
<div class="card" id="agendaCard">
  <div class="card-head"><h2>Agenda — next 14 days</h2></div>
  <div id="agenda"></div>
</div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const CATS = ['client_meeting','video_shoot','editing_deadline','review_meeting','payment_followup','final_delivery','team_meeting'];
const opts = await U.api.list('options');
const projectOpts = [{ value: '', label: '— None —' }, ...opts.projects.map((p) => ({ value: p.id, label: p.name }))];
const clientOpts = [{ value: '', label: '— None —' }, ...opts.clients.map((c) => ({ value: c.id, label: c.name }))];

let events = [];
async function loadEvents() {
  const { rows } = await U.api.list('schedules', { per_page: 200, sort: 's.start_at', dir: 'asc' });
  events = rows;
  U.calendar(qs('#calendar'), events, {
    onEventClick: (ev) => openEventModal(ev),
    onDayClick: (day) => openEventModal(null, day + ' 10:00'),
  });
  const now = new Date(); const in14 = new Date(Date.now() + 14 * 864e5);
  const soon = events.filter((e) => { const d = new Date(e.start_at.replace(' ', 'T')); return d >= now && d <= in14; });
  qs('#agenda').innerHTML = soon.length ? soon.map((e) => `
    <div class="split" style="padding:9px 0;border-bottom:1px solid var(--border);align-items:center">
      <span>${U.badge(e.category)} <strong>${U.esc(e.title)}</strong>
        ${e.project_name ? `<small class="muted" style="display:block">${U.esc(e.project_name)}</small>` : ''}</span>
      <span style="text-align:right"><strong>${U.fmtDT(e.start_at)}</strong><br>
        <button class="link-btn" data-ev="${e.id}">Edit</button></span>
    </div>`).join('') : '<div class="empty-state">Nothing scheduled in the next two weeks.</div>';
  qsa('[data-ev]').forEach((b) => b.addEventListener('click', () => {
    openEventModal(events.find((e) => String(e.id) === b.dataset.ev));
  }));
}
const qsa = (s, el = document) => [...el.querySelectorAll(s)];

function openEventModal(row = null, presetStart = null) {
  const form = U.buildForm([
    { name: 'title', label: 'Event Title', required: true, span: 2 },
    { name: 'category', label: 'Category', type: 'select', required: true,
      options: CATS.map((c) => ({ value: c, label: U.humanize(c) })), value: 'client_meeting' },
    { name: 'start_at', label: 'Starts At', type: 'datetime-local', required: true, value: presetStart || '' },
    { name: 'end_at', label: 'Ends At', type: 'datetime-local' },
    { name: 'location', label: 'Location', span: 2 },
    { name: 'project_id', label: 'Project', type: 'select', options: projectOpts },
    { name: 'client_id', label: 'Client', type: 'select', options: clientOpts },
    { name: 'notes', label: 'Notes', type: 'textarea', span: 2 },
  ], row ? { ...row, start_at: (row.start_at || '').slice(0, 16), end_at: (row.end_at || '').slice(0, 16) } : {});
  U.openModal({
    title: row ? 'Edit event' : 'New event', wide: true, body: form,
    footer: (m) => {
      const del = row ? U.mkBtn('Delete', 'btn-danger') : null;
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      const save = U.mkBtn(row ? 'Save' : 'Create', 'btn-primary');
      if (del) del.onclick = async () => {
        if (!(await U.confirmDialog('Delete this event?'))) return;
        try { await U.api.delete('schedules', row.id); m.remove(); U.toast('success', 'Event deleted'); loadEvents(); }
        catch (e) { U.toast('error', 'Delete failed', e.message); }
      };
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        let v;
        try { v = form.collect(); } catch (e) { U.toast('warn', 'Check the form', e.message); return; }
        v.start_at = v.start_at ? v.start_at.replace('T', ' ') + ':00' : null;
        v.end_at = v.end_at ? v.end_at.replace('T', ' ') + ':00' : null;
        try {
          if (row) await U.api.update('schedules', row.id, v);
          else await U.api.create('schedules', v);
          m.remove(); U.toast('success', 'Event saved'); loadEvents();
        } catch (e) { U.toast('error', 'Save failed', e.message); }
      };
      return [del, cancel, save].filter(Boolean);
    },
  });
}

qs('#addBtn').addEventListener('click', () => openEventModal());
loadEvents();
});
</script>
<?php render_footer('../..'); ?>
