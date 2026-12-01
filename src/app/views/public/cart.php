<?php
use Fumuri\Core\View;
use Fumuri\Services\Catalog;

$campaign = $summary['campaign'];
?>
<div class="wrap cart-page" data-cart-page>
  <h1 class="h-display"><?= e(t('cart.title')) ?></h1>

  <?php if ($summary['removed']): ?>
  <p class="notice"><?= e(t('cart.removed', ['names' => implode(', ', $summary['removed'])])) ?></p>
  <?php endif; ?>

  <div class="cart-empty" data-cart-empty<?= $summary['lines'] ? ' hidden' : '' ?>>
    <p><?= e(t('cart.empty_long')) ?></p>
    <?php $visible = \Fumuri\Services\Campaigns::visible(); ?>
    <?php foreach ($visible as $c): if (!\Fumuri\Services\Campaigns::isOpen($c)) { continue; } ?>
    <a class="btn btn--primary" href="<?= e(url('/' . $c['slug'] . '/')) ?>#platouri"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
    <a class="btn btn--ghost" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a>
  </div>

  <div class="cart-grid" data-cart-full<?= $summary['lines'] ? '' : ' hidden' ?>>
    <section aria-label="<?= e(t('cart.items')) ?>">
      <?php if ($campaign): ?>
      <p class="cart-context"><?= e(t('cart.context', ['name' => $campaign['name']])) ?></p>
      <?php endif; ?>
      <div data-cart-lines aria-live="polite"></div>

      <?php if ($extras): ?>
      <section class="cart-extras" aria-labelledby="h-cart-extras">
        <h2 id="h-cart-extras"><?= e(t('cart.extras_title')) ?></h2>
        <ul class="extras">
          <?php foreach ($extras as $p): ?>
          <li class="extra">
            <div><strong><?= e($p['name']) ?></strong><span><?= Catalog::sizeLabel($p) !== '' ? e(Catalog::sizeLabel($p)) . ', ' : '' ?><?= e(money((int)$p['price_cents'])) ?></span></div>
            <?= View::partial('public/partials/add', ['p' => $p, 'campaignId' => $summary['campaign_id'], 'compact' => true]) ?>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
    </section>

    <aside class="cart-side" aria-label="<?= e(t('cart.summary')) ?>">
      <form class="coupon" data-coupon-form>
        <label for="coupon-code"><?= e(t('cart.coupon_label')) ?></label>
        <div class="coupon__row">
          <input id="coupon-code" name="code" type="text" autocomplete="off" autocapitalize="characters" maxlength="40" value="<?= e($summary['coupon'] ?? '') ?>">
          <button class="btn btn--ghost" type="submit"><?= e(t('cart.coupon_apply')) ?></button>
        </div>
        <p class="field-error" data-coupon-error hidden></p>
      </form>
      <dl class="totals" data-cart-totals></dl>
      <p class="cart-side__note"><?= e(t('cart.totals_note')) ?></p>
      <a class="btn btn--primary btn--block btn--lg" href="<?= e(url('/comanda')) ?>"><?= e(t('cart.checkout')) ?></a>
    </aside>
  </div>
</div>
<script type="application/json" data-cart-initial><?= View::json($cart) ?></script>
