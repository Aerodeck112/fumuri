<?php
use Fumuri\Core\Settings;
use Fumuri\Core\View;
use Fumuri\Services\Orders;

$phone = (string)Settings::get('business.phone', '');
$address = trim((string)Settings::get('business.address', ''));
$status = $o['status'];
$first = explode(' ', trim((string)$o['customer_name']))[0] ?? '';
$headline = match ($status) {
    'pending_payment' => t('order.h.pending'),
    'expired' => t('order.h.expired'),
    'cancelled' => t('order.h.cancelled'),
    'ready' => t('order.h.ready'),
    'completed' => t('order.h.completed'),
    default => t('order.h.confirmed', ['name' => $first]),
};
$flow = ['new', 'confirmed', 'preparing', 'ready', 'completed'];
$pos = array_search($status === 'confirmed' ? 'new' : $status, ['new', 'preparing', 'ready', 'completed'], true);
?>
<div class="wrap order-page">
  <header class="order-head order-head--<?= e($status) ?>">
    <p class="order-head__num"><?= e(t('order.number')) ?> <strong><?= e($o['number']) ?></strong></p>
    <h1 class="h-display"><?= e($headline) ?></h1>
    <?php if ($status === 'pending_payment'): ?>
      <p><?= e($canPay ? t('order.pending_text', ['time' => date('H:i', strtotime((string)$o['hold_expires_at']))]) : t('order.pending_wait')) ?></p>
      <?php if ($canPay): ?>
      <form method="post" action="<?= e(url('/comanda/' . $o['token'] . '/plateste')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn--primary btn--lg" type="submit"><?= e(t('order.pay_now', ['amount' => money((int)$o['due_now_cents'])])) ?></button>
      </form>
      <?php endif; ?>
    <?php elseif ($status === 'expired'): ?>
      <p><?= e(t('order.expired_text')) ?></p>
      <a class="btn btn--primary" href="<?= e(url('/')) ?>"><?= e(t('order.new_order')) ?></a>
    <?php elseif ($status === 'cancelled'): ?>
      <p><?= e(t('order.cancelled_text')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
    <?php else: ?>
      <p><?= e(t('order.confirmed_text', ['email' => $o['customer_email']])) ?></p>
    <?php endif; ?>
  </header>

  <?php if ($pos !== false): ?>
  <ol class="progress" aria-label="<?= e(t('order.progress')) ?>">
    <?php foreach (['new' => t('order.s.new'), 'preparing' => t('order.s.preparing'), 'ready' => $o['fulfillment'] === 'delivery' ? t('order.s.ready_delivery') : t('order.s.ready'), 'completed' => t('order.s.completed')] as $k => $label): $i = array_search($k, ['new', 'preparing', 'ready', 'completed'], true); ?>
    <li class="<?= $i < $pos ? 'is-done' : ($i === $pos ? 'is-current' : '') ?>"<?= $i === $pos ? ' aria-current="step"' : '' ?>><?= e($label) ?></li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>

  <div class="order-grid">
    <section class="order-card" aria-labelledby="h-when">
      <h2 id="h-when"><?= e($o['fulfillment'] === 'delivery' ? t('order.delivery') : t('order.pickup')) ?></h2>
      <p class="order-when"><?= e(date_ro($o['pickup_day'])) ?><?php if ($o['slot_start']): ?><br><strong><?= e(time_hm($o['slot_start'])) ?>–<?= e(time_hm($o['slot_end'])) ?></strong><?php endif; ?></p>
      <?php if ($o['fulfillment'] === 'delivery'): ?>
        <p><?= e($o['delivery_address']) ?>, <?= e($o['delivery_city']) ?><?= $o['delivery_notes'] ? '<br>' . e($o['delivery_notes']) : '' ?></p>
      <?php else: ?>
        <p>FUMURI<?= $address !== '' ? ', ' . e($address) : '' ?>, <?= e((string)Settings::get('business.city', '')) ?><?php if (Settings::get('business.maps_url')): ?><br><a href="<?= e((string)Settings::get('business.maps_url')) ?>" target="_blank" rel="noopener"><?= e(t('order.map')) ?></a><?php endif; ?></p>
      <?php endif; ?>
      <h2><?= e(t('order.payment')) ?></h2>
      <p><?= e(Orders::paymentInfo($o)) ?></p>
      <h2><?= e(t('order.contact')) ?></h2>
      <p><?= e($o['customer_name']) ?><br><?= e($o['customer_phone']) ?><br><?= e($o['customer_email']) ?></p>
      <?php if ($o['notes']): ?><h2><?= e(t('checkout.notes')) ?></h2><p><?= nl2br(e($o['notes'])) ?></p><?php endif; ?>
    </section>

    <section class="order-card" aria-labelledby="h-items">
      <h2 id="h-items"><?= e(t('order.items')) ?></h2>
      <ul class="mini-lines mini-lines--lg">
        <?php foreach ($items as $it): ?>
        <li>
          <span><?= e(qty_label($it['qty'], $it['unit_type'] ?? null)) ?> × <?= e($it['name']) ?><?= $it['weight_grams'] ? ' <small class="inline">' . (int)$it['weight_grams'] . ' g</small>' : '' ?>
            <?php foreach ($it['option_items'] as $op): ?><small>+ <?= e($op['name']) ?></small><?php endforeach; ?>
          </span>
          <strong><?= e(money((int)$it['line_total_cents'])) ?></strong>
        </li>
        <?php endforeach; ?>
      </ul>
      <dl class="totals">
        <div><dt><?= e(t('cart.subtotal')) ?></dt><dd><?= e(money((int)$o['subtotal_cents'])) ?></dd></div>
        <?php foreach (json_decode((string)$o['discounts'], true) ?: [] as $d): ?>
        <div class="totals__discount"><dt><?= e($d['label']) ?></dt><dd>−<?= e(money((int)$d['amount'])) ?></dd></div>
        <?php endforeach; ?>
        <?php if ((int)$o['delivery_fee_cents'] > 0): ?><div><dt><?= e(t('checkout.delivery_fee')) ?></dt><dd><?= e(money((int)$o['delivery_fee_cents'])) ?></dd></div><?php endif; ?>
        <div class="totals__total"><dt><?= e(t('cart.total')) ?></dt><dd><?= e(money((int)$o['total_cents'])) ?></dd></div>
        <?php if ((int)$o['paid_cents'] > 0 && (int)$o['paid_cents'] < (int)$o['total_cents']): ?>
        <div><dt><?= e(t('order.paid')) ?></dt><dd><?= e(money((int)$o['paid_cents'])) ?></dd></div>
        <div class="totals__due"><dt><?= e(t('order.rest')) ?></dt><dd><?= e(money((int)$o['total_cents'] - (int)$o['paid_cents'])) ?></dd></div>
        <?php endif; ?>
      </dl>
      <?php if (!empty($clubPoints)): ?><p class="totals__vat"><?= e(t('club.order_earn', ['n' => number_format((int)$clubPoints, 0, ',', '.')])) ?></p><?php endif; ?>
    </section>
  </div>

  <p class="order-help"><?= e(t('order.help')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
</div>
<?php if ($track): ?>
<script type="application/json" data-purchase data-ack="<?= e(url('/api/order/' . $o['token'] . '/tracked')) ?>"><?= View::json($track) ?></script>
<?php endif; ?>
