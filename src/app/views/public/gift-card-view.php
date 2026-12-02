<?php
/** Pagina unui card cadou cumparat online. @var array $go @var ?array $card @var bool $clubOn */
use Fumuri\Services\Club;

$first = explode(' ', trim((string)$go['buyer_name']))[0] ?: (string)$go['buyer_name'];
?>
<div class="wrap order-page gift-view<?= $go['status'] === 'pending' ? ' order-head--pending_payment' : '' ?>">
  <header class="order-head">
    <p class="order-head__num"><?= e(t('gift.title')) ?> · <?= e(money((int)$go['amount_cents'])) ?></p>
    <?php if ($card): ?>
    <h1 class="h-display"><?= e(t('gift.paid_title', ['name' => $first])) ?></h1>
    <p><?= e(t('gift.paid_text', ['email' => $go['buyer_email']])) ?><?= $go['recipient_email'] && $go['recipient_email'] !== $go['buyer_email'] ? ' ' . e(t('gift.paid_recipient', ['email' => $go['recipient_email']])) : '' ?></p>
    <?php elseif ($go['status'] === 'pending'): ?>
    <h1 class="h-display"><?= e(t('gift.pending_title')) ?></h1>
    <p><?= e(t('gift.pending_text')) ?></p>
    <?php else: ?>
    <h1 class="h-display"><?= e(t('gift.' . ($go['status'] === 'refunded' ? 'refunded_title' : 'expired_title'))) ?></h1>
    <p><?= e(t('gift.' . ($go['status'] === 'refunded' ? 'refunded_text' : 'expired_text'))) ?></p>
    <p class="hero__actions"><a class="btn btn--primary" href="<?= e(url('/card-cadou')) ?>"><?= e(t('gift.again')) ?></a></p>
    <?php endif; ?>
  </header>

  <?php if ($card): ?>
  <section class="gift-card" aria-label="<?= e(t('gift.title')) ?>">
    <svg class="gift-card__logo" role="img" aria-label="FUMURI"><use href="<?= e(asset('img/brand.svg')) ?>#logo"/></svg>
    <p class="gift-card__label"><?= e(t('gift.title')) ?></p>
    <p class="gift-card__amount"><?= e(money((int)$card['amount_cents'])) ?></p>
    <?php if ($go['recipient_name']): ?><p class="gift-card__to"><?= e(t('gift.for', ['name' => $go['recipient_name']])) ?></p><?php endif; ?>
    <?php if ($go['message']): ?><p class="gift-card__msg"><?= nl2br(e($go['message'])) ?></p><?php endif; ?>
    <p class="gift-card__code-label"><?= e(t('club.gift_code')) ?></p>
    <p class="gift-card__code"><?= e(Club::formatGiftCode($card['code'])) ?></p>
    <p class="gift-card__meta">
      <?php if ($card['status'] === 'redeemed'): ?><?= e(t('club.coupon_used')) ?>
      <?php elseif ($card['status'] === 'void'): ?><?= e(t('gift.void')) ?>
      <?php elseif ($card['expires_at']): ?><?= e(t('club.coupon_valid', ['date' => date('d.m.Y', strtotime($card['expires_at']))])) ?><?php endif; ?>
      · <?= e(t('gift.from', ['name' => $go['buyer_name']])) ?>
    </p>
  </section>
  <div class="gift-view__actions">
    <button class="btn btn--primary" type="button" data-print><?= e(t('gift.print')) ?></button>
    <?php if ($clubOn): ?><a class="btn btn--ghost" href="<?= e(url('/club')) ?>"><?= e(t('gift.use')) ?></a><?php endif; ?>
  </div>
  <p class="order-help"><?= e(t('gift.how_3')) ?></p>
  <?php endif; ?>
</div>
