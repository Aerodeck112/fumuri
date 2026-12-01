<?php
/**
 * Control "cantitate + adauga in cos".
 * @var array $p produs  @var ?int $campaignId  @var bool $compact  @var ?float $remaining
 */
use Fumuri\Services\Catalog;

$step = (float)$p['qty_step'];
$min = max($step, (float)$p['min_qty']);
$max = $p['max_qty'] !== null && (float)$p['max_qty'] > 0 ? (float)$p['max_qty'] : null;
if (($remaining ?? null) !== null) {
    $max = $max === null ? (float)$remaining : min($max, (float)$remaining);
}
$compact = !empty($compact);
$decimals = fmod($step, 1.0) !== 0.0;
?>
<form class="add<?= $compact ? ' add--compact' : '' ?>" data-add data-product="<?= (int)$p['id'] ?>"<?= !empty($campaignId) ? ' data-campaign="' . (int)$campaignId . '"' : '' ?> data-name="<?= e($p['name']) ?>" data-price="<?= e(number_format((int)$p['price_cents'] / 100, 2, '.', '')) ?>" data-category="<?= e($p['category_name'] ?? '') ?>">
  <?php if (!$compact): ?>
  <div class="stepper" data-stepper data-step="<?= e((string)$step) ?>" data-min="<?= e((string)$min) ?>"<?= $max !== null ? ' data-max="' . e((string)$max) . '"' : '' ?>>
    <button type="button" data-dec aria-label="<?= e(t('cart.less')) ?>">−</button>
    <input type="text" inputmode="<?= $decimals ? 'decimal' : 'numeric' ?>" name="qty" value="<?= e(qty_fmt($min)) ?>" aria-label="<?= e(t('cart.qty')) ?> – <?= e($p['name']) ?>" autocomplete="off">
    <button type="button" data-inc aria-label="<?= e(t('cart.more')) ?>">+</button>
    <span class="stepper__unit"><?= e(Catalog::unitLabel($p)) ?></span>
  </div>
  <button class="btn btn--primary" type="submit"><?= e(t('cart.add')) ?></button>
  <?php else: ?>
  <button class="add__quick" type="submit" aria-label="<?= e(t('cart.add_named', ['name' => $p['name']])) ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
  </button>
  <?php endif; ?>
</form>
