<?php
/** Vizualizarea unui jurnal. @var string $name @var string $filter @var array $lines @var int $size @var int $mtime @var array $logs */
use Fumuri\Services\Maintenance;
?>
<form class="filters" method="get" action="<?= e(admin_url('mentenanta/jurnal')) ?>">
  <div class="field"><label for="f">Jurnal</label>
    <select id="f" name="f">
      <?php foreach ($logs as $l): ?><option value="<?= e($l['name']) ?>"<?= $l['name'] === $name ? ' selected' : '' ?>><?= e($l['name']) ?> (<?= e(Maintenance::bytes($l['size'])) ?>)</option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="q">Conține textul</label><input type="search" id="q" name="q" value="<?= e($filter) ?>" maxlength="80" placeholder="de exemplu numărul comenzii"></div>
  <button class="btn btn--dark" type="submit">Afișează</button>
  <span class="spacer"></span>
  <a class="btn btn--sm" href="<?= e(admin_url('mentenanta/jurnal/descarca', ['f' => $name])) ?>">Descarcă</a>
  <a class="btn btn--sm" href="<?= e(admin_url('mentenanta')) ?>#jurnale">Înapoi la Mentenanță</a>
</form>
<p class="muted small"><?= e(Maintenance::bytes($size)) ?> · modificat <?= e(date('d.m.Y H:i', $mtime)) ?> · ultimele <?= count($lines) ?> linii<?= $filter !== '' ? ' care conțin „' . e($filter) . '”' : '' ?> (cele mai noi jos)</p>
<section class="card card--flush">
  <?php if (!$lines): ?><p class="empty">Nicio linie de afișat.</p><?php else: ?>
  <pre class="log" tabindex="0"><?= e(implode("\n", $lines)) ?></pre>
  <?php endif; ?>
</section>
