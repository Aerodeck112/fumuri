<?php /** Totalurile comenzii. @var array $quote @var string $method @var string $fulfillment @var array $club */
$member = $club['member'] ?? null; ?>
<dl class="totals">
  <div><dt><?= e(t('cart.subtotal')) ?></dt><dd><?= e(money($quote['subtotal_cents'])) ?></dd></div>
  <?php foreach ($quote['discounts'] as $d): ?>
  <div class="totals__discount"><dt><?= e($d['label']) ?><?= $d['type'] === 'percent' ? ' (' . (int)$d['value'] . '%)' : '' ?></dt><dd>−<?= e(money($d['amount'])) ?></dd></div>
  <?php endforeach; ?>
  <?php if ($fulfillment === 'delivery'): ?>
  <div><dt><?= e(t('checkout.delivery_fee')) ?></dt><dd><?= $quote['delivery_fee_cents'] > 0 ? e(money($quote['delivery_fee_cents'])) : e(t('checkout.free')) ?></dd></div>
  <?php endif; ?>
  <div class="totals__total"><dt><?= e(t('cart.total')) ?></dt><dd><?= e(money($quote['total_cents'])) ?></dd></div>
  <?php if ($quote['wallet_cents'] > 0): ?>
  <div class="totals__discount"><dt><?= e(t('club.checkout.wallet')) ?></dt><dd>−<?= e(money($quote['wallet_cents'])) ?></dd></div>
  <div class="totals__due"><dt><?= e(t('club.checkout.payable')) ?></dt><dd><?= e(money($quote['payable_cents'])) ?></dd></div>
  <?php endif; ?>
  <?php if ($method === 'card' && $quote['payment_mode'] === 'deposit' && $quote['due_later_cents'] > 0): ?>
  <div class="totals__due"><dt><?= e(t('checkout.due_now')) ?></dt><dd><?= e(money($quote['due_now_cents'])) ?></dd></div>
  <div><dt><?= e($fulfillment === 'delivery' ? t('checkout.due_later_delivery') : t('checkout.due_later')) ?></dt><dd><?= e(money($quote['due_later_cents'])) ?></dd></div>
  <?php endif; ?>
</dl>
<?php foreach ($quote['errors'] as $er): ?><p class="field-error"><?= e($er) ?></p><?php endforeach; ?>
<p class="totals__vat"><?= e(t('cart.vat_included')) ?></p>
<?php if ($member): ?>
<div class="club-box">
  <p class="club-box__title">FUMURI Club · <?= e($member['tier']) ?></p>
  <?php if ((int)$member['wallet_cents'] > 0): ?>
  <label class="check">
    <input type="checkbox" name="use_wallet" value="1" data-recalc<?= !empty($club['use_wallet']) ? ' checked' : '' ?>>
    <span><?= e(t('club.checkout.use_wallet', ['amount' => money((int)$member['wallet_cents'])])) ?></span>
  </label>
  <?php else: ?>
  <p class="club-box__note"><?= e(t('club.checkout.member', ['points' => (int)$member['points']])) ?></p>
  <?php endif; ?>
</div>
<?php endif; ?>
