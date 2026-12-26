<?php
/** Landing page de campanie (Craciun / Revelion). Tot continutul vine din administrare. */
use Fumuri\Core\App;
use Fumuri\Core\Settings;
use Fumuri\Core\View;
use Fumuri\Services\Catalog;
use Fumuri\Services\Orders;

$phone = (string)Settings::get('business.phone', '');
$email = (string)Settings::get('business.email', '');
$cid = (int)$c['id'];
// Preparatele sezoniere (vandute doar in campanie) se afiseaza grupate pe categorie, cu fotografie;
// restul produselor raman ca platouri recomandate + lista.
$sections = [];
foreach ($products as $p) {
    if (Catalog::isSeasonal($p) && (int)$p['price_cents'] > 0) {
        $k = sprintf('%09d-%d', (int)$p['category_sort'], (int)$p['category_id']);
        $sections[$k]['name'] = (string)$p['category_name'];
        $sections[$k]['slug'] = (string)$p['category_slug'];
        $sections[$k]['items'][] = $p;
    }
}
ksort($sections);
$dishes = (bool)$sections;
$plain = array_values(array_filter($products, static fn($p) => !Catalog::isSeasonal($p)));
$highlights = array_values(array_filter($plain, static fn($p) => (int)$p['is_highlight'] === 1 && (int)$p['price_cents'] > 0));
$others = array_values(array_filter($plain, static fn($p) => (int)$p['is_highlight'] !== 1 && (int)$p['price_cents'] > 0));
if (!$highlights && !$dishes) {
    [$highlights, $others] = [$others, []];
}
$pickupPromo = null;
try {
    $now = now();
    $pickupPromo = App::db()->one("SELECT * FROM promotions WHERE is_active = 1 AND applies_to = 'pickup' AND type = 'percent' AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at >= ?) AND (campaign_id IS NULL OR campaign_id = ?) ORDER BY value DESC LIMIT 1", [$now, $now, $cid]);
} catch (Throwable) {
}
$delivery = in_array('delivery', Orders::fulfillments(), true);
$range = '';
if ($pickupDays) {
    $first = $pickupDays[0];
    $last = $pickupDays[count($pickupDays) - 1];
    $range = $first === $last ? date_ro($first, true, false) : (date('n', strtotime($first)) === date('n', strtotime($last))
        ? (int)date('j', strtotime($first)) . '–' . date_ro($last, false, false)
        : date_ro($first, false, false) . ' – ' . date_ro($last, false, false));
}

$actions = $open && ($highlights || $others || $dishes)
    ? '<a class="btn btn--primary btn--lg" href="#platouri">' . e(t($dishes ? 'campaign.cta_see_dishes' : 'campaign.cta_see')) . '</a>'
    : '';
if ($phone !== '') {
    $actions .= '<a class="btn btn--ghost btn--lg" href="' . e(tel_href($phone)) . '">' . e(t('campaign.cta_call')) . '</a>';
}
$facts = '';
if ($open && $c['order_deadline']) {
    $facts .= '<div><dt>' . e(t('campaign.fact_deadline')) . '</dt><dd>' . e(date_ro($c['order_deadline'], true, false)) . ', ' . e(t('campaign.at_hour', ['h' => date('H:i', strtotime($c['order_deadline']))]))
        . '<span class="countdown" data-countdown="' . e(date('c', strtotime($c['order_deadline']))) . '"></span></dd></div>';
}
if ($range !== '') {
    $facts .= '<div><dt>' . e($delivery ? t('campaign.fact_pickup_delivery') : t('campaign.fact_pickup')) . '</dt><dd>' . e($range) . '</dd></div>';
}
if ($pickupPromo) {
    $facts .= '<div><dt>' . e(t('campaign.fact_discount')) . '</dt><dd>' . e(t('campaign.fact_discount_value', ['n' => (int)$pickupPromo['value']])) . '</dd></div>';
}
?>
<?= View::partial('public/partials/hero', [
    'variant' => 'campaign',
    'image' => $c['hero_image'],
    'kicker' => $c['hero_kicker'],
    'title' => $c['hero_title'] ?: $c['name'],
    'lead' => $c['hero_subtitle'],
    'actions' => $actions,
    'facts' => $facts,
]) ?>

<?php if (!$open): ?>
<section class="band"><div class="wrap narrow">
  <div class="notice notice--closed">
    <h2><?= e(t('campaign.closed_title')) ?></h2>
    <p><?= e(t('campaign.closed_text')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
  </div>
</div></section>
<?php endif; ?>

<?php if ($c['notice']): ?>
<section class="band band--tight"><div class="wrap narrow"><p class="notice"><?= nl2br(e($c['notice'])) ?></p></div></section>
<?php endif; ?>

<?php if ($c['intro_title'] || $c['intro_text']): ?>
<section class="band band--intro" aria-labelledby="h-intro">
  <div class="wrap intro">
    <div class="intro__text">
      <h2 id="h-intro" class="h-display"><?= e($c['intro_title']) ?></h2>
      <?php foreach (preg_split('/\n+/', (string)$c['intro_text']) ?: [] as $para): if (trim($para) === '') { continue; } ?>
      <p><?= e($para) ?></p>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($gallery[0])): ?><div class="intro__media" data-depth><?= picture($gallery[0], '', '(min-width: 900px) 34vw, 100vw') ?></div><?php endif; ?>
    <?php if (!empty($gallery[1])): ?><div class="intro__media intro__media--b" data-depth="-1"><?= picture($gallery[1], '', '(min-width: 900px) 24vw, 60vw') ?></div><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<section class="band band--platters" id="platouri" aria-labelledby="h-platters">
  <div class="wrap">
    <h2 id="h-platters" class="h-display"><?= e(t($dishes ? 'campaign.dishes_title' : 'campaign.products_title')) ?></h2>
    <?php if (!$highlights && !$others && !$dishes): ?>
      <p class="notice"><?= e(t('campaign.no_products')) ?></p>
    <?php endif; ?>

    <?php foreach ($sections as $sec): ?>
    <section class="dishes" aria-labelledby="h-sec-<?= e($sec['slug']) ?>">
      <h3 class="dishes__title" id="h-sec-<?= e($sec['slug']) ?>"><?= e($sec['name']) ?></h3>
      <ul class="dishes__grid">
        <?php foreach ($sec['items'] as $p):
            $soldOut = $p['remaining'] !== null && $p['remaining'] <= 0;
            [$base, $note] = Catalog::nameParts((string)$p['name']);
            $note = $note !== '' ? $note : Catalog::sizeLabel($p);
            $href = url('/produs/' . $p['slug'], ['c' => $cid]);
            $allergens = (int)$p['allergens_confirmed'] === 1 ? Catalog::allergens((int)$p['id']) : [];
        ?>
        <li class="dish<?= $p['image'] ? '' : ' dish--nomedia' ?>" id="p-<?= e($p['slug']) ?>">
          <?php if ($p['image']): ?>
          <a class="dish__media" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
            <?= picture($p['image'], '', '(min-width: 1100px) 25vw, (min-width: 640px) 46vw, 100vw') ?>
          </a>
          <?php endif; ?>
          <div class="dish__body">
            <h4 class="dish__name"><a href="<?= e($href) ?>"><?= e($base) ?></a></h4>
            <?php if ($note !== ''): ?><p class="dish__note"><?= e($note) ?></p><?php endif; ?>
            <?php if ($p['short_description']): ?><p class="dish__desc"><?= e($p['short_description']) ?></p><?php endif; ?>
            <p class="dish__allergens">
              <?php if ($allergens): ?>
                <strong><?= e(t('product.allergens')) ?>:</strong> <?= e(implode(', ', array_column($allergens, 'name'))) ?><?= $p['allergens_note'] ? '. ' . e($p['allergens_note']) : '' ?>
              <?php else: ?>
                <a href="<?= e(url('/alergeni')) ?>"><?= e(t('product.allergens_ask')) ?></a>
              <?php endif; ?>
            </p>
            <div class="dish__buy">
              <p class="price"><strong><?= e(money((int)$p['price_cents'])) ?></strong><span>/ <?= e(Catalog::unitLabel($p)) ?></span></p>
              <?php if (!$open): ?>
                <p class="stock stock--out"><?= e(t('campaign.closed_short')) ?></p>
              <?php elseif ($soldOut): ?>
                <p class="stock stock--out"><?= e(t('product.sold_out')) ?></p>
              <?php else: ?>
                <?php if ($p['remaining'] !== null && $p['remaining'] <= 10): ?><p class="stock"><?= e(t('product.left', ['n' => qty_fmt($p['remaining'])])) ?></p><?php endif; ?>
                <?= View::partial('public/partials/add', ['p' => $p, 'campaignId' => $cid, 'remaining' => $p['remaining']]) ?>
              <?php endif; ?>
            </div>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endforeach; ?>

    <?php foreach ($highlights as $i => $p):
        $soldOut = $p['remaining'] !== null && $p['remaining'] <= 0;
        $parts = array_values(array_filter(array_map('trim', preg_split('/,(?![^(]*\))/', (string)$p['ingredients']) ?: [])));
        $allergens = (int)$p['allergens_confirmed'] === 1 ? Catalog::allergens((int)$p['id']) : [];
    ?>
    <article class="platter<?= $i % 2 ? ' platter--flip' : '' ?>" id="p-<?= e($p['slug']) ?>">
      <div class="platter__media" data-clip>
        <?= picture($p['image'], $p['name'], '(min-width: 900px) 56vw, 100vw') ?>
      </div>
      <div class="platter__body">
        <h3 class="platter__name"><a href="<?= e(url('/produs/' . $p['slug'], ['c' => $cid])) ?>"><?= e($p['name']) ?></a></h3>
        <p class="platter__meta">
          <?php if (Catalog::servesLabel($p) !== ''): ?><span><?= e(Catalog::servesLabel($p)) ?></span><?php endif; ?>
          <?php if (Catalog::sizeLabel($p) !== ''): ?><span><?= e(Catalog::sizeLabel($p)) ?></span><?php endif; ?>
        </p>
        <?php if ($p['short_description']): ?><p class="platter__lead"><?= e($p['short_description']) ?></p><?php endif; ?>
        <?php if ($parts): ?>
        <details class="platter__contents" open>
          <summary><?= e(t('product.contains')) ?></summary>
          <ul><?php foreach ($parts as $part): ?><li><?= e($part) ?></li><?php endforeach; ?></ul>
        </details>
        <?php endif; ?>
        <p class="platter__allergens">
          <?php if ($allergens): ?>
            <strong><?= e(t('product.allergens')) ?>:</strong> <?= e(implode(', ', array_column($allergens, 'name'))) ?><?= $p['allergens_note'] ? '. ' . e($p['allergens_note']) : '' ?>
          <?php else: ?>
            <a href="<?= e(url('/alergeni')) ?>"><?= e(t('product.allergens_ask')) ?></a>
          <?php endif; ?>
        </p>
        <div class="platter__buy">
          <p class="price"><strong><?= e(money((int)$p['price_cents'])) ?></strong><span>/ <?= e(Catalog::unitLabel($p)) ?></span></p>
          <?php if (!$open): ?>
            <p class="stock stock--out"><?= e(t('campaign.closed_short')) ?></p>
          <?php elseif ($soldOut): ?>
            <p class="stock stock--out"><?= e(t('product.sold_out')) ?></p>
          <?php else: ?>
            <?php if ($p['remaining'] !== null && $p['remaining'] <= 10): ?><p class="stock"><?= e(t('product.left', ['n' => qty_fmt($p['remaining'])])) ?></p><?php endif; ?>
            <?= View::partial('public/partials/add', ['p' => $p, 'campaignId' => $cid, 'remaining' => $p['remaining']]) ?>
          <?php endif; ?>
        </div>
      </div>
    </article>
    <?php endforeach; ?>

    <?php if ($others): ?>
    <h3 class="h-sub"><?= e(t('campaign.more_title')) ?></h3>
    <ul class="menu-list menu-list--wide">
      <?php foreach ($others as $p): $soldOut = $p['remaining'] !== null && $p['remaining'] <= 0; ?>
      <?= View::partial('public/partials/menu-row', ['p' => $p, 'canAdd' => $open && !$soldOut, 'campaignId' => $cid, 'soldOut' => $soldOut]) ?>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>

<?php if ($extras): ?>
<section class="band band--extras" aria-labelledby="h-extras">
  <div class="wrap">
    <h2 id="h-extras" class="h-display h-display--sm"><?= e(t('campaign.extras_title')) ?></h2>
    <p class="band__lead"><?= e(t('campaign.extras_text')) ?></p>
    <ul class="extras">
      <?php foreach ($extras as $p): ?>
      <li class="extra">
        <div>
          <strong><?= e($p['name']) ?></strong>
          <span><?= Catalog::sizeLabel($p) !== '' ? e(Catalog::sizeLabel($p)) . ', ' : '' ?><?= e(money((int)$p['price_cents'])) ?></span>
        </div>
        <?= View::partial('public/partials/add', ['p' => $p, 'campaignId' => $cid, 'compact' => true]) ?>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="band band--steps" aria-labelledby="h-steps">
  <div class="wrap">
    <h2 id="h-steps" class="h-display h-display--sm"><?= e(t('campaign.steps_title')) ?></h2>
    <ol class="steps">
      <li><h3><?= e(t($dishes ? 'campaign.step1_title_dishes' : 'campaign.step1_title')) ?></h3><p><?= e(t($dishes ? 'campaign.step1_text_dishes' : 'campaign.step1_text')) ?></p></li>
      <li><h3><?= e(t('campaign.step2_title')) ?></h3><p><?= e($range !== '' ? t('campaign.step2_text_range', ['range' => $range]) : t('campaign.step2_text')) ?></p></li>
      <li><h3><?= e(t('campaign.step3_title')) ?></h3><p><?= e(t('campaign.step3_text')) ?><?= $pickupPromo ? ' ' . e(t('campaign.step3_discount', ['n' => (int)$pickupPromo['value']])) : '' ?></p></li>
    </ol>
    <div class="fulfill">
      <div>
        <h3><?= e(t('campaign.pickup_title')) ?></h3>
        <p><?= e(Settings::get('business.address') ? t('campaign.pickup_text_addr', ['addr' => Settings::get('business.address') . ', ' . Settings::get('business.city')]) : t('campaign.pickup_text')) ?></p>
      </div>
      <div>
        <h3><?= e(t('campaign.delivery_title')) ?></h3>
        <p><?= $c['delivery_info'] ? nl2br(e($c['delivery_info'])) : e($delivery ? t('campaign.delivery_on') : t('campaign.delivery_off')) ?></p>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($gallery[2])): ?>
<div class="wide-photo" data-depth-wide><?= picture($gallery[2], '', '100vw') ?></div>
<?php endif; ?>

<?php if ($faq): ?>
<section class="band band--faq" aria-labelledby="h-faq">
  <div class="wrap narrow">
    <h2 id="h-faq" class="h-display h-display--sm"><?= e(t('campaign.faq_title')) ?></h2>
    <div class="faq">
      <?php foreach ($faq as $f): ?>
      <details>
        <summary><?= e($f['q']) ?></summary>
        <p><?= nl2br(e($f['a'])) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="band band--call" aria-labelledby="h-call">
  <div class="wrap narrow call">
    <h2 id="h-call" class="h-display h-display--sm"><?= e(t('campaign.contact_title')) ?></h2>
    <p><?= e(t('campaign.contact_text')) ?></p>
    <?php if ($phone !== ''): ?><p class="bigphone"><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a></p><?php endif; ?>
    <?php if ($email !== ''): ?><p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p><?php endif; ?>
  </div>
</section>
