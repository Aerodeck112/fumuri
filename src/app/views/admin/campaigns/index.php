<?php
use Fumuri\Services\Campaigns;

$now = now();
$today = date('Y-m-d');
?>
<div class="toolbar">
  <p class="muted">O campanie are pagina ei pe site, cu produse, termen-limită și zile de ridicare proprii.</p>
  <span class="spacer"></span>
  <a class="btn btn--primary" href="<?= e(admin_url('campanii/nou')) ?>">Campanie nouă</a>
</div>

<section class="card card--flush">
  <?php if (!$rows): ?>
    <p class="empty">Nu există nicio campanie. Creează prima campanie cu butonul „Campanie nouă”.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Campanie</th><th>Temă</th><th>Stare</th><th>Vizibilă</th><th>Termen-limită comenzi</th><th>Ridicare</th><th class="num">Produse</th><th class="num">Comenzi</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $c):
        $active = (int)$c['is_active'] === 1;
        $inWindow = (!$c['visible_from'] || $c['visible_from'] <= $now) && (!$c['visible_until'] || $c['visible_until'] >= $now);
        $deadlinePast = $c['order_deadline'] && strtotime($c['order_deadline']) < time();
        $pickupPast = $c['pickup_until'] && $c['pickup_until'] < $today; ?>
      <tr>
        <td><a href="<?= e(admin_url('campanii/' . $c['id'])) ?>"><strong><?= e($c['name']) ?></strong></a>
          <span class="sub"><a href="<?= e(url('/' . $c['slug'] . '/', [], 'ro')) ?>" target="_blank" rel="noopener">/<?= e($c['slug']) ?>/</a><?= $active && $inWindow ? '' : ' <span class="muted">(pagina nu este vizibilă acum)</span>' ?></span></td>
        <td><?= e(Campaigns::themeLabel((string)$c['theme'])) ?></td>
        <td><?= yesno($active, 'Activă', 'Inactivă') ?>
          <?php if ($active && !$inWindow): ?><span class="sub">în afara perioadei de vizibilitate</span>
          <?php elseif ($active): ?><span class="sub"><?= Campaigns::isOpen($c) ? 'primește comenzi' : 'nu mai primește comenzi' ?></span><?php endif; ?></td>
        <td class="small"><?php if (!$c['visible_from'] && !$c['visible_until']): ?><span class="muted">cât timp este activă</span><?php else: ?>
          <?= $c['visible_from'] ? 'de la ' . e(dmy($c['visible_from'])) : '' ?><?= $c['visible_from'] && $c['visible_until'] ? '<br>' : '' ?><?= $c['visible_until'] ? 'până la ' . e(dmy($c['visible_until'])) : '' ?><?php endif; ?></td>
        <td class="nowrap"><?php if ($c['order_deadline']): ?><?= e(dmy($c['order_deadline'])) ?><?= $deadlinePast ? '<span class="sub">a trecut</span>' : '' ?><?php else: ?><span class="badge badge--review">necompletat</span><?php endif; ?></td>
        <td class="nowrap"><?php if ($c['pickup_from'] && $c['pickup_until']): ?><?= e(dmy($c['pickup_from'], false)) ?> – <?= e(dmy($c['pickup_until'], false)) ?><?= $pickupPast ? '<span class="sub">a trecut</span>' : '' ?><?php else: ?><span class="badge badge--review">necompletat</span><?php endif; ?></td>
        <td class="num"><a href="<?= e(admin_url('campanii/' . $c['id'])) ?>#produse"><?= (int)$c['product_count'] ?></a><?php if ((int)$c['sellable_count'] !== (int)$c['product_count']): ?><span class="sub"><?= (int)$c['sellable_count'] ?> de vânzare</span><?php endif; ?></td>
        <td class="num"><?php if ((int)$c['order_count'] > 0): ?><a href="<?= e(admin_url('comenzi', ['campanie' => $c['id']])) ?>"><?= (int)$c['order_count'] ?></a><?php else: ?>0<?php endif; ?></td>
        <td class="actions">
          <a class="btn btn--sm" href="<?= e(admin_url('campanii/' . $c['id'])) ?>">Editează</a>
          <?= post_button(admin_url('campanii/' . $c['id'] . '/comuta'), $active ? 'Dezactivează' : 'Activează', $active ? ['confirm' => 'Dezactivezi campania „' . $c['name'] . '”? Pagina ei nu va mai fi vizibilă și nu se mai pot plasa comenzi.'] : []) ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
