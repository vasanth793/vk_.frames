<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/_portal.php';

$u = portal_user();
$cid = Auth::clientId();

$invoices = DB::all('SELECT * FROM invoices WHERE client_id = ? AND status != "draft" ORDER BY issue_date DESC', [$cid]);
$quotations = DB::all('SELECT * FROM quotations WHERE client_id = ? AND status != "draft" ORDER BY issue_date DESC', [$cid]);
$payments = DB::all('SELECT p.*, i.invoice_no FROM payments p LEFT JOIN invoices i ON i.id = p.invoice_id
                     WHERE p.client_id = ? ORDER BY p.payment_date DESC', [$cid]);

portal_header('Invoices', 'invoices');
?>
<div class="page-head">
  <div><h1>Invoices & Payments</h1><p class="subtitle">Your billing history and current balance.</p></div>
  <?php portal_contact_button(); ?>
</div>

<?php if (!$invoices): ?>
  <div class="card"><div class="empty-state">No invoices yet.</div></div>
<?php endif; ?>

<?php foreach ($invoices as $inv): ?>
<div class="card hoverable">
  <div class="card-head">
    <div><h2><?= e($inv['invoice_no']) ?></h2>
      <small class="muted">Issued <?= e(fmt_date($inv['issue_date'])) ?> · Due <?= e(fmt_date($inv['due_date'])) ?></small></div>
    <div>
      <?php $smap = ['paid' => 'green', 'partial' => 'amber', 'sent' => 'amber', 'overdue' => 'red', 'cancelled' => 'gray'];
      $slabel = ['paid' => 'Paid', 'partial' => 'Partly paid', 'sent' => 'Due', 'overdue' => 'Overdue', 'cancelled' => 'Cancelled'][$inv['status']] ?? $inv['status']; ?>
      <span class="badge <?= $smap[$inv['status']] ?? 'gray' ?>"><?= e($slabel) ?></span>
    </div>
  </div>
  <div class="table-wrap"><table class="data"><thead><tr><th>Description</th><th>Qty</th><th>Amount</th></tr></thead><tbody>
    <?php foreach (DB::all('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order', [$inv['id']]) as $it): ?>
      <tr><td><?= e($it['description']) ?></td><td><?= e($it['quantity']) ?></td><td><?= e(money($it['amount'])) ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <table style="margin-left:auto;margin-top:10px;font-size:14px">
    <tr><td style="padding:3px 12px">Tax (<?= e($inv['tax_percent']) ?>%)</td>
        <td style="text-align:right"><?= e(money($inv['tax_amount'])) ?></td></tr>
    <tr><td style="padding:3px 12px"><strong>Grand total</strong></td>
        <td style="text-align:right"><strong><?= e(money($inv['grand_total'])) ?></strong></td></tr>
    <tr><td style="padding:3px 12px">Paid</td>
        <td style="text-align:right;color:var(--success)"><?= e(money($inv['amount_paid'])) ?></td></tr>
    <tr><td style="padding:3px 12px"><strong>Balance</strong></td>
        <td style="text-align:right;color:<?= (float) $inv['balance'] > 0 ? 'var(--danger)' : 'var(--success)' ?>">
          <strong><?= e(money($inv['balance'])) ?></strong></td></tr>
  </table>
</div>
<?php endforeach; ?>

<div class="card">
  <div class="card-head"><h2>Payment history</h2></div>
  <?php if (!$payments): ?><p class="muted">No payments recorded yet.</p><?php endif; ?>
  <div class="table-wrap"><table class="data">
    <thead><tr><th>Date</th><th>Invoice</th><th>Method</th><th>Reference</th><th>Amount</th></tr></thead><tbody>
    <?php foreach ($payments as $p): ?>
      <tr><td><?= e(fmt_date($p['payment_date'])) ?></td><td><?= e($p['invoice_no'] ?: '—') ?></td>
        <td><?= e(ucwords(str_replace('_', ' ', $p['payment_method']))) ?></td><td><?= e($p['transaction_ref'] ?: '—') ?></td>
        <td style="color:<?= $p['kind'] === 'refund' ? 'var(--danger)' : 'var(--success)' ?>"><?= e(money($p['amount'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="card">
  <div class="card-head"><h2>Quotations</h2></div>
  <?php if (!$quotations): ?><p class="muted">No quotations yet.</p><?php endif; ?>
  <div class="table-wrap"><table class="data">
    <thead><tr><th>Quotation</th><th>Issued</th><th>Valid until</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($quotations as $q): ?>
      <tr><td><strong><?= e($q['quotation_no']) ?></strong></td><td><?= e(fmt_date($q['issue_date'])) ?></td>
        <td><?= e(fmt_date($q['valid_until'])) ?></td><td><?= e(money($q['total'])) ?></td>
        <td><span class="badge <?= $q['status'] === 'approved' ? 'green' : 'amber' ?>"><?= e(ucfirst($q['status'])) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php portal_footer(); ?>
