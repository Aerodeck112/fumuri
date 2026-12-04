<div class="day-nav no-print">
  <form method="get" action="<?= e(admin_url('comenzi/productie')) ?>" class="filters" style="margin:0">
    <div class="field"><label for="zi">Ziua</label><input type="date" id="zi" name="zi" value="<?= e($day) ?>"></div>
    <button class="btn btn--dark" type="submit">Afișează</button>
  </form>
  <?php foreach ($days as $d): ?>
    <a class="btn btn--sm<?= $d['pickup_day'] === $day ? ' btn--dark' : '' ?>" href="<?= e(admin_url('comenzi/productie', ['zi' => $d['pickup_day']])) ?>"><?= e(date('d.m', strtotime($d['pickup_day']))) ?> (<?= (int)$d['n'] ?>)</a>
  <?php endforeach; ?>
  <span style="flex:1"></span>
  <button class="btn" type="button" data-print>Tipărește lista</button>
</div>

<section class="card card--flush">
  <h2>De pregătit pentru <?= e(date_ro($day)) ?> <small><?= (int)$orders ?> <?= $orders === 1 ? 'comandă' : 'comenzi' ?></small></h2>
  <?php if (!$totals): ?>
    <p class="empty">Nicio comandă de pregătit în această zi.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Produs</th><th>Categorie</th><th class="num">Cantitate totală</th><th class="num">În câte comenzi</th></tr></thead>
    <tbody>
    <?php foreach ($totals as $t): ?>
      <tr>
        <td><strong style="font-size:18px"><?= e($t['name']) ?></strong><?= $t['weight_grams'] ? ' <span class="muted small">' . (int)$t['weight_grams'] . ' g</span>' : '' ?>
          <?php if ($t['option_names']): ?><span class="sub">+ <?= e(implode(', ', $t['option_names'])) ?></span><?php endif; ?></td>
        <td class="muted"><?= e($t['category']) ?></td>
        <td class="num"><strong style="font-size:22px"><?= e(qty_fmt($t['qty'])) ?></strong> <?= e((string)$t['unit_label']) ?></td>
        <td class="num"><?= (int)$t['orders'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php if ($slots): ?>
<section class="card">
  <h2>Pe intervale orare</h2>
  <?php foreach ($slots as $label => $rows): ?>
  <h3 class="slot-head"><span><?= e($label) ?></span></h3>
  <ul class="ticket__items">
    <?php foreach ($rows as $r): ?><li><b><?= e(qty_label($r['qty'], $r['unit_type'] ?? null)) ?> ×</b> <?= e($r['name']) ?></li><?php endforeach; ?>
  </ul>
  <?php endforeach; ?>
</section>
<?php endif; ?>
