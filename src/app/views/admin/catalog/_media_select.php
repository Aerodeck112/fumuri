<?php
/**
 * Alegerea unei imagini din biblioteca media, cu previzualizare.
 * Variabile: $name, $label, $value, $paths (string[]), $imgId, optional $hint, $empty (eticheta optiunii goale)
 */
$value = is_scalar($value ?? '') ? (string)($value ?? '') : '';
$fid = 'f-' . preg_replace('/[^a-z0-9]+/i', '-', $name);
$byFolder = [];
foreach ($paths as $path) {
    $byFolder[str_contains($path, '/') ? strstr($path, '/', true) : 'media'][] = $path;
}
$known = $value === '' || in_array($value, $paths, true);
?>
<div class="field">
  <label for="<?= e($fid) ?>"><?= e($label) ?></label>
  <div class="media-pick">
    <img id="<?= e($imgId) ?>"<?= $value !== '' ? ' src="' . e(upload_url($value)) . '"' : '' ?> alt="" width="110" height="82"<?= $value === '' ? ' hidden' : '' ?>>
    <div style="flex:1;min-width:0">
      <select id="<?= e($fid) ?>" name="<?= e($name) ?>" data-preview="#<?= e($imgId) ?>" data-base="<?= e(base_path() . '/uploads/') ?>">
        <option value=""><?= e($empty ?? '— fără fotografie —') ?></option>
        <?php if (!$known): ?><option value="<?= e($value) ?>" selected><?= e($value) ?> (nu este în bibliotecă)</option><?php endif; ?>
        <?php foreach ($byFolder as $folder => $list): ?>
        <optgroup label="<?= e($folder) ?>">
          <?php foreach ($list as $path): ?>
          <option value="<?= e($path) ?>"<?= $path === $value ? ' selected' : '' ?>><?= e(basename($path)) ?></option>
          <?php endforeach; ?>
        </optgroup>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($hint)): ?><p class="hint"><?= e($hint) ?></p><?php endif; ?>
    </div>
  </div>
</div>
