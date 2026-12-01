<?php
/** Layout FUMURI Control Center. Variabile: $title, $content, $flashes, $me, optional $bare (pagina fara meniu), $actions (HTML) */
use Fumuri\Controllers\Admin\AdminController;
use Fumuri\Core\App;
use Fumuri\Core\Auth;

$bare = !empty($bare);
$current = trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', strlen(base_path() . '/control')), '/');
$isActive = static function (string $path) use ($current): bool {
    if ($path === '') {
        return $current === '';
    }
    if ($path === 'comenzi') {
        return $current === 'comenzi' || (bool)preg_match('#^comenzi/(\d+|export|centralizator)#', $current);
    }
    return $current === $path || str_starts_with($current, $path . '/');
};
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Control Center') ?> – FUMURI Control Center</title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('admin.css')) ?>">
</head>
<body class="<?= $bare ? 'is-bare' : '' ?>">
<?php if (!$bare): ?>
<a class="skip" href="#main">Sari la conținut</a>
<aside class="side" id="side">
  <a class="side__brand" href="<?= e(admin_url()) ?>">
    <svg aria-hidden="true"><use href="<?= e(asset('img/brand.svg')) ?>#mark"/></svg>
    <span><strong>FUMURI</strong><small>Control Center</small></span>
  </a>
  <nav aria-label="Meniu administrare">
    <?php foreach (AdminController::NAV as $section => $items):
        $visible = array_values(array_filter($items, static fn($i) => Auth::can($i[2])));
        if (!$visible) { continue; } ?>
    <h2><?= e($section) ?></h2>
    <ul>
      <?php foreach ($visible as [$label, $path]): ?>
      <li><a href="<?= e(admin_url($path)) ?>"<?= $isActive($path) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endforeach; ?>
  </nav>
  <p class="side__ver">v<?= e(App::version()) ?></p>
</aside>
<?php endif; ?>

<div class="shell">
  <?php if (!$bare): ?>
  <header class="top">
    <button class="top__menu" type="button" aria-controls="side" aria-expanded="false" data-side-toggle><span class="sr-only">Meniu</span><i></i></button>
    <h1><?= e($title ?? '') ?></h1>
    <div class="top__right">
      <a href="<?= e(url('/', [], 'ro')) ?>" target="_blank" rel="noopener">Vezi site-ul</a>
      <a href="<?= e(admin_url('profil')) ?>"><?= e($me['name'] ?? '') ?></a>
      <form method="post" action="<?= e(admin_url('logout')) ?>" class="inline"><?= csrf_field() ?><button type="submit" class="linkbtn">Ieșire</button></form>
    </div>
  </header>
  <?php endif; ?>
  <main id="main" class="main">
    <?php if (!$bare): foreach (($flashes ?? []) as $f): ?>
    <p class="alert alert--<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></p>
    <?php endforeach; endif; ?>
    <?= $content ?>
  </main>
</div>
<script type="module" src="<?= e(asset('admin.js')) ?>" nonce="<?= e(App::nonce()) ?>"></script>
</body>
</html>
