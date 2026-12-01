<?php
use Fumuri\Core\Settings;
use Fumuri\Core\View;
use Fumuri\Services\Campaigns;
use Fumuri\Services\Catalog;

$phone = (string)Settings::get('business.phone', '');
$actions = '';
foreach (array_slice($campaigns, 0, 1) as $c) {
    $actions .= '<a class="btn btn--primary btn--lg" href="' . e(url('/' . $c['slug'] . '/')) . '">' . e(t('home.cta_campaign.' . $c['theme']) !== 'home.cta_campaign.' . $c['theme'] ? t('home.cta_campaign.' . $c['theme']) : $c['name']) . '</a>';
}
$actions .= '<a class="btn btn--ghost btn--lg" href="' . e(url('/meniu')) . '">' . e(t('home.cta_menu')) . '</a>';
?>
<?= View::partial('public/partials/hero', [
    'variant' => 'home',
    'image' => (string)Settings::get('home.hero_image', 'site/smoker-pulpa.jpg'),
    'kicker' => t('home.kicker'),
    'title' => (string)Settings::get('home.hero_title'),
    'lead' => (string)Settings::get('home.hero_text'),
    'actions' => $actions,
]) ?>

<?php if ($campaigns): ?>
<section class="band band--campaigns" aria-labelledby="h-campaigns">
  <div class="wrap">
    <h2 id="h-campaigns" class="h-display"><?= e(t('home.campaigns_title')) ?></h2>
    <div class="campaign-cards">
      <?php foreach ($campaigns as $c): $open = Campaigns::isOpen($c); ?>
      <a class="campaign-card" href="<?= e(url('/' . $c['slug'] . '/')) ?>" data-depth>
        <div class="campaign-card__media"><?= picture($c['hero_image'], '', '(min-width: 800px) 50vw, 100vw') ?></div>
        <div class="campaign-card__body">
          <h3><?= e($c['name']) ?></h3>
          <p><?= e(excerpt((string)$c['hero_title'], 120)) ?></p>
          <p class="campaign-card__meta">
            <?php if (!$open): ?>
              <?= e(t('campaign.closed_short')) ?>
            <?php elseif ($c['order_deadline']): ?>
              <?= e(t('campaign.deadline_short', ['date' => date_ro($c['order_deadline'], false, false)])) ?>
            <?php endif; ?>
          </p>
          <span class="campaign-card__go"><?= e(t('home.campaign_go')) ?></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="band band--story" aria-labelledby="h-story">
  <div class="wrap story">
    <div class="story__text">
      <h2 id="h-story" class="h-display"><?= e((string)Settings::get('home.story_title')) ?></h2>
      <?php foreach (preg_split('/\n+/', (string)Settings::get('home.story_text')) ?: [] as $para): if (trim($para) === '') { continue; } ?>
      <p><?= e($para) ?></p>
      <?php endforeach; ?>
      <a class="textlink" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a>
    </div>
    <div class="story__media" data-depth>
      <?= picture((string)Settings::get('home.story_image', 'site/pitmaster.jpg'), '', '(min-width: 900px) 40vw, 100vw') ?>
    </div>
    <div class="story__media story__media--b" data-depth="-1">
      <?= picture('site/smoker-coaste.jpg', '', '(min-width: 900px) 26vw, 60vw') ?>
    </div>
  </div>
</section>

<?php if ($featured): ?>
<section class="band band--featured" aria-labelledby="h-featured">
  <div class="wrap">
    <header class="band__head">
      <h2 id="h-featured" class="h-display"><?= e(t('home.featured_title')) ?></h2>
      <a class="textlink" href="<?= e(url('/meniu')) ?>"><?= e(t('home.featured_all')) ?></a>
    </header>
    <ul class="plates">
      <?php foreach ($featured as $p): ?>
      <li class="plate">
        <a href="<?= e(url('/produs/' . $p['slug'])) ?>">
          <div class="plate__media"><?= picture($p['image'], $p['name'], '(min-width: 1000px) 30vw, (min-width: 600px) 46vw, 92vw') ?></div>
          <div class="plate__body">
            <h3><?= e($p['name']) ?></h3>
            <p><span><?= e($p['category_name']) ?><?= Catalog::sizeLabel($p) !== '' ? ', ' . e(Catalog::sizeLabel($p)) : '' ?></span><strong><?= e(money((int)$p['price_cents'])) ?></strong></p>
          </div>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="band band--places" aria-labelledby="h-places">
  <div class="wrap places">
    <div class="places__media" data-depth><?= picture('site/terasa.jpg', '', '(min-width: 900px) 34vw, 100vw') ?></div>
    <div class="places__media places__media--b" data-depth="-1"><?= picture('site/bar-interior.jpg', '', '(min-width: 900px) 26vw, 60vw') ?></div>
    <div class="places__text">
      <h2 id="h-places" class="h-display"><?= e(t('home.places_title')) ?></h2>
      <p><?= e(t('home.places_text')) ?></p>
      <?php if ($phone !== ''): ?>
      <p class="bigphone"><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a></p>
      <?php endif; ?>
      <a class="btn btn--ghost" href="<?= e(url('/contact')) ?>"><?= e(t('home.cta_contact')) ?></a>
    </div>
  </div>
</section>
