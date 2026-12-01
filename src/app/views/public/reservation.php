<?php
use Fumuri\Core\Settings;
use Fumuri\Services\Reservations;

$phone = (string)Settings::get('business.phone', '');
$first = explode(' ', trim((string)$r['customer_name']))[0] ?? '';
?>
<div class="wrap order-page">
  <header class="order-head">
    <p class="order-head__num"><?= e(Reservations::kindLabel($r)) ?></p>
    <h1 class="h-display"><?= e(t('res.h.' . $r['status'], ['name' => $first])) ?></h1>
    <p><?= e(t('res.p.' . $r['status'], ['email' => $r['customer_email']])) ?></p>
  </header>
  <div class="order-grid">
    <section class="order-card">
      <h2><?= e(t('res.when')) ?></h2>
      <p class="order-when"><?= e(date_ro($r['day'])) ?><br><strong><?= e(time_hm($r['time'])) ?></strong></p>
      <h2><?= e(t('res.guests')) ?></h2>
      <p><?= (int)$r['guests'] ?></p>
      <?php if ($r['notes']): ?><h2><?= e(t('res.notes')) ?></h2><p><?= nl2br(e($r['notes'])) ?></p><?php endif; ?>
      <?php if ($r['admin_note'] && in_array($r['status'], ['confirmed', 'declined'], true)): ?><h2><?= e(t('res.from_us')) ?></h2><p><?= nl2br(e($r['admin_note'])) ?></p><?php endif; ?>
    </section>
    <section class="order-card">
      <h2><?= e(t('order.contact')) ?></h2>
      <p><?= e($r['customer_name']) ?><br><?= e($r['customer_phone']) ?><br><?= e($r['customer_email']) ?></p>
      <?php if ($canCancel): ?>
      <form method="post" action="<?= e(url('/rezervari/' . $r['token'] . '/anuleaza')) ?>" data-confirm="<?= e(t('res.cancel_confirm')) ?>">
        <button class="btn btn--ghost" type="submit"><?= e(t('res.cancel')) ?></button>
      </form>
      <?php endif; ?>
    </section>
  </div>
  <p class="order-help"><?= e(t('res.help')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
</div>
