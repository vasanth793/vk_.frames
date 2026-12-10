/* Declarative CRUD page engine.
   window.PAGE = { resource, title, subtitle, columns, fields, filters,
                   searchPlaceholder, rowActions(row), headerActions, afterSave } */
(() => {
const U = window.UI;
const { api, qs, esc, badge, fmtMoney, fmtDate, fmtDT, openModal, buildForm, toast, confirmDialog } = U;

async function crudPage(cfg) {
  const container = qs('#tableContainer');
  const table = U.buildTable(container, {
    resource: cfg.resource,
    columns: cfg.columns,
    filters: cfg.filters,
    params: cfg.params,
    defaultSort: cfg.defaultSort,
    searchPlaceholder: cfg.searchPlaceholder,
    onRowClick: cfg.onRowClick,
    perPage: cfg.perPage,
  });
  window.__table = table;

  qs('#addBtn')?.addEventListener('click', () => openEditor(cfg));
  if (cfg.headerActions) cfg.headerActions(qs('#pageActions'));
}

function openEditor(cfg, row = null) {
  const form = buildForm(cfg.fields, row || {});
  const m = openModal({
    title: row ? 'Edit ' + cfg.singular : 'New ' + cfg.singular,
    body: form,
    footer: (mEl) => {
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      const save = U.mkBtn(row ? 'Save changes' : 'Create', 'btn-primary');
      cancel.onclick = () => mEl.remove();
      save.onclick = async () => {
        let values;
        try { values = form.collect(); } catch (e) { toast('warn', 'Check the form', e.message); return; }
        try {
          if (row) await api.update(cfg.resource, row.id, values);
          else await api.create(cfg.resource, values);
          mEl.remove();
          toast('success', row ? 'Updated' : 'Created', cfg.singular + ' saved successfully.');
          window.__table.reload();
          cfg.afterSave?.(row, values);
        } catch (err) { toast('error', 'Save failed', err.message); }
      };
      return [cancel, save];
    },
  });
  return m;
}

/** WhatsApp quick-send modal. */
function whatsappModal(title, phone, message) {
  const link = 'https://wa.me/' + String(phone || '').replace(/\D/g, '').replace(/^(\d{10})$/, '91$1')
    + '?text=' + encodeURIComponent(message);
  openModal({
    title, width: '460px',
    body: `<p class="muted" style="margin-top:0">This opens WhatsApp with a pre-filled message.
           Nothing is sent automatically — you send it from WhatsApp yourself.</p>
           <div class="field"><label>Message</label><textarea id="waMsg" rows="6">${esc(message)}</textarea></div>`,
    footer: (mEl) => {
      const copy = U.mkBtn('Copy message', 'btn-outline');
      const open = U.mkBtn('Open WhatsApp', 'btn-primary');
      copy.onclick = () => { navigator.clipboard?.writeText(qs('#waMsg', mEl).value); toast('success', 'Copied'); };
      open.onclick = () => {
        const msg = encodeURIComponent(qs('#waMsg', mEl).value);
        window.open('https://wa.me/' + String(phone || '').replace(/\D/g, '').replace(/^(\d{10})$/, '91$1') + '?text=' + msg, '_blank', 'noopener');
      };
      return [copy, open];
    },
  });
}

function rowAction(label, cls, handler) {
  return { label, cls, handler };
}

/** Standard action buttons cell. */
function actionsCell(buttons) {
  return `<div class="row-actions">` + buttons.map((b) =>
    `<button class="btn btn-sm ${b.cls || 'btn-outline'}" data-act="${esc(b.label)}">${esc(b.label)}</button>`).join('') + '</div>';
}

function bindRowActions(tr, row, buttons) {
  buttons.forEach((b) => {
    const el = tr.querySelector(`[data-act="${CSS.escape(b.label)}"]`);
    if (el) el.addEventListener('click', (ev) => { ev.stopPropagation(); b.handler(row); });
  });
}

window.CrudPage = { crudPage, openEditor, whatsappModal, actionsCell, bindRowActions, rowAction };
})();
