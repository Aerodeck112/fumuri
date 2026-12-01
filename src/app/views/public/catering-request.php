<?php
use Fumuri\Core\Settings;
use Fumuri\Services\Catering;

$phone = (string)Settings::get('business.phone', '');
$first = explode(' ', trim((string)$r['customer_name']))[0] ?? '';
?>
<div class="wrap order-page">
  <header class="order-head">
    <p class="order-head__num"><?= e(Catering::eventLabel($r)) ?> · <?= e(date_ro($r['day'])) ?> · <?= (int)$r['guests'] ?> <?= e(mb_strtolower(t('res.guests'))) ?></p>
    <h1 class="h-display"><?= e(t('cat.h.' . $r['status'], ['name' => $first])) ?></h1>
    <p><?= e(t('cat.p.' . $r['status'], ['email' => $r['customer_email']])) ?></p>
    <?php if ($r['status'] === 'offered'): ?>
    <p class="order-when"><?= e(t('cat.offer_price')) ?>: <strong><?= e(money((int)$r['offer_cents'])) ?></strong></p>
    <?php if ($r['offer_note']): ?><p><?= nl2br(e($r['offer_note'])) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('/catering/' . $r['token'] . '/raspuns')) ?>" class="hero__actions" style="margin-top:1.4rem">
      <button class="btn btn--primary btn--lg" type="submit" name="answer" value="accept"><?= e(t('cat.accept')) ?></button>
      <button class="btn btn--ghost btn--lg" type="submit" name="answer" value="decline"><?= e(t('cat.decline')) ?></button>
    </form>
    <?php elseif ($r['offer_cents'] !== null && in_array($r['status'], ['accepted', 'completed'], true)): ?>
    <p class="order-when"><?= e(t('cat.offer_price')) ?>: <strong><?= e(money((int)$r['offer_cents'])) ?></strong></p>
    <?php if ($r['offer_note']): ?><p><?= nl2br(e($r['offer_note'])) ?></p><?php endif; ?>
    <?php endif; ?>
  </header>
  <div class="order-grid">
    <section class="order-card">
      <h2><?= e(t('cat.step_menu')) ?></h2>
      <?php if ($items): ?>
      <ul class="mini-lines mini-lines--lg">
        <?php foreach ($items as $it): ?><li><span><?= e(qty_fmt($it['qty'])) ?> × <?= e($it['name']) ?><?= $it['size'] !== '' ? ' <small class="inline">' . e($it['size']) . '</small>' : '' ?></span><strong><?= e(money((int)$it['line_cents'])) ?></strong></li><?php endforeach; ?>
      </ul>
      <dl class="totals"><div class="totals__total"><dt><?= e(t('cat.estimate')) ?></dt><dd><?= e(money((int)$r['estimate_cents'])) ?></dd></div></dl>
      <p class="totals__vat"><?= e(t('cat.estimate_note')) ?></p>
      <?php else: ?><p><?= e(t('cat.no_items')) ?></p><?php endif; ?>
      <?php if ($r['notes']): ?><h2><?= e(t('cat.notes')) ?></h2><p><?= nl2br(e($r['notes'])) ?></p><?php endif; ?>
    </section>
    <section class="order-card">
      <h2><?= e(t('cat.step_event')) ?></h2>
      <p><?= e(Catering::eventLabel($r)) ?><br><?= e(date_ro($r['day'])) ?><br><?= (int)$r['guests'] ?> <?= e(mb_strtolower(t('res.guests'))) ?><br><?= e($r['fulfillment'] === 'delivery' ? t('cat.delivery') . ': ' . $r['address'] : t('checkout.f.pickup')) ?></p>
      <h2><?= e(t('order.contact')) ?></h2>
      <p><?= e($r['customer_name']) ?><?= $r['company'] ? '<br>' . e($r['company']) : '' ?><br><?= e($r['customer_phone']) ?><br><?= e($r['customer_email']) ?></p>
    </section>
  </div>
  <p class="order-help"><?= e(t('res.help')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
</div>
