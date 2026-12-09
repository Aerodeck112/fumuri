<?php
use Fumuri\Services\Orders;

$todo = array_values(array_filter($checklist, static fn($i) => $i['state'] !== 'ok'));
$blocking = count(array_filter($checklist, static fn($i) => $i['state'] === 'block'));
$maxDaily = max(1, ...array_values(array_map(static fn($d) => $d["total"], $daily)));
?>
<?php if ($blocking > 0): ?>
<p class="alert alert--warning"><strong><?= $blocking ?> <?= $blocking === 1 ? 'pas obligatoriu' : 'pași obligatorii' ?> înainte de lansare.</strong> Vezi lista „Înainte de lansare” de mai jos.</p>
<?php endif; ?>

<div class="stats">
  <a class="stat<?= $stats['new'] > 0 ? ' stat--hot' : '' ?>" href="<?= e(admin_url('comenzi', ['status' => 'new'])) ?>"><span class="stat__label">Comenzi noi</span><strong class="stat__value"><?= $stats['new'] ?></strong><small>de confirmat</small></a>
  <a class="stat" href="<?= e(admin_url('comenzi', ['status' => 'preparing'])) ?>"><span class="stat__label">În pregătire</span><strong class="stat__value"><?= $stats['preparing'] ?></strong><small>confirmate sau în lucru</small></a>
  <a class="stat" href="<?= e(admin_url('azi')) ?>"><span class="stat__label">De ridicat astăzi</span><strong class="stat__value"><?= $stats['pickup_today'] ?></strong><small><?= e(date_ro(date('Y-m-d'), true, false)) ?></small></a>
  <a class="stat" href="<?= e(admin_url('comenzi', ['plata' => 'paid'])) ?>"><span class="stat__label">Comenzi achitate</span><strong class="stat__value"><?= $stats['paid'] ?></strong><small>integral sau cu avans</small></a>
  <a class="stat" href="<?= e(admin_url('comenzi', ['status' => 'pending_payment'])) ?>"><span class="stat__label">Plată în așteptare</span><strong class="stat__value"><?= $stats['pending'] ?></strong><small>rezervări temporare</small></a>
</div>
<div class="stats">
  <div class="stat"><span class="stat__label">Vânzări astăzi</span><strong class="stat__value"><?= e(money_card($stats['sales_today'])) ?></strong><small><?= $stats['orders_today'] ?> comenzi</small></div>
  <div class="stat"><span class="stat__label">Vânzări 30 de zile</span><strong class="stat__value"><?= e(money_card($stats['sales_30'])) ?></strong><small><?= $stats['orders_30'] ?> comenzi</small></div>
  <div class="stat"><span class="stat__label">Încasat</span><strong class="stat__value"><?= e(money_card($stats['collected'])) ?></strong><small>plăți confirmate</small></div>
  <div class="stat"><span class="stat__label">De încasat</span><strong class="stat__value"><?= e(money_card($stats['to_collect'])) ?></strong><small>la ridicare / livrare</small></div>
</div>

<div class="grid grid--2">
  <section class="card card--flush">
    <h2>Capacitate de producție rămasă</h2>
    <?php if (!$capacity): ?>
      <p class="empty">Nu există zile cu precomenzi. Zilele apar aici când o campanie este activă sau când sosesc comenzi.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Zi</th><th>Comenzi</th><th>Ocupare</th><th>Intervale</th></tr></thead>
      <tbody>
      <?php foreach ($capacity as $c): $pct = $c['cap'] > 0 ? min(100, (int)round($c['orders'] * 100 / $c['cap'])) : 0; ?>
        <tr>
          <td><a href="<?= e(admin_url('capacitate', ['zi' => $c['day']])) ?>"><?= e(date_ro($c['day'], true, false)) ?></a><?= $c['blocked'] ? ' <span class="badge badge--cancelled">blocată</span>' : '' ?></td>
          <td class="nowrap"><?= (int)$c['orders'] ?> / <?= (int)$c['cap'] ?><span class="sub">mai sunt <?= max(0, $c['cap'] - $c['orders']) ?> locuri</span></td>
          <td style="min-width:110px"><div class="bar<?= $pct >= 100 ? ' is-full' : ($pct >= 75 ? ' is-high' : '') ?>" role="img" aria-label="<?= $pct ?>% ocupat"><span style="width:<?= $pct ?>%"></span></div>
            <?php if ($c['units_cap'] !== null): ?><span class="sub"><?= e(qty_fmt($c['units'])) ?> / <?= e(qty_fmt($c['units_cap'])) ?> unități</span><?php endif; ?></td>
          <td class="small">
            <?php foreach ($c['slots'] as $s): $full = (int)$s['reserved_orders'] >= (int)$s['capacity_orders']; ?>
              <span class="badge<?= (int)$s['is_blocked'] ? ' badge--cancelled' : ($full ? ' badge--new' : ((int)$s['reserved_orders'] > 0 ? ' badge--preparing' : '')) ?>" title="<?= (int)$s['reserved_orders'] ?> din <?= (int)$s['capacity_orders'] ?>"><?= e(time_hm($s['start_time'])) ?> · <?= (int)$s['reserved_orders'] ?>/<?= (int)$s['capacity_orders'] ?></span>
            <?php endforeach; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Înainte de lansare <small><?= count($checklist) - count($todo) ?> din <?= count($checklist) ?> gata</small></h2>
    <?php if (!$todo): ?>
      <p class="alert alert--success">Totul este configurat. Poți primi comenzi.</p>
    <?php endif; ?>
    <ul class="checklist">
      <?php foreach ($todo as $i): ?>
      <li class="is-<?= e($i['state']) ?>"><span class="mark" aria-hidden="true">!</span><span><a href="<?= e($i['url']) ?>"><strong><?= e($i['title']) ?></strong></a><?= $i['state'] === 'block' ? ' <span class="badge badge--new">obligatoriu</span>' : '' ?><small><?= e($i['text']) ?></small></span></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($todo && count($checklist) > count($todo)): ?>
    <details class="small" style="margin-top:10px"><summary class="muted">Pași finalizați (<?= count($checklist) - count($todo) ?>)</summary>
      <ul class="checklist">
        <?php foreach ($checklist as $i): if ($i['state'] !== 'ok') { continue; } ?>
        <li><span class="mark" aria-hidden="true">✓</span><span><?= e($i['title']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </details>
    <?php endif; ?>
  </section>
</div>

<div class="grid grid--2">
  <section class="card card--flush">
    <h2>Vânzări pe zile <small>ultimele 14 zile</small></h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Zi</th><th class="num">Comenzi</th><th class="num">Vânzări</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($daily, true) as $d => $v): ?>
        <tr><td><?= e(date_ro($d, true, false)) ?></td><td class="num"><?= $v['n'] ?></td><td class="num"><?= e(money($v['total'])) ?></td>
          <td style="width:35%"><div class="bar"><span style="width:<?= (int)round($v['total'] * 100 / $maxDaily) ?>%"></span></div></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

  <section class="card card--flush">
    <h2>Vânzări pe produse <small>ultimele 30 de zile</small></h2>
    <?php if (!$products): ?><p class="empty">Încă nu există vânzări.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Produs</th><th class="num">Cantitate</th><th class="num">Valoare</th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr><td><?= e($p['name']) ?></td><td class="num"><?= e(qty_fmt($p['qty'])) ?></td><td class="num"><?= e(money((int)$p['total'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>

<section class="card card--flush">
  <h2>Ultimele comenzi</h2>
  <?php if (!$recent): ?><p class="empty">Nicio comandă deocamdată.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Comandă</th><th>Client</th><th>Ridicare / livrare</th><th>Status</th><th>Plată</th><th class="num">Total</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $o): ?>
      <tr>
        <td><a href="<?= e(admin_url('comenzi/' . $o['id'])) ?>"><strong><?= e($o['number']) ?></strong></a><span class="sub"><?= e(dmy($o['created_at'])) ?></span></td>
        <td><?= e($o['customer_name']) ?><span class="sub"><?= e($o['customer_phone']) ?></span></td>
        <td class="nowrap"><?= e(Orders::whenLabel($o, true)) ?><span class="sub"><?= $o['fulfillment'] === 'delivery' ? 'livrare' : 'ridicare' ?></span></td>
        <td><?= status_badge($o['status']) ?></td>
        <td><?= pay_badge($o['payment_status']) ?></td>
        <td class="num"><?= e(money((int)$o['total_cents'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
