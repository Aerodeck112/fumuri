<?php
/** Sablonul principal al site-ului public. */
use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Core\View;
use Fumuri\Services\Campaigns;
use Fumuri\Services\Cart;
use Fumuri\Services\Seo;

$seo = $seo ?? [];
$locale = I18n::locale();
$title = !empty($seo['raw_title']) ? (string)$seo['title'] : Seo::title($seo['title'] ?? null);
$desc = trim((string)($seo['description'] ?? ts('seo.home_description')));
$path = $seo['path'] ?? null;
$canonical = $path !== null ? abs_url($path) : null;
$noindex = !empty($seo['noindex']);
$ogImage = !empty($seo['image']) ? App::origin() . upload_url((string)$seo['image']) : App::origin() . upload_url((string)Settings::get('home.hero_image', 'site/smoker-pulpa.jpg'));
$phone = (string)Settings::get('business.phone', '');
$navCampaigns = array_values(array_filter(Campaigns::visible(), static fn($c) => (int)$c['show_in_nav'] === 1));
$cartCount = Cart::count();
$flashes = Session::pullFlash();
$nonce = App::nonce();
$tracking = [
    'gtm' => (string)Settings::get('tracking.gtm_id', ''),
    'ga4' => (string)Settings::get('tracking.ga4_id', ''),
    'ads' => (string)Settings::get('tracking.ads_id', ''),
    'adsLabel' => (string)Settings::get('tracking.ads_purchase_label', ''),
    'pixel' => (string)Settings::get('tracking.meta_pixel_id', ''),
];
if (!empty($noTracking)) {
    // Pagini cu date sensibile in adresa (de exemplu linkul de intrare in club): fara scripturi de masurare.
    $tracking = array_fill_keys(array_keys($tracking), '');
}
$hasTracking = (bool)array_filter($tracking);
$boot = [
    'base' => base_path(),
    'prefix' => $locale === I18n::DEFAULT ? '' : '/' . $locale,
    'locale' => $locale,
    'tracking' => $tracking,
    'i18n' => [
        'added' => t('cart.added'), 'empty' => t('cart.empty'), 'remove' => t('cart.remove'), 'error' => t('err.generic'),
        'qty' => t('cart.qty'), 'less' => t('cart.less'), 'more' => t('cart.more'), 'replace' => t('cart.replace_confirm'),
        'days' => t('count.days'), 'hours' => t('count.hours'), 'minutes' => t('count.minutes'), 'closed' => t('count.closed'),
    ],
];
$enabledLocales = I18n::enabled();
?>
<!doctype html>
<html lang="<?= e($locale) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<?php if ($desc !== ''): ?><meta name="description" content="<?= e(excerpt($desc, 165)) ?>"><?php endif; ?>
<?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php else: ?><meta name="robots" content="index, follow, max-image-preview:large"><?php endif; ?>
<?php if ($canonical && !$noindex): ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php foreach (Seo::alternates($path) as $hl => $href): ?>
<link rel="alternate" hreflang="<?= e($hl) ?>" href="<?= e($href) ?>">
<?php endforeach; ?>
<?php endif; ?>
<meta name="theme-color" content="#141110">
<meta name="color-scheme" content="dark">
<meta property="og:site_name" content="FUMURI">
<meta property="og:locale" content="<?= e(str_replace('-', '_', I18n::HREFLANG[$locale] === 'en' ? 'en_GB' : I18n::HREFLANG[$locale])) ?>">
<meta property="og:type" content="<?= e(($seo['type'] ?? '') === 'product' ? 'product' : 'website') ?>">
<meta property="og:title" content="<?= e($title) ?>">
<?php if ($desc !== ''): ?><meta property="og:description" content="<?= e(excerpt($desc, 200)) ?>"><?php endif; ?>
<?php if ($canonical): ?><meta property="og:url" content="<?= e($canonical) ?>"><?php endif; ?>
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php if ($v = Settings::get('tracking.gsc_verification')): ?><meta name="google-site-verification" content="<?= e($v) ?>"><?php endif; ?>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e(base_path()) ?>/favicon.ico" sizes="32x32">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(base_path()) ?>/site.webmanifest">
<?php /* URL-urile fonturilor trebuie sa fie identice cu cele din CSS (fara parametru de versiune), altfel preincarcarea nu este folosita. */ ?>
<link rel="preload" href="<?= e(base_path()) ?>/assets/fonts/big-shoulders-display-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(base_path()) ?>/assets/fonts/jost-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<?php if (!empty($preloadImage) && ($pv = \Fumuri\Services\Media::variants((string)$preloadImage))): $pset = []; foreach ($pv as $pw => $prel) { $pset[] = upload_url($prel) . ' ' . $pw . 'w'; } ?>
<link rel="preload" as="image" type="image/webp" imagesrcset="<?= e(implode(', ', $pset)) ?>" imagesizes="(min-width: 900px) 62vw, 100vw" fetchpriority="high">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<script nonce="<?= e($nonce) ?>">
window.FUMURI=<?= View::json($boot) ?>;
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}
gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',functionality_storage:'granted',security_storage:'granted',wait_for_update:500});
document.documentElement.classList.add('js');
if(!matchMedia('(prefers-reduced-motion: reduce)').matches)document.documentElement.classList.add('motion-pending');
</script>
<?php foreach (Seo::schemaBlocks() as $block): ?>
<script type="application/ld+json" nonce="<?= e($nonce) ?>"><?= View::json($block) ?></script>
<?php endforeach; ?>
</head>
<?php
// Decor de iarna: pe paginile de cos, comanda si plata ramane doar marginea de zapada, fara ninsoare.
$winter = winter_on();
$snow = $winter && !preg_match('#/(cos|comanda|plata)(/|\?|$)#', (string)($_SERVER['REQUEST_URI'] ?? ''));
?>
<body class="<?= e(trim(($bodyClass ?? '') . ($winter ? ' is-winter' : ''))) ?>">
<?php if ($snow): ?><canvas class="snow" data-snow aria-hidden="true"></canvas><?php endif; ?>
<a class="skip-link" href="#continut"><?= e(t('a11y.skip')) ?></a>

<header class="site-header" data-header>
  <div class="site-header__inner">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="FUMURI – <?= e(t('nav.home')) ?>">
      <svg class="brand__mark" aria-hidden="true" focusable="false"><use href="<?= e(asset('img/brand.svg')) ?>#mark"/></svg>
      <svg class="brand__word" aria-hidden="true" focusable="false"><use href="<?= e(asset('img/brand.svg')) ?>#wordmark"/></svg>
    </a>
    <nav class="site-nav" id="site-nav" aria-label="<?= e(t('a11y.main_nav')) ?>">
      <ul>
        <?php foreach ($navCampaigns as $nc): ?>
        <li><a class="site-nav__hot" href="<?= e(url('/' . $nc['slug'] . '/')) ?>"><?= e(t('nav.campaign.' . $nc['theme']) !== 'nav.campaign.' . $nc['theme'] ? t('nav.campaign.' . $nc['theme']) : $nc['name']) ?></a></li>
        <?php endforeach; ?>
        <li><a href="<?= e(url('/meniu')) ?>"><?= e(t('nav.menu')) ?></a></li>
        <?php if (\Fumuri\Controllers\BrandController::on('atlas')): ?><li><a href="<?= e(url('/meat-atlas')) ?>">Meat Atlas</a></li><?php endif; ?>
        <?php if (\Fumuri\Services\Reservations::enabled()): ?><li><a href="<?= e(url('/rezervari')) ?>"><?= e(t('nav.reservations')) ?></a></li><?php endif; ?>
        <?php if (\Fumuri\Services\Catering::enabled()): ?><li><a href="<?= e(url('/catering')) ?>"><?= e(t('nav.catering')) ?></a></li><?php endif; ?>
        <?php if (\Fumuri\Services\Club::enabled()): ?><li><a href="<?= e(url('/club')) ?>">FUMURI Club</a></li><?php endif; ?>
        <li><a href="<?= e(url('/contact')) ?>"><?= e(t('nav.contact')) ?></a></li>
        <?php if (count($enabledLocales) > 1): ?>
        <li class="site-nav__langs">
          <?php foreach ($enabledLocales as $loc): ?>
          <a href="<?= e(url($path ?? '/', [], $loc)) ?>" hreflang="<?= e($loc) ?>" lang="<?= e($loc) ?>"<?= $loc === $locale ? ' aria-current="true"' : '' ?>><?= e(strtoupper($loc)) ?></a>
          <?php endforeach; ?>
        </li>
        <?php endif; ?>
      </ul>
    </nav>
    <div class="site-header__actions">
      <?php if ($phone !== ''): ?>
      <a class="header-phone" href="<?= e(tel_href($phone)) ?>" aria-label="<?= e(t('a11y.call')) ?> <?= e($phone) ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25c1.1.37 2.3.57 3.6.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg>
        <span><?= e($phone) ?></span>
      </a>
      <?php endif; ?>
      <?php if (empty($hideCartButton)): ?>
      <button class="cart-button" type="button" data-cart-open aria-haspopup="dialog" aria-controls="cart-drawer" data-label="<?= e(t('cart.title')) ?>" aria-label="<?= e(t('cart.title') . ($cartCount > 0 ? ' ' . qty_fmt($cartCount) : '')) ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16l-1.4 9.2a2 2 0 0 1-2 1.8H7.4a2 2 0 0 1-2-1.8zM8.5 7a3.5 3.5 0 0 1 7 0" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span class="cart-button__label"><?= e(t('cart.title')) ?></span>
        <span class="cart-button__count" data-cart-count<?= $cartCount > 0 ? '' : ' hidden' ?>><?= e(qty_fmt($cartCount)) ?></span>
      </button>
      <?php endif; ?>
      <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
        <span class="sr-only"><?= e(t('a11y.menu')) ?></span><i aria-hidden="true"></i>
      </button>
    </div>
  </div>
</header>

<?php if (defined('FUMURI_MAINTENANCE_PREVIEW')): ?>
<p class="flash flash--error maintenance-note" role="status">Mod de mentenanță activ: vizitatorii văd pagina de așteptare. Tu vezi site-ul pentru că ești autentificat în Control Center.</p>
<?php endif; ?>
<?php if ($flashes): ?>
<div class="flashes" role="status">
  <?php foreach ($flashes as $f): ?><p class="flash flash--<?= e($f['type']) ?>"><?= e($f['message']) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>

<main id="continut" tabindex="-1">
<?= $content ?>
</main>

<?= View::partial('public/partials/footer', ['path' => $path ?? '/']) ?>

<?php if (empty($hideCartButton)): ?>
<div class="order-bar<?= $cartCount > 0 ? ' is-visible' : '' ?><?= !empty($stickyOrder) ? ' order-bar--campaign' : '' ?>" data-order-bar role="region" aria-label="<?= e(t('cart.title')) ?>">
  <a class="order-bar__cta" href="#platouri" data-order-bar-empty<?= $cartCount > 0 || empty($stickyOrder) ? ' hidden' : '' ?>><?= e(t(!empty($stickyDishes) ? 'campaign.cta_order_dishes' : 'campaign.cta_order')) ?></a>
  <button class="order-bar__cart" type="button" data-cart-open<?= $cartCount > 0 ? '' : ' hidden' ?> data-order-bar-cart>
    <span><span data-cart-count><?= e(qty_fmt($cartCount)) ?></span> <?= e(t('cart.in_cart')) ?></span>
    <strong><?= e(t('cart.checkout')) ?> <span data-cart-total></span></strong>
  </button>
</div>

<div class="drawer" id="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title" hidden data-cart-drawer>
  <div class="drawer__scrim" data-cart-close></div>
  <div class="drawer__panel" tabindex="-1">
    <header class="drawer__head">
      <h2 id="cart-drawer-title"><?= e(t('cart.title')) ?></h2>
      <button type="button" class="icon-btn" data-cart-close aria-label="<?= e(t('a11y.close')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
    </header>
    <div class="drawer__body" data-cart-body aria-live="polite"></div>
    <footer class="drawer__foot" data-cart-foot hidden>
      <dl class="totals" data-cart-totals></dl>
      <a class="btn btn--primary btn--block" href="<?= e(url('/comanda')) ?>"><?= e(t('cart.checkout')) ?></a>
      <a class="drawer__link" href="<?= e(url('/cos')) ?>"><?= e(t('cart.view')) ?></a>
    </footer>
  </div>
</div>
<?php endif; ?>

<div class="toast" role="status" aria-live="polite" data-toast hidden></div>

<?php if ($hasTracking): ?>
<section class="consent" aria-labelledby="consent-title" data-consent data-save-label="<?= e(t('consent.save')) ?>" hidden>
  <div class="consent__box">
    <h2 id="consent-title"><?= e(t('consent.title')) ?></h2>
    <p><?= e(t('consent.text')) ?> <a href="<?= e(url('/politica-de-cookies')) ?>"><?= e(t('consent.more')) ?></a></p>
    <form class="consent__options" data-consent-form hidden>
      <label><input type="checkbox" checked disabled> <?= e(t('consent.necessary')) ?></label>
      <label><input type="checkbox" name="analytics"> <?= e(t('consent.analytics')) ?></label>
      <label><input type="checkbox" name="marketing"> <?= e(t('consent.marketing')) ?></label>
    </form>
    <div class="consent__actions">
      <button type="button" class="btn btn--ghost" data-consent-reject><?= e(t('consent.reject')) ?></button>
      <button type="button" class="btn btn--ghost" data-consent-custom><?= e(t('consent.customize')) ?></button>
      <button type="button" class="btn btn--primary" data-consent-accept><?= e(t('consent.accept')) ?></button>
    </div>
  </div>
</section>
<?php endif; ?>

<script type="module" src="<?= e(asset('app.js')) ?>"></script>
</body>
</html>
