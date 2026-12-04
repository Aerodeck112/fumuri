<?php
use Fumuri\Core\Settings;
use Fumuri\Services\Catalog;

$size = Catalog::sizeLabel($p);
$serves = Catalog::servesLabel($p);
$parts = array_values(array_filter(array_map('trim', preg_split('/,(?![^(]*\))/', (string)$p['ingredients']) ?: [])));
$phone = (string)Settings::get('business.phone', '');
$step = (float)$p['qty_step'];
$min = max($step, (float)$p['min_qty']);
$max = $p['max_qty'] !== null && (float)$p['max_qty'] > 0 ? (float)$p['max_qty'] : null;
if ($available !== null) {
    $max = $max === null ? $available : min($max, $available);
}
?>
<nav class="crumbs wrap" aria-label="<?= e(t('a11y.breadcrumb')) ?>">
  <ol>
    <li><a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a></li>
    <?php if ($campaign): ?>
    <li><a href="<?= e(url('/' . $campaign['slug'] . '/')) ?>"><?= e($campaign['name']) ?></a></li>
    <?php else: ?>
    <li><a href="<?= e(url('/meniu')) ?>#<?= e($p['category_slug'] ?? '') ?>"><?= e($p['category_name'] ?? t('nav.menu')) ?></a></li>
    <?php endif; ?>
    <li aria-current="page"><?= e($p['name']) ?></li>
  </ol>
</nav>

<article class="product wrap">
  <div class="product__media<?= $p['image'] && \Fumuri\Services\Media::isSquare((string)$p['image']) ? ' product__media--square' : '' ?>">
    <?php if ($p['image']): ?>
      <?= picture($p['image'], $p['name'], '(min-width: 900px) 55vw, 100vw', [], false) ?>
    <?php else: ?>
      <div class="product__nophoto" aria-hidden="true"><svg><use href="<?= e(asset('img/brand.svg')) ?>#mark"/></svg></div>
    <?php endif; ?>
  </div>

  <div class="product__body">
    <p class="product__cat"><?= e($p['category_name'] ?? '') ?></p>
    <?php [$nameBase, $nameNote] = Catalog::nameParts((string)$p['name']); ?>
    <h1 class="h-display"><?= e($nameBase) ?></h1>
    <?php if ($nameNote !== ''): ?><p class="product__note"><?= e($nameNote) ?></p><?php endif; ?>
    <p class="product__meta">
      <?php if ($serves !== ''): ?><span><?= e($serves) ?></span><?php endif; ?>
      <?php if ($size !== ''): ?><span><?= e($size) ?></span><?php endif; ?>
    </p>
    <?php if ($p['short_description']): ?><p class="product__lead"><?= e($p['short_description']) ?></p><?php endif; ?>
    <?php if ($p['description']): ?><div class="prose"><?= nl2br(e($p['description'])) ?></div><?php endif; ?>

    <?php if ((int)$p['price_cents'] > 0): ?>
    <p class="price price--lg"><strong><?= e(money((int)$p['price_cents'])) ?></strong><span>/ <?= e(Catalog::unitLabel($p)) ?></span></p>
    <?php endif; ?>

    <?php if ($canOrder && $inStock): ?>
    <form class="add add--full" data-add data-product="<?= (int)$p['id'] ?>"<?= $campaign ? ' data-campaign="' . (int)$campaign['id'] . '"' : '' ?> data-name="<?= e($p['name']) ?>" data-price="<?= e(number_format((int)$p['price_cents'] / 100, 2, '.', '')) ?>" data-category="<?= e($p['category_name'] ?? '') ?>" data-view-item>
      <?php foreach ($groups as $g): $single = $g['selection'] === 'single'; ?>
      <fieldset class="optgroup">
        <legend><?= e($g['name']) ?><?= (int)$g['is_required'] === 1 ? ' <span class="req">' . e(t('product.required')) . '</span>' : '' ?></legend>
        <?php foreach ($g['options'] as $k => $o): ?>
        <label class="opt">
          <input type="<?= $single ? 'radio' : 'checkbox' ?>" name="opt_<?= (int)$g['id'] ?><?= $single ? '' : '[]' ?>" value="<?= (int)$o['id'] ?>" data-option<?= $single && (int)$g['is_required'] === 1 && $k === 0 ? ' checked' : '' ?>>
          <span><?= e($o['name']) ?></span>
          <?php if ((int)$o['price_cents'] !== 0): ?><em>+<?= e(money((int)$o['price_cents'])) ?></em><?php endif; ?>
        </label>
        <?php endforeach; ?>
      </fieldset>
      <?php endforeach; ?>
      <?php if ($available !== null && $available <= 10): ?><p class="stock"><?= e(t('product.left', ['n' => qty_fmt($available)])) ?></p><?php endif; ?>
      <div class="add__row">
        <div class="stepper" data-stepper data-step="<?= e((string)$step) ?>" data-min="<?= e((string)$min) ?>"<?= $max !== null ? ' data-max="' . e((string)$max) . '"' : '' ?>>
          <button type="button" data-dec aria-label="<?= e(t('cart.less')) ?>">−</button>
          <input type="text" inputmode="<?= fmod($step, 1.0) !== 0.0 ? 'decimal' : 'numeric' ?>" name="qty" value="<?= e(qty_fmt($min)) ?>" aria-label="<?= e(t('cart.qty')) ?>" autocomplete="off">
          <button type="button" data-inc aria-label="<?= e(t('cart.more')) ?>">+</button>
          <span class="stepper__unit"><?= e(Catalog::unitLabel($p)) ?></span>
        </div>
        <button class="btn btn--primary btn--lg" type="submit"><?= e(t('cart.add')) ?></button>
      </div>
      <?php if ($campaign): ?>
      <p class="product__campaign"><?= e(t('product.preorder_for', ['name' => $campaign['name']])) ?><?php if ($campaign['order_deadline']): ?> <?= e(t('campaign.deadline_short', ['date' => date_ro($campaign['order_deadline'], false, false)])) ?><?php endif; ?></p>
      <?php endif; ?>
      <noscript><p class="notice"><?= e(t('err.noscript')) ?> <?= e($phone) ?></p></noscript>
    </form>
    <?php elseif ($canOrder): ?>
      <p class="stock stock--out"><?= e(t('product.sold_out')) ?></p>
    <?php elseif ((int)$p['is_orderable'] === 1 && ($p['category_kind'] ?? '') === 'food'): ?>
      <p class="product__info"><?= e(t('product.in_restaurant')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
    <?php else: ?>
      <p class="product__info"><?= e(t('product.only_restaurant')) ?></p>
    <?php endif; ?>

    <?php if ($parts): ?>
    <section class="product__section" aria-labelledby="h-ingr">
      <h2 id="h-ingr"><?= e(t('product.contains')) ?></h2>
      <ul class="ingredients"><?php foreach ($parts as $part): ?><li><?= e($part) ?></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <section class="product__section" aria-labelledby="h-alg">
      <h2 id="h-alg"><?= e(t('product.allergens')) ?></h2>
      <?php if ($allergens): ?>
        <p><?= e(implode(', ', array_column($allergens, 'name'))) ?><?= $p['allergens_note'] ? '. ' . e($p['allergens_note']) : '' ?></p>
      <?php else: ?>
        <p><?= e(t('product.allergens_unconfirmed')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a>.<?php endif; ?> <a href="<?= e(url('/alergeni')) ?>"><?= e(t('menu.allergens_link')) ?></a></p>
      <?php endif; ?>
    </section>
  </div>
</article>
