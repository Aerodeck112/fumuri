<?php
use Fumuri\Services\Orders;

$qs = static fn(array $extra = []) => array_merge($query, $extra);
?>
<form class="filters" method="get" action="<?= e(admin_url('comenzi')) ?>">
  <div class="field"><label for="q">Caută</label><input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Număr, nume, telefon, email"></div>
  <div class="field"><label for="status">Status</label>
    <select id="status" name="status">
      <option value="">Toate</option>
      <option value="active"<?= $f['status'] === 'active' ? ' selected' : '' ?>>În lucru (toate)</option>
      <?php foreach (Orders::STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="plata">Plată</label>
    <select id="plata" name="plata">
      <option value="">Toate</option>
      <?php foreach (Orders::PAYMENT_STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['plata'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="de_la">Ridicare de la</label><input type="date" id="de_la" name="de_la" value="<?= e($f['de_la']) ?>"></div>
  <div class="field"><label for="pana_la">până la</label><input type="date" id="pana_la" name="pana_la" value="<?= e($f['pana_la']) ?>"></div>
  <?php if ($campaigns): ?>
  <div class="field"><label for="campanie">Campanie</label>
    <select id="campanie" name="campanie"><option value="">Toate</option>
      <?php foreach ($campaigns as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $f['campanie'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></div>
  <?php endif; ?>
  <button class="btn btn--dark" type="submit">Filtrează</button>
  <?php if ($query): ?><a class="btn" href="<?= e(admin_url('comenzi')) ?>">Resetează</a><?php endif; ?>
</form>

<div class="toolbar">
  <p><strong><?= (int)$total ?></strong> <?= $total === 1 ? 'comandă' : 'comenzi' ?>, valoare <strong><?= e(money($sum)) ?></strong> <span class="muted small">(fără cele anulate, expirate sau neplătite)</span></p>
  <span class="spacer"></span>
  <a class="btn btn--sm" href="<?= e(admin_url('comenzi/centralizator', ['zi' => $f['zi'] ?: ($f['de_la'] ?: date('Y-m-d'))])) ?>">Centralizator zilnic</a>
  <a class="btn btn--sm" href="<?= e(admin_url('comenzi/productie', $f['de_la'] ? ['zi' => $f['de_la']] : [])) ?>">Listă de producție</a>
  <a class="btn btn--sm" href="<?= e(admin_url('comenzi/export', $query)) ?>">Exportă CSV</a>
</div>

<section class="card card--flush">
  <?php if (!$rows): ?>
    <p class="empty">Nicio comandă pentru filtrele alese.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Comandă</th><th>Ridicare / livrare</th><th>Client</th><th>Produse</th><th>Status</th><th>Plată</th><th class="num">Total</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $o): ?>
      <tr>
        <td><a href="<?= e(admin_url('comenzi/' . $o['id'])) ?>"><strong><?= e($o['number']) ?></strong></a><span class="sub"><?= e(dmy($o['created_at'])) ?></span></td>
        <td class="nowrap"><strong><?= e(date('d.m', strtotime($o['pickup_day']))) ?></strong> <?= e(time_hm($o['slot_start'])) ?>–<?= e(time_hm($o['slot_end'])) ?><span class="sub"><?= $o['fulfillment'] === 'delivery' ? 'livrare' : 'ridicare' ?></span></td>
        <td><?= e($o['customer_name']) ?><span class="sub"><a href="<?= e(tel_href($o['customer_phone'])) ?>"><?= e($o['customer_phone']) ?></a></span></td>
        <td class="small"><?= e(excerpt(str_replace('.000', '', (string)$o['items_text']), 110)) ?><?php if ($o['notes']): ?><span class="sub">📝 <?= e(excerpt($o['notes'], 70)) ?></span><?php endif; ?></td>
        <td><?= status_badge($o['status']) ?></td>
        <td><?= pay_badge($o['payment_status']) ?><span class="sub"><?= e(Orders::METHODS[$o['payment_method']] ?? '') ?></span></td>
        <td class="num"><strong><?= e(money((int)$o['total_cents'])) ?></strong></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php if ($pages > 1): ?>
<nav class="toolbar" aria-label="Pagini">
  <?php if ($page > 1): ?><a class="btn btn--sm" href="<?= e(admin_url('comenzi', $qs(['pagina' => $page - 1]))) ?>">← Mai noi</a><?php endif; ?>
  <span class="muted">Pagina <?= (int)$page ?> din <?= (int)$pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn--sm" href="<?= e(admin_url('comenzi', $qs(['pagina' => $page + 1]))) ?>">Mai vechi →</a><?php endif; ?>
</nav>
<?php endif; ?>
