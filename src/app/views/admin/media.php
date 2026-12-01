<?php
$kb = static fn(int $bytes): string => $bytes >= 1048576 ? qty_fmt(round($bytes / 1048576, 1)) . ' MB' : max(1, (int)round($bytes / 1024)) . ' KB';
$q = static fn(array $extra = []): array => array_filter(['folder' => $folder] + $extra, static fn($v) => $v !== '' && $v !== 1);
?>
<section class="card">
  <h2>Încarcă fotografii</h2>
  <form method="post" action="<?= e(admin_url('fotografii/incarca')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="field">
      <label for="f-files">Alege una sau mai multe fotografii</label>
      <input type="file" id="f-files" name="files[]" multiple required accept="image/jpeg,image/png,image/webp">
      <p class="hint">JPG, PNG sau WebP, cel mult <?= e($maxUpload) ?> fiecare și cel mult <?= (int)$maxFiles ?> fișiere odată. Fotografiile sunt micșorate automat și primesc variante optimizate pentru telefon. Le găsești apoi în dosarul „media”.</p>
    </div>
    <button class="btn btn--primary" type="submit">Încarcă fotografiile</button>
  </form>
</section>

<nav class="tabs" aria-label="Dosare">
  <a href="<?= e(admin_url('fotografii')) ?>"<?= $folder === '' ? ' aria-current="page"' : '' ?>>Toate <span class="muted small">(<?= (int)$all ?>)</span></a>
  <?php foreach ($folders as $fo): ?>
  <a href="<?= e(admin_url('fotografii', ['folder' => $fo['folder']])) ?>"<?= $folder === $fo['folder'] ? ' aria-current="page"' : '' ?>><?= e($fo['folder']) ?> <span class="muted small">(<?= (int)$fo['n'] ?>)</span></a>
  <?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
  <p class="empty">Nu există fotografii<?= $folder !== '' ? ' în acest dosar' : '' ?>. Încarcă prima fotografie cu formularul de mai sus.</p>
<?php else: ?>
<p class="hint" style="margin-bottom:12px">Textul alternativ descrie fotografia pentru persoanele care folosesc cititoare de ecran și pentru Google. O fotografie folosită de un produs, de o campanie sau pe prima pagină nu poate fi ștearsă.</p>
<div class="media-grid">
  <?php foreach ($rows as $m): $name = basename((string)$m['path']); ?>
  <figure class="media-item" id="m-<?= (int)$m['id'] ?>">
    <a href="<?= e(upload_url($m['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(upload_url($m['thumb'])) ?>" alt="<?= e((string)$m['alt']) ?>" loading="lazy" width="<?= (int)$m['width'] ?>" height="<?= (int)$m['height'] ?>"></a>
    <div>
      <strong><?= e($name) ?></strong>
      <span class="muted" style="display:block"><?= e($m['folder']) ?> · <?= (int)$m['width'] ?>×<?= (int)$m['height'] ?> px · <?= e($kb((int)$m['size_bytes'])) ?></span>
      <?php if ($m['used']): ?>
        <span class="badge badge--on" title="<?= e(implode(', ', $m['used'])) ?>">Folosită</span>
        <span class="muted" style="display:block"><?= e(excerpt(implode(', ', $m['used']), 90)) ?></span>
      <?php else: ?>
        <span class="badge badge--off">Nefolosită</span>
      <?php endif; ?>
      <form method="post" action="<?= e(admin_url('fotografii/alt')) ?>" style="margin-top:8px">
        <?= csrf_field() ?>
        <input type="hidden" name="path" value="<?= e($m['path']) ?>">
        <input type="hidden" name="folder" value="<?= e($folder) ?>">
        <label class="sr-only" for="alt-<?= (int)$m['id'] ?>">Text alternativ pentru <?= e($name) ?></label>
        <input type="text" id="alt-<?= (int)$m['id'] ?>" name="alt" value="<?= e((string)$m['alt']) ?>" maxlength="255" placeholder="Text alternativ">
        <button class="btn btn--sm" type="submit" style="margin-top:6px">Salvează textul</button>
      </form>
      <?php if (!$m['used']): ?>
      <div style="margin-top:6px"><?= post_button(admin_url('fotografii/sterge'), 'Șterge', ['confirm' => 'Ștergi definitiv fotografia „' . $name . '”?', 'class' => 'btn btn--sm btn--danger', 'fields' => ['path' => $m['path'], 'folder' => $folder]]) ?></div>
      <?php endif; ?>
    </div>
  </figure>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($pages > 1): ?>
<nav class="toolbar" aria-label="Pagini" style="margin-top:16px">
  <?php if ($page > 1): ?><a class="btn btn--sm" href="<?= e(admin_url('fotografii', $q(['pagina' => $page - 1]))) ?>">← Mai noi</a><?php endif; ?>
  <span class="muted">Pagina <?= (int)$page ?> din <?= (int)$pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn--sm" href="<?= e(admin_url('fotografii', $q(['pagina' => $page + 1]))) ?>">Mai vechi →</a><?php endif; ?>
</nav>
<?php endif; ?>
