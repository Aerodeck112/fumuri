<?php
use Fumuri\Controllers\CheckoutController;
use Fumuri\Core\Settings;
use Fumuri\Core\View;

$err = static fn(string $k): string => isset($errors[$k]) ? '<p class="field-error" id="err-' . e($k) . '">' . e($errors[$k]) . '</p>' : '';
$inv = static fn(string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . e($k) . '"' : '';
$ctx = compact('summary', 'fulfillments', 'fulfillment', 'methods', 'method', 'days', 'quote', 'old', 'club');
$campaign = $summary['campaign'];
?>
<div class="wrap checkout">
  <h1 class="h-display"><?= e(t('checkout.title')) ?></h1>
  <?php if ($campaign): ?><p class="cart-context"><?= e(t('cart.context', ['name' => $campaign['name']])) ?></p><?php endif; ?>

  <?php if (isset($errors['cart'])): ?><p class="notice notice--error" role="alert"><?= e($errors['cart']) ?></p><?php endif; ?>
  <?php if (isset($errors['coupon'])): ?><p class="notice notice--error" role="alert"><?= e($errors['coupon']) ?></p><?php endif; ?>

  <form class="checkout__grid" method="post" action="<?= e(url('/comanda')) ?>" id="formular" data-checkout novalidate>
    <?= csrf_field() ?>
    <div class="checkout__main">

      <?php if (count($fulfillments) > 1): ?>
      <fieldset class="step">
        <legend><?= e(t('checkout.step_fulfillment')) ?></legend>
        <div class="choices">
          <?php foreach ($fulfillments as $f): ?>
          <label class="choice">
            <input type="radio" name="fulfillment" value="<?= e($f) ?>"<?= $f === $fulfillment ? ' checked' : '' ?> data-recalc>
            <span><strong><?= e(t('checkout.f.' . $f)) ?></strong><small><?= e(t('checkout.f.' . $f . '_hint')) ?></small></span>
          </label>
          <?php endforeach; ?>
        </div>
        <?= $err('fulfillment') ?>
      </fieldset>
      <?php else: ?>
      <input type="hidden" name="fulfillment" value="<?= e($fulfillment) ?>">
      <?php endif; ?>

      <fieldset class="step" data-delivery-fields<?= $fulfillment === 'delivery' ? '' : ' hidden' ?>>
        <legend><?= e(t('checkout.step_address')) ?></legend>
        <?php if (Settings::get('delivery.zone_note')): ?><p class="step__hint"><?= e((string)Settings::get('delivery.zone_note')) ?></p><?php endif; ?>
        <div class="field">
          <label for="f-address"><?= e(t('checkout.address')) ?></label>
          <input id="f-address" name="address" type="text" autocomplete="street-address" maxlength="255" value="<?= e($old['address'] ?? '') ?>"<?= $inv('address') ?>>
          <?= $err('address') ?>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="f-city"><?= e(t('checkout.city')) ?></label>
            <input id="f-city" name="city" type="text" autocomplete="address-level2" maxlength="100" value="<?= e($old['city'] ?? (string)Settings::get('business.city', '')) ?>"<?= $inv('city') ?>>
            <?= $err('city') ?>
          </div>
          <div class="field">
            <label for="f-dnotes"><?= e(t('checkout.delivery_notes')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label>
            <input id="f-dnotes" name="delivery_notes" type="text" maxlength="255" value="<?= e($old['delivery_notes'] ?? '') ?>">
          </div>
        </div>
      </fieldset>

      <fieldset class="step">
        <legend data-when-legend><?= e($fulfillment === 'delivery' ? t('checkout.step_when_delivery') : t('checkout.step_when')) ?></legend>
        <div data-slots>
          <?= View::partial('public/partials/checkout-slots', $ctx) ?>
        </div>
        <?= $err('slot') ?>
      </fieldset>

      <fieldset class="step">
        <legend><?= e(t('checkout.step_contact')) ?></legend>
        <div class="field">
          <label for="f-name"><?= e(t('checkout.name')) ?></label>
          <input id="f-name" name="name" type="text" autocomplete="name" required maxlength="150" value="<?= e($old['name'] ?? '') ?>"<?= $inv('name') ?>>
          <?= $err('name') ?>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="f-phone"><?= e(t('checkout.phone')) ?></label>
            <input id="f-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" required maxlength="30" value="<?= e($old['phone'] ?? '') ?>" placeholder="07xx xxx xxx"<?= $inv('phone') ?>>
            <?= $err('phone') ?>
          </div>
          <div class="field">
            <label for="f-email"><?= e(t('checkout.email')) ?></label>
            <input id="f-email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($old['email'] ?? '') ?>"<?= $inv('email') ?>>
            <p class="field-hint"><?= e(t('checkout.email_hint')) ?></p>
            <?= $err('email') ?>
          </div>
        </div>
        <div class="field">
          <label for="f-notes"><?= e(t('checkout.notes')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label>
          <textarea id="f-notes" name="notes" rows="3" maxlength="1000"><?= e($old['notes'] ?? '') ?></textarea>
        </div>
      </fieldset>

      <fieldset class="step">
        <legend><?= e(t('checkout.step_payment')) ?></legend>
        <div data-payment>
          <?= View::partial('public/partials/checkout-payment', $ctx) ?>
        </div>
        <?= $err('payment_method') ?>
      </fieldset>
    </div>

    <aside class="checkout__side" aria-label="<?= e(t('cart.summary')) ?>">
      <h2><?= e(t('checkout.your_order')) ?></h2>
      <ul class="mini-lines">
        <?php foreach ($summary['lines'] as $l): ?>
        <li>
          <span><?= e(qty_label($l['qty'], $l['product']['unit_type'])) ?> × <?= e($l['product']['name']) ?>
            <?php foreach ($l['options'] as $o): ?><small>+ <?= e($o['name']) ?></small><?php endforeach; ?>
          </span>
          <strong><?= e(money($l['total_cents'])) ?></strong>
        </li>
        <?php endforeach; ?>
      </ul>
      <a class="textlink" href="<?= e(url('/cos')) ?>"><?= e(t('checkout.edit_cart')) ?></a>
      <div data-totals>
        <?= View::partial('public/partials/checkout-totals', $ctx) ?>
      </div>

      <div class="consents">
        <label class="check">
          <input type="checkbox" name="terms" value="1" required<?= !empty($old['terms']) ? ' checked' : '' ?><?= $inv('terms') ?>>
          <span><?= e(t('checkout.terms_a')) ?> <a href="<?= e(url('/termeni-si-conditii')) ?>" target="_blank" rel="noopener"><?= e(t('checkout.terms_link')) ?></a> <?= e(t('checkout.terms_b')) ?> <a href="<?= e(url('/politica-de-confidentialitate')) ?>" target="_blank" rel="noopener"><?= e(t('checkout.privacy_link')) ?></a>.</span>
        </label>
        <?= $err('terms') ?>
        <label class="check">
          <input type="checkbox" name="marketing" value="1"<?= !empty($old['marketing']) ? ' checked' : '' ?>>
          <span><?= e(t('checkout.marketing')) ?></span>
        </label>
        <?php if (!empty($club['enabled']) && empty($club['member'])): ?>
        <label class="check">
          <input type="checkbox" name="club_join" value="1"<?= !empty($old['club_join']) ? ' checked' : '' ?>>
          <span><?= e(t('club.checkout.join_a')) ?> <a href="<?= e(url('/club')) ?>" target="_blank" rel="noopener">FUMURI Club</a> <?= e(t('club.checkout.join_b')) ?> <a href="<?= e(url('/regulament-fumuri-club')) ?>" target="_blank" rel="noopener"><?= e(t('club.rules_link')) ?></a>.</span>
        </label>
        <?php endif; ?>
      </div>

      <button class="btn btn--primary btn--block btn--lg" type="submit" data-submit><?= e(CheckoutController::submitLabelFor($ctx)) ?></button>
      <p class="checkout__legal"><?= e(t('checkout.obligation')) ?> <a href="<?= e(url('/anulare-si-rambursare')) ?>" target="_blank" rel="noopener"><?= e(t('checkout.cancel_link')) ?></a>.</p>
    </aside>
  </form>
</div>
<script type="application/json" data-checkout-items><?= View::json([
    'value' => $quote['total_cents'] / 100,
    'items' => array_map(static fn($l) => ['item_id' => (string)$l['product']['id'], 'item_name' => $l['product']['name'], 'item_category' => (string)$l['product']['category_name'], 'price' => ($l['unit_cents'] + $l['options_cents']) / 100, 'quantity' => $l['qty']], $summary['lines']),
]) ?></script>
