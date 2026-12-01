<?php
/** Lista paginilor de continut. */
use Fumuri\Controllers\Admin\PagesController as P;

$review = count(array_filter($rows, static fn($r) => (int)$r['needs_review'] === 1 && (int)$r['is_published'] === 1));
?>
<?php if ($review > 0): ?>
<p class="alert alert--warning"><strong><?= $review ?> <?= $review === 1 ? 'pagină publicată este marcată' : 'pagini publicate sunt marcate' ?> „de verificat”.</strong> Sunt modele de text: citește-le, adaptează-le la situația restaurantului (ideal împreună cu un jurist) și bifează „Am verificat conținutul acestei pagini”.</p>
<?php endif; ?>

<div class="toolbar">
  <p><strong><?= count($rows) ?></strong> <?= count($rows) === 1 ? 'pagină' : 'pagini' ?></p>
  <span class="spacer"></span>
  <a class="btn btn--primary" href="<?= e(admin_url('pagini/nou')) ?>">Adaugă o pagină</a>
</div>

<section class="card card--flush">
  <?php if (!$rows): ?>
    <p class="empty">Nu există nicio pagină. Adaugă prima pagină cu butonul de mai sus.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Titlu</th><th>Adresă</th><th>Tip</th><th>Stare</th><th>În subsol</th><th>Modificată</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $legal = $r['kind'] === 'legal' || in_array($r['slug'], P::LINKED_SLUGS, true); ?>
      <tr>
        <td><a href="<?= e(admin_url('pagini/' . (int)$r['id'])) ?>"><strong><?= e($r['title']) ?></strong></a>
          <?php if ((int)$r['needs_review'] === 1): ?> <span class="badge badge--review">de verificat</span><?php endif; ?></td>
        <td><?php if ((int)$r['is_published'] === 1): ?><a href="<?= e(url('/' . $r['slug'], [], 'ro')) ?>" target="_blank" rel="noopener">/<?= e($r['slug']) ?></a><?php else: ?><span class="muted">/<?= e($r['slug']) ?></span><?php endif; ?></td>
        <td><?= e(P::KINDS[$r['kind']] ?? $r['kind']) ?></td>
        <td><?= yesno($r['is_published'], 'Publicată', 'Ascunsă') ?></td>
        <td><?= (int)$r['show_in_footer'] === 1 ? 'da' : '<span class="muted">nu</span>' ?></td>
        <td class="nowrap"><?= e(dmy($r['updated_at'] ?: $r['created_at'])) ?></td>
        <td class="actions">
          <a class="btn btn--sm" href="<?= e(admin_url('pagini/' . (int)$r['id'])) ?>">Modifică</a>
          <?php if (!$legal): ?>
            <?= post_button(admin_url('pagini/' . (int)$r['id'] . '/sterge'), 'Șterge', ['confirm' => 'Ștergi definitiv pagina „' . $r['title'] . '”, împreună cu traducerile ei?', 'class' => 'btn btn--sm btn--danger']) ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<p class="hint">Paginile juridice (termeni, confidențialitate, cookies, anulare) și cele către care site-ul are linkuri fixe nu pot fi șterse – doar ascunse. Datele firmei din aceste pagini se completează automat din <a href="<?= e(admin_url('setari')) ?>">Setări generale</a>.</p>
