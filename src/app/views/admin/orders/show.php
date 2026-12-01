<?php
use Fumuri\Services\Orders;

$rest = (int)$o['total_cents'] - (int)$o['paid_cents'];
$labels = ['confirmed' => 'Confirmă comanda', 'preparing' => 'Începe pregătirea', 'ready' => 'Marchează gata', 'completed' => 'Finalizează (predată)', 'cancelled' => 'Anulează comanda', 'new' => 'Confirmă fără plată online'];
$primary = array_values(array_diff($next, ['cancelled']));
?>
<div class="toolbar">
  <a class="btn btn--sm" href="<?= e(admin_url('comenzi')) ?>">← Toate comenzile</a>
  <?= status_badge($o['status']) ?> <?= pay_badge($o['payment_status']) ?>
  <span class="spacer"></span>
  <a class="btn btn--sm" href="<?= e(url('/comanda/' . $o['token'], [], 'ro')) ?>" target="_blank" rel="noopener">Pagina clientului</a>
  <button class="btn btn--sm" type="button" data-print>Tipărește</button>
</div>

<?php if ($o['status'] === 'pending_payment'): ?>
<p class="alert alert--info">Clientul nu a finalizat încă plata cu cardul. Rezervarea expiră la <?= e(dmy($o['hold_expires_at'])) ?>; apoi intervalul și stocul se eliberează automat.</p>
<?php endif; ?>

<div class="grid grid--side">
  <div>
    <section class="card card--flush">
      <h2>Produse</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Produs</th><th class="num">Cantitate</th><th class="num">Preț</th><th class="num">Valoare</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><strong><?= e($it['name']) ?></strong><?= $it['weight_grams'] ? ' <span class="muted small">' . (int)$it['weight_grams'] . ' g</span>' : '' ?>
              <span class="sub"><?= e($it['category']) ?></span>
              <?php foreach ($it['option_items'] as $op): ?><span class="sub">+ <?= e($op['name']) ?><?= !empty($op['price_cents']) ? ' (' . e(money((int)$op['price_cents'])) . ')' : '' ?></span><?php endforeach; ?></td>
            <td class="num"><?= e(qty_fmt($it['qty'])) ?> <?= e((string)$it['unit_label']) ?></td>
            <td class="num"><?= e(money((int)$it['unit_price_cents'] + (int)$it['options_cents'])) ?></td>
            <td class="num"><?= e(money((int)$it['line_total_cents'])) ?></td>
          </tr>
        <?php endforeach; ?>
          <tr><td colspan="3" class="right muted">Subtotal</td><td class="num"><?= e(money((int)$o['subtotal_cents'])) ?></td></tr>
          <?php foreach (json_decode((string)$o['discounts'], true) ?: [] as $d): ?>
          <tr><td colspan="3" class="right muted"><?= e($d['label']) ?></td><td class="num">−<?= e(money((int)$d['amount'])) ?></td></tr>
          <?php endforeach; ?>
          <?php if ((int)$o['delivery_fee_cents'] > 0): ?><tr><td colspan="3" class="right muted">Livrare</td><td class="num"><?= e(money((int)$o['delivery_fee_cents'])) ?></td></tr><?php endif; ?>
          <tr><td colspan="3" class="right"><strong>Total</strong></td><td class="num"><strong><?= e(money((int)$o['total_cents'])) ?></strong></td></tr>
          <tr><td colspan="3" class="right muted">Achitat</td><td class="num"><?= e(money((int)$o['paid_cents'])) ?></td></tr>
          <tr><td colspan="3" class="right"><strong>Rest de plată</strong></td><td class="num"><strong><?= e(money($rest)) ?></strong></td></tr>
        </tbody>
      </table></div>
    </section>

    <?php if ($o['notes']): ?>
    <section class="card"><h2>Observațiile clientului</h2><p class="ticket__note"><?= nl2br(e($o['notes'])) ?></p></section>
    <?php endif; ?>

    <?php if ($next): ?>
    <section class="card no-print">
      <h2>Schimbă statusul</h2>
      <form method="post" action="<?= e(admin_url('comenzi/' . $o['id'] . '/status')) ?>" class="stack">
        <?= csrf_field() ?>
        <?= f_input('note', 'Notă (opțional)', '', ['hint' => 'La anulare, nota este trimisă clientului ca motiv.', 'attrs' => ['maxlength' => 500]]) ?>
        <div class="toolbar" style="margin:0">
          <?php foreach ($primary as $i => $st): ?>
          <button class="btn<?= $i === 0 ? ' btn--primary' : '' ?>" type="submit" name="status" value="<?= e($st) ?>" data-keep><?= e($labels[$st] ?? Orders::STATUSES[$st]) ?></button>
          <?php endforeach; ?>
          <span class="spacer"></span>
          <?php if (in_array('cancelled', $next, true)): ?>
          <button class="btn btn--danger" type="submit" name="status" value="cancelled" data-keep formnovalidate data-confirm-click="Anulezi comanda <?= e($o['number']) ?>? Intervalul și stocul vor fi eliberate.">Anulează comanda</button>
          <?php endif; ?>
        </div>
        <?= f_check('notify', 'Trimite email clientului (la „gata” și la anulare)', true) ?>
      </form>
    </section>
    <?php endif; ?>

    <section class="card card--flush">
      <h2>Plăți</h2>
      <?php if ($payments): ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Data</th><th>Tip</th><th>Detalii</th><th class="num">Sumă</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
          <tr><td class="nowrap"><?= e(dmy($p['created_at'])) ?></td>
            <td><?= $p['kind'] === 'refund' ? 'Rambursare' : 'Încasare' ?> <span class="muted small"><?= e($p['provider'] === 'stripe' ? 'Stripe' . ((int)$p['livemode'] ? '' : ' (test)') : 'manual') ?></span></td>
            <td class="small"><?= e((string)$p['note']) ?><?= $p['admin_name'] ? ' <span class="muted">– ' . e($p['admin_name']) . '</span>' : '' ?><?= $p['provider'] === 'stripe' ? '<span class="sub mono">' . e((string)$p['provider_ref']) . '</span>' : '' ?></td>
            <td class="num"><?= e(money((int)$p['amount_cents'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><p class="empty">Nicio plată înregistrată.</p><?php endif; ?>
      <?php if (\Fumuri\Core\Auth::can('orders') && !in_array($o['status'], ['cancelled', 'expired', 'pending_payment'], true)): ?>
      <div style="padding:14px 18px" class="grid grid--2 no-print">
        <?php if ($rest > 0): ?>
        <form method="post" action="<?= e(admin_url('comenzi/' . $o['id'] . '/plata')) ?>">
          <?= csrf_field() ?>
          <fieldset class="group"><legend>Înregistrează o încasare</legend>
            <div class="form-grid">
              <?= f_input('amount', 'Sumă', lei($rest), ['required' => true, 'suffix' => 'lei', 'attrs' => ['inputmode' => 'decimal']]) ?>
              <?= f_select('method', 'Cum s-a plătit', ['cash' => 'Numerar', 'pos' => 'Card la POS', 'transfer' => 'Transfer bancar']) ?>
            </div>
            <button class="btn" type="submit">Înregistrează</button>
          </fieldset>
        </form>
        <?php endif; ?>
        <?php if ((int)$o['paid_cents'] > 0): ?>
        <form method="post" action="<?= e(admin_url('comenzi/' . $o['id'] . '/rambursare')) ?>" data-confirm="Înregistrezi rambursarea? Pentru plățile cu cardul, banii se returnează efectiv din contul Stripe.">
          <?= csrf_field() ?>
          <fieldset class="group"><legend>Înregistrează o rambursare</legend>
            <div class="form-grid">
              <?= f_input('amount', 'Sumă', '', ['required' => true, 'suffix' => 'lei', 'attrs' => ['inputmode' => 'decimal']]) ?>
              <?= f_input('note', 'Motiv', '', ['attrs' => ['maxlength' => 200]]) ?>
            </div>
            <button class="btn btn--danger" type="submit">Înregistrează rambursarea</button>
          </fieldset>
        </form>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </section>
  </div>

  <div>
    <section class="card">
      <h2><?= $o['fulfillment'] === 'delivery' ? 'Livrare' : 'Ridicare personală' ?></h2>
      <p style="font-size:22px;font-weight:700;line-height:1.25"><?= e(date_ro($o['pickup_day'])) ?><br><?= e(time_hm($o['slot_start'])) ?>–<?= e(time_hm($o['slot_end'])) ?></p>
      <?php if ($o['fulfillment'] === 'delivery'): ?><p style="margin-top:8px"><?= e($o['delivery_address']) ?>, <?= e($o['delivery_city']) ?><?= $o['delivery_notes'] ? '<br><span class="muted">' . e($o['delivery_notes']) . '</span>' : '' ?></p><?php endif; ?>
    </section>
    <section class="card">
      <h2>Client</h2>
      <dl class="kv">
        <dt>Nume</dt><dd><?= e($o['customer_name']) ?></dd>
        <dt>Telefon</dt><dd><a href="<?= e(tel_href($o['customer_phone'])) ?>"><?= e($o['customer_phone']) ?></a></dd>
        <dt>Email</dt><dd><a href="mailto:<?= e($o['customer_email']) ?>"><?= e($o['customer_email']) ?></a></dd>
        <dt>Comenzi</dt><dd><?= (int)$customerOrders ?> <?= $customerOrders === 1 ? 'comandă' : 'comenzi' ?> în total</dd>
        <dt>Plată</dt><dd><?= e(Orders::paymentInfo($o)) ?></dd>
        <dt>Plasată</dt><dd><?= e(dmy($o['created_at'])) ?></dd>
      </dl>
      <form method="post" action="<?= e(admin_url('comenzi/' . $o['id'] . '/retrimite')) ?>" class="no-print" style="margin-top:12px"><?= csrf_field() ?><button class="btn btn--sm" type="submit">Retrimite confirmarea pe email</button></form>
    </section>
    <section class="card no-print">
      <h2>Notă internă</h2>
      <form method="post" action="<?= e(admin_url('comenzi/' . $o['id'] . '/nota')) ?>">
        <?= csrf_field() ?>
        <?= f_textarea('internal_notes', 'Vizibilă doar personalului', $o['internal_notes'], ['rows' => 3]) ?>
        <button class="btn btn--sm" type="submit">Salvează nota</button>
      </form>
    </section>
    <section class="card no-print">
      <h2>Istoric</h2>
      <ul class="timeline">
        <?php foreach (array_reverse($history) as $h): ?>
        <li><?= $h['from_status'] !== $h['to_status'] ? status_badge($h['to_status']) : '' ?> <?= e((string)$h['note']) ?><small><?= e(dmy($h['created_at'])) ?><?= $h['admin_name'] ? ' – ' . e($h['admin_name']) : '' ?></small></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($emails): ?>
      <h2 style="margin-top:16px">Emailuri trimise</h2>
      <ul class="timeline">
        <?php foreach ($emails as $m): ?>
        <li><?= e($m['subject']) ?><small><?= e(dmy($m['created_at'])) ?> – <?= e($m['recipient']) ?> – <?= $m['status'] === 'sent' ? 'trimis' : 'eșuat: ' . e((string)$m['error']) ?></small></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
