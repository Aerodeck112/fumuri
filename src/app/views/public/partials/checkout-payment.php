<?php
/** Metodele de plata disponibile. @var array $methods @var string $method @var array $quote */
use Fumuri\Core\Settings;

$phone = (string)Settings::get('business.phone', '');
?>
<?php if (!$methods): ?>
  <p class="notice notice--error"><?= e(t('checkout.no_methods')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
<?php else: ?>
<div class="choices">
  <?php foreach ($methods as $m): ?>
  <label class="choice">
    <input type="radio" name="payment_method" value="<?= e($m) ?>"<?= $m === $method ? ' checked' : '' ?> data-recalc required>
    <span>
      <strong><?= e(t('pay.method.' . $m)) ?></strong>
      <small>
        <?php if ($m === 'card' && Settings::get('pay.mode') === 'deposit'): ?>
          <?= e(t('pay.hint.card_deposit', ['n' => Settings::int('pay.deposit_percent', 30)])) ?>
        <?php else: ?>
          <?= e(t('pay.hint.' . $m)) ?>
        <?php endif; ?>
      </small>
    </span>
  </label>
  <?php endforeach; ?>
</div>
<?php endif; ?>
