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
$cui = trim((string)Settings::get('business.cui', ''));
$regCom = trim((string)Settings::get('business.reg_com', ''));
$seat = trim((string)Settings::get('business.legal_address', ''));
$capital = trim((string)Settings::get('business.capital', ''));
$salImage = trim((string)Settings::get('legal.sal_image', ''));
// Pictograma incarcata se afiseaza la 250 px latime, cu proportia ei reala (nedeformata).
$salH = 50;
if ($salImage !== '') {
    $d = \Fumuri\Services\Media::dims($salImage);
    if ($d && (int)$d[0] > 0) {
        $salH = max(40, min(140, (int)round(250 * (int)$d[1] / (int)$d[0])));
    }
}
$hasTracking = Settings::get('tracking.gtm_id') || Settings::get('tracking.ga4_id') || Settings::get('tracking.meta_pixel_id') || Settings::get('tracking.ads_id');
$brandOn = array_filter(\Fumuri\Controllers\BrandController::PAGES, static fn($k) => \Fumuri\Controllers\BrandController::on($k), ARRAY_FILTER_USE_KEY);
?>
<footer class="site-footer">
  <div class="site-footer__ember" aria-hidden="true"></div>
  <div class="site-footer__grid">
    <div class="site-footer__brand">
      <svg class="site-footer__logo" role="img" aria-label="FUMURI – No smoke, no fun"><use href="<?= e(asset('img/brand.svg')) ?>#logo"/></svg>
      <p><?= e(t('footer.about')) ?></p>
      <?php if ($social): ?>
      <ul class="site-footer__social">
        <?php foreach ($social as $name => $href): ?><li><a href="<?= e($href) ?>" rel="noopener" target="_blank"><?= e($name) ?></a></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>

    <div class="site-footer__contact">
      <h2><?= e(t('footer.visit')) ?></h2>
      <address>
        <?php if ($address !== ''): ?><?= e($address) ?><br><?php endif; ?>
        <?= e($city) ?><?= $address === '' ? ', ' . e(t('footer.center')) : '' ?><br>
        <?php if ($phone !== ''): ?><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><br><?php endif; ?>
        <?php if ($email !== ''): ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><?php endif; ?>
      </address>
      <?php if ($hours): ?>
      <h3><?= e(t('footer.hours')) ?></h3>
      <dl class="hours">
        <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $wd): $h = $hours[$wd] ?? null; if (!$h) { continue; } ?>
        <div><dt><?= e($days[$wd] ?? '') ?></dt><dd><?= !empty($h['closed']) ? e(t('footer.closed')) : e(($h['open'] ?? '') . '–' . ($h['close'] ?? '')) ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php endif; ?>
    </div>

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
        <?php if (\Fumuri\Services\GiftCards::enabled()): ?><li><a href="<?= e(url('/card-cadou')) ?>"><?= e(t('nav.gift')) ?></a></li><?php endif; ?>
      </ul>
    </nav>

    <nav aria-label="FUMURI">
      <h2>FUMURI</h2>
      <ul>
        <?php foreach ($brandOn as [$bpath, $bname]): ?><li><a href="<?= e(url($bpath)) ?>"><?= e($bname) ?></a></li><?php endforeach; ?>
        <li><a href="<?= e(url('/contact')) ?>"><?= e(t('nav.contact')) ?></a></li>
      </ul>
    </nav>

    <nav aria-label="<?= e(t('footer.info')) ?>">
      <h2><?= e(t('footer.info')) ?></h2>
      <ul>
        <?php foreach ($pages as $pg): ?>
        <li><a href="<?= e(url('/' . $pg['slug'])) ?>"><?= e(I18n::content('page', (int)$pg['id'], 'title', $pg['title'])) ?></a></li>
        <?php endforeach; ?>
        <li><a href="https://anpc.ro" rel="noopener nofollow" target="_blank"><?= e(t('footer.anpc')) ?></a></li>
        <?php if ($hasTracking): ?><li><button type="button" class="linklike" data-consent-open><?= e(t('consent.settings')) ?></button></li><?php endif; ?>
      </ul>
    </nav>
  </div>

  <?php /* Date de identificare ale comerciantului (Legea 365/2002, art. 5) si pictograma SAL (Ordinul ANPC 449/2022, modificat prin Ordinul 270/2026). */ ?>
  <div class="site-footer__legal">
    <div class="site-footer__company">
      <?php if ($legal !== ''): ?>
      <p>
        <span><strong><?= e($legal) ?></strong></span><?php if ($cui !== ''): ?><span><?= e(t('footer.cui')) ?> <?= e($cui) ?></span><?php endif; ?><?php if ($regCom !== ''): ?><span><?= e(t('footer.reg')) ?> <?= e($regCom) ?></span><?php endif; ?><?php if ($capital !== ''): ?><span><?= e(t('footer.capital')) ?> <?= e($capital) ?></span><?php endif; ?><?php if ($seat !== ''): ?><span class="wrap-ok"><?= e(t('footer.seat')) ?>: <?= e($seat) ?></span><?php endif; ?>
      </p>
      <?php endif; ?>
      <p><?= e(t('cart.vat_included')) ?> <?= e(t('footer.consumer')) ?></p>
    </div>
    <a class="sal<?= $salImage === '' ? ' sal--text' : '' ?>" href="https://reclamatiisal.anpc.ro/" target="_blank" rel="noopener nofollow"<?= $salImage === '' ? '' : ' aria-label="' . e(t('footer.sal')) . '"' ?>>
      <?php if ($salImage !== ''): ?>
      <img src="<?= e(upload_url($salImage)) ?>" alt="<?= e(t('footer.sal')) ?>" width="250" height="<?= (int)$salH ?>" loading="lazy">
      <?php else: ?>
      <strong>ANPC</strong><small><?= e(t('footer.sal_text')) ?></small>
      <?php endif; ?>
    </a>
  </div>

  <div class="site-footer__base">
    <p>© <?= date('Y') ?> <?= e($legal !== '' ? $legal : 'FUMURI') ?>. <?= e(t('footer.rights')) ?></p>
    <?php $locs = I18n::enabled(); if (count($locs) > 1): ?>
    <p class="site-footer__langs" role="group" aria-label="<?= e(t('a11y.language')) ?>">
      <?php foreach ($locs as $loc): ?><a href="<?= e(url($path ?? '/', [], $loc)) ?>" hreflang="<?= e($loc) ?>" lang="<?= e($loc) ?>"<?= $loc === I18n::locale() ? ' aria-current="true"' : '' ?>><?= e(I18n::SUPPORTED[$loc]) ?></a><?php endforeach; ?>
    </p>
    <?php endif; ?>
    <?php if (winter_on()): ?>
    <p><button type="button" class="snow-toggle" data-snow-toggle aria-pressed="true" hidden data-label-off="<?= e(t('winter.snow_off')) ?>" data-label-on="<?= e(t('winter.snow_on')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 2v20M3.3 7l17.4 10M20.7 7 3.3 17M12 6l-2.2-2.2M12 6l2.2-2.2M12 18l-2.2 2.2M12 18l2.2 2.2M6.8 9 3.8 9.8M6.8 9 6 6M17.2 15l3 -.8M17.2 15l.8 3M17.2 9l3 .8M17.2 9 18 6M6.8 15l-3-.8M6.8 15 6 18"/></svg>
      <span data-snow-label><?= e(t('winter.snow_off')) ?></span>
    </button></p>
    <?php endif; ?>
    <p><?= e(t('footer.made_by')) ?> <a href="https://vitim.ro/servicii/site-uri-web" rel="noopener" target="_blank">VITIM SRL</a></p>
  </div>
</footer>
