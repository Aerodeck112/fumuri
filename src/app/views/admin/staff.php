<?php
use Fumuri\Services\Orders;

$nextAction = ['new' => ['preparing', 'Începe pregătirea'], 'confirmed' => ['preparing', 'Începe pregătirea'], 'preparing' => ['ready', 'Gata'], 'ready' => ['completed', 'Predată clientului']];
$isToday = $day === date('Y-m-d');
?>
<div data-refresh="60"></div>
<div class="day-nav">
  <strong><?= e(date_ro($day, true, false)) ?></strong>
  <span class="badge"><?= (int)$count ?> în lucru</span>
  <span class="badge badge--completed"><?= (int)$done ?> predate</span>
  <span style="flex:1"></span>
  <?php foreach ($upcoming as $u): ?>
    <a class="btn btn--sm<?= $u['pickup_day'] === $day ? ' btn--dark' : '' ?>" href="<?= e(admin_url('azi', ['zi' => $u['pickup_day']])) ?>"><?= $u['pickup_day'] === date('Y-m-d') ? 'Azi' : e(date('d.m', strtotime($u['pickup_day']))) ?> (<?= (int)$u['n'] ?>)</a>
  <?php endforeach; ?>
  <?php if (!$isToday): ?><a class="btn btn--sm" href="<?= e(admin_url('azi')) ?>">Azi</a><?php endif; ?>
  <a class="btn btn--sm" href="<?= e(admin_url('azi', ['zi' => $day] + ($showDone ? [] : ['toate' => '1']))) ?>"><?= $showDone ? 'Ascunde predatele' : 'Arată și predatele' ?></a>
</div>

<?php if (!$groups): ?>
  <div class="card"><p class="empty" style="font-size:19px">Nicio comandă în lucru pentru această zi.</p></div>
<?php endif; ?>

<?php foreach ($groups as $label => $orders): ?>
<h2 class="slot-head"><span><?= e($label) ?></span><span class="muted"><?= count($orders) ?> <?= count($orders) === 1 ? 'comandă' : 'comenzi' ?></span></h2>
<div class="tickets">
  <?php foreach ($orders as $o): $rest = (int)$o['total_cents'] - (int)$o['paid_cents']; ?>
  <article class="ticket ticket--<?= e($o['status']) ?>" id="c<?= (int)$o['id'] ?>">
    <div class="ticket__head">
      <span class="ticket__time"><?= e(time_hm($o['slot_start'])) ?></span>
      <span><?= status_badge($o['status']) ?></span>
    </div>
    <div>
      <strong><?= e($o['number']) ?></strong> · <?= e($o['customer_name']) ?><br>
      <a href="<?= e(tel_href($o['customer_phone'])) ?>"><?= e($o['customer_phone']) ?></a>
      <?php if ($o['fulfillment'] === 'delivery'): ?><br><span class="badge badge--confirmed">LIVRARE</span> <?= e($o['delivery_address']) ?>, <?= e($o['delivery_city']) ?><?php endif; ?>
    </div>
    <ul class="ticket__items">
      <?php foreach ($o['items'] as $it): ?>
      <li><b><?= e(qty_label($it['qty'], $it['unit_type'] ?? null)) ?> ×</b> <?= e($it['name']) ?>
        <?php foreach ($it['option_items'] as $op): ?><small>+ <?= e($op['name']) ?></small><?php endforeach; ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($o['notes']): ?><p class="ticket__note"><?= nl2br(e($o['notes'])) ?></p><?php endif; ?>
    <div class="ticket__foot">
      <span><?php if ($rest > 0): ?><strong>De încasat: <?= e(money($rest)) ?></strong><?php else: ?><span class="badge badge--pay-paid">Achitată</span><?php endif; ?></span>
      <?php if (isset($nextAction[$o['status']])): [$to, $label2] = $nextAction[$o['status']]; ?>
      <form method="post" action="<?= e(admin_url('azi/' . $o['id'] . '/status')) ?>"<?= $to === 'completed' && $rest > 0 ? ' data-confirm="Comanda are de încasat ' . e(money($rest)) . '. Ai încasat suma și predai comanda?"' : '' ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="status" value="<?= e($to) ?>"><input type="hidden" name="zi" value="<?= e($day) ?>">
        <button class="btn btn--lg <?= $to === 'ready' ? 'btn--primary' : 'btn--dark' ?> btn--block" type="submit"><?= e($label2) ?></button>
      </form>
      <?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endforeach; ?>
