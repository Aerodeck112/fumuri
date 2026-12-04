<?php use Fumuri\Services\Orders; ?>
<div class="day-nav no-print">
  <a class="btn btn--sm" href="<?= e(admin_url('comenzi/centralizator', ['zi' => date('Y-m-d', strtotime($day . ' -1 day'))])) ?>">← Ziua anterioară</a>
  <form method="get" action="<?= e(admin_url('comenzi/centralizator')) ?>" class="filters" style="margin:0">
    <div class="field"><label for="zi" class="sr-only">Ziua</label><input type="date" id="zi" name="zi" value="<?= e($day) ?>"></div>
    <button class="btn btn--dark" type="submit">Afișează</button>
  </form>
  <a class="btn btn--sm" href="<?= e(admin_url('comenzi/centralizator', ['zi' => date('Y-m-d', strtotime($day . ' +1 day'))])) ?>">Ziua următoare →</a>
  <span style="flex:1"></span>
  <a class="btn btn--sm" href="<?= e(admin_url('comenzi/export', ['zi' => $day])) ?>">Exportă CSV</a>
  <button class="btn" type="button" data-print>Tipărește</button>
</div>

<section class="card card--flush">
  <h2>Centralizator <?= e(date_ro($day)) ?> <small><?= count($orders) ?> comenzi · total <?= e(money($total)) ?> · încasat <?= e(money($paid)) ?> · de încasat <?= e(money($total - $paid)) ?></small></h2>
  <?php if (!$orders): ?>
    <p class="empty">Nicio comandă pentru această zi.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Interval</th><th>Comandă</th><th>Client</th><th>Produse</th><th>Plată</th><th class="num">Total</th><th class="num">De încasat</th><th>Predat</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td class="nowrap"><strong><?= e(time_hm($o['slot_start'])) ?>–<?= e(time_hm($o['slot_end'])) ?></strong><span class="sub"><?= $o['fulfillment'] === 'delivery' ? 'LIVRARE' : 'ridicare' ?></span></td>
        <td class="nowrap"><a href="<?= e(admin_url('comenzi/' . $o['id'])) ?>"><?= e($o['number']) ?></a><span class="sub"><?= e(Orders::STATUSES[$o['status']]) ?></span></td>
        <td><?= e($o['customer_name']) ?><span class="sub"><?= e($o['customer_phone']) ?></span>
          <?php if ($o['fulfillment'] === 'delivery'): ?><span class="sub"><?= e($o['delivery_address']) ?>, <?= e($o['delivery_city']) ?></span><?php endif; ?></td>
        <td>
          <?php foreach ($items[(int)$o['id']] as $it): ?>
            <div><strong><?= e(qty_label($it['qty'], $it['unit_type'] ?? null)) ?> ×</strong> <?= e($it['name']) ?><?php foreach ($it['option_items'] as $op): ?> <span class="muted small">+ <?= e($op['name']) ?></span><?php endforeach; ?></div>
          <?php endforeach; ?>
          <?php if ($o['notes']): ?><div class="ticket__note small" style="margin-top:4px"><?= e($o['notes']) ?></div><?php endif; ?>
        </td>
        <td class="small"><?= e(Orders::PAYMENT_STATUSES[$o['payment_status']] ?? '') ?><span class="sub"><?= e(Orders::METHODS[$o['payment_method']] ?? '') ?></span></td>
        <td class="num"><?= e(money((int)$o['total_cents'])) ?></td>
        <td class="num"><strong><?= e(money((int)$o['total_cents'] - (int)$o['paid_cents'])) ?></strong></td>
        <td style="width:46px"><span style="display:inline-block;width:22px;height:22px;border:2px solid #888;border-radius:3px"><?= $o['status'] === 'completed' ? '✓' : '' ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
