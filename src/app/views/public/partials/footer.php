<?php
use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Settings;
use Fumuri\Services\Campaigns;
use Fumuri\Services\Catalog;

$phone = (string)Settings::get('business.phone', '');
$email = (string)Settings::get('business.email', '');
$address = trim((string)Settings::get('business.address', ''));
$city = (string)Settings::get('business.city', 'Târgu Mureș');
$hours = Settings::get('business.hours', []);
$hours = is_array($hours) ? $hours : [];
$days = I18n::list('days');
$pages = [];
try {
    $pages = App::db()->all('SELECT id, slug, title FROM pages WHERE is_published = 1 AND show_in_footer = 1 ORDER BY sort, id');
} catch (Throwable) {
}
$social = array_filter([
    'Facebook' => (string)Settings::get('business.facebook', ''),
    'Instagram' => (string)Settings::get('business.instagram', ''),
    'TikTok' => (string)Settings::get('business.tiktok', ''),
]);
$legal = trim((string)Settings::get('business.legal_name', ''));
$hasTracking = Settings::get('tracking.gtm_id') || Settings::get('tracking.ga4_id') || Settings::get('tracking.meta_pixel_id') || Settings::get('tracking.ads_id');
?>
<footer class="site-footer">
  <div class="site-footer__ember" aria-hidden="true"></div>
  <div class="site-footer__grid">
    <div class="site-footer__brand">
      <svg class="site-footer__logo" role="img" aria-label="FUMURI – No smoke, no fun"><use href="<?= e(asset('img/brand.svg')) ?>#logo"/></svg>
      <p><?= e(t('footer.about')) ?></p>
    </div>

    <div>
      <h2><?= e(t('footer.visit')) ?></h2>
      <address>
        <?php if ($address !== ''): ?><?= e($address) ?><br><?php endif; ?>
        <?= e($city) ?><?= $address === '' ? ', ' . e(t('footer.center')) : '' ?><br>
        <?php if ($phone !== ''): ?><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><br><?php endif; ?>
        <?php if ($email !== ''): ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><?php endif; ?>
      </address>
      <?php if ($social): ?>
      <ul class="site-footer__social">
        <?php foreach ($social as $name => $href): ?><li><a href="<?= e($href) ?>" rel="noopener" target="_blank"><?= e($name) ?></a></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>

    <?php if ($hours): ?>
    <div>
      <h2><?= e(t('footer.hours')) ?></h2>
      <dl class="hours">
        <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $wd): $h = $hours[$wd] ?? null; if (!$h) { continue; } ?>
        <div><dt><?= e($days[$wd] ?? '') ?></dt><dd><?= !empty($h['closed']) ? e(t('footer.closed')) : e(($h['open'] ?? '') . '–' . ($h['close'] ?? '')) ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </div>
    <?php endif; ?>

    <nav aria-label="<?= e(t('footer.order')) ?>">
      <h2><?= e(t('footer.order')) ?></h2>
      <ul>
        <?php foreach (Campaigns::visible() as $c): ?>
        <li><a href="<?= e(url('/' . $c['slug'] . '/')) ?>"><?= e($c['name']) ?></a></li>
        <?php endforeach; ?>
        <li><a href="<?= e(url('/meniu')) ?>"><?= e(t('nav.menu')) ?></a></li>
        <?php if (\Fumuri\Services\Reservations::enabled()): ?><li><a href="<?= e(url('/rezervari')) ?>"><?= e(t('nav.reservations')) ?></a></li><?php endif; ?>
        <?php if (\Fumuri\Services\Catering::enabled()): ?><li><a href="<?= e(url('/catering')) ?>"><?= e(t('nav.catering')) ?></a></li><?php endif; ?>
        <?php if (\Fumuri\Services\Club::enabled()): ?><li><a href="<?= e(url('/club')) ?>">FUMURI Club</a></li><?php endif; ?>
        <li><a href="<?= e(url('/contact')) ?>"><?= e(t('nav.contact')) ?></a></li>
      </ul>
    </nav>

    <?php $brandOn = array_filter(\Fumuri\Controllers\BrandController::PAGES, static fn($k) => \Fumuri\Controllers\BrandController::on($k), ARRAY_FILTER_USE_KEY); if ($brandOn): ?>
    <nav aria-label="FUMURI">
      <h2>FUMURI</h2>
      <ul>
        <?php foreach ($brandOn as [$bpath, $bname]): ?><li><a href="<?= e(url($bpath)) ?>"><?= e($bname) ?></a></li><?php endforeach; ?>
      </ul>
    </nav>
    <?php endif; ?>

    <nav aria-label="<?= e(t('footer.info')) ?>">
      <h2><?= e(t('footer.info')) ?></h2>
      <ul>
        <?php foreach ($pages as $pg): ?>
        <li><a href="<?= e(url('/' . $pg['slug'])) ?>"><?= e(I18n::content('page', (int)$pg['id'], 'title', $pg['title'])) ?></a></li>
        <?php endforeach; ?>
        <li><a href="https://anpc.ro" rel="noopener nofollow" target="_blank">ANPC</a></li>
        <?php if ($hasTracking): ?><li><button type="button" class="linklike" data-consent-open><?= e(t('consent.settings')) ?></button></li><?php endif; ?>
      </ul>
    </nav>
  </div>
  <div class="site-footer__base">
    <p>© <?= date('Y') ?> <?= e($legal !== '' ? $legal : 'FUMURI') ?>. <?= e(t('footer.rights')) ?></p>
    <p><?= e(t('footer.made_by')) ?> VITIM SRL</p>
  </div>
</footer>
