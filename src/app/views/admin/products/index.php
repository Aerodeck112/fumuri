<?php
use Fumuri\Services\Catalog;

$tabs = [
    '' => ['Toate', $counts['total'] ?? 0],
    'review' => ['De completat', $counts['review'] ?? 0],
    'alergeni' => ['Alergeni neconfirmați', $counts['alergeni'] ?? 0],
    'inactive' => ['Inactive', $counts['inactive'] ?? 0],
    'campanie' => ['În campanii', $counts['campanie'] ?? 0],
];
$tabQuery = array_filter(['q' => $f['q'], 'categorie' => $f['categorie']], static fn($v) => $v !== '' && $v !== 0);
$back = 'produse' . ($query ? '?' . http_build_query($query) : '');
$lastCat = false;
?>
<nav class="tabs" aria-label="Filtre rapide">
  <?php foreach ($tabs as $key => [$label, $n]): ?>
  <a href="<?= e(admin_url('produse', $tabQuery + ($key !== '' ? ['filtru' => $key] : []))) ?>"<?= $f['filtru'] === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="muted small">(<?= (int)$n ?>)</span></a>
  <?php endforeach; ?>
</nav>

<form class="filters" method="get" action="<?= e(admin_url('produse')) ?>">
  <div class="field"><label for="q">Caută</label><input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Denumire, adresă sau cod" maxlength="100"></div>
  <div class="field"><label for="categorie">Categorie</label>
    <select id="categorie" name="categorie">
      <option value="">Toate</option>
      <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $f['categorie'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?><?= $c['kind'] === 'bar' ? ' (bar)' : ($c['kind'] === 'seasonal' ? ' (sezonier)' : '') ?></option><?php endforeach; ?>
    </select></div>
  <?php if ($f['filtru'] !== ''): ?><input type="hidden" name="filtru" value="<?= e($f['filtru']) ?>"><?php endif; ?>
  <button class="btn btn--dark" type="submit">Filtrează</button>
  <?php if ($query): ?><a class="btn" href="<?= e(admin_url('produse')) ?>">Resetează</a><?php endif; ?>
</form>

<div class="toolbar">
  <p><strong><?= count($rows) ?></strong> <?= count($rows) === 1 ? 'produs' : 'produse' ?></p>
  <span class="spacer"></span>
  <a class="btn btn--primary" href="<?= e(admin_url('produse/nou', $f['categorie'] ? ['categorie' => $f['categorie']] : [])) ?>">Produs nou</a>
</div>

<?php if ($f['filtru'] === 'alergeni'): ?>
<p class="alert alert--info">Până când bifezi „Alergenii au fost confirmați de restaurant” în pagina produsului, site-ul afișează doar ingredientele și îndeamnă clientul să întrebe.</p>
<?php elseif ($f['filtru'] === 'review'): ?>
<p class="alert alert--info">Produsele de mai jos au informații lipsă. Completează-le, bifează „Datele sunt complete” și apoi activează produsul.</p>
<?php endif; ?>

<section class="card card--flush">
  <?php if (!$rows): ?>
    <p class="empty">Niciun produs pentru filtrele alese.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th><span class="sr-only">Fotografie</span></th><th>Produs</th><th class="num">Preț</th><th>Gramaj / volum</th><th class="num">Stoc</th><th>Stare</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $p):
        $cat = $p['category_id'] !== null ? (int)$p['category_id'] : 0;
        $orderable = (int)$p['is_orderable'] === 1 && (int)($p['category_orderable'] ?? 0) === 1;
        if ($cat !== $lastCat): $lastCat = $cat; ?>
      <tr><th colspan="7" scope="colgroup"><?= e($p['category_name'] ?? 'Fără categorie') ?><?= ($p['category_kind'] ?? '') === 'bar' ? ' · bar' : '' ?></th></tr>
      <?php endif; ?>
      <tr>
        <td><?php if ($p['image']): ?><img class="thumb" src="<?= e(upload_url($p['image'])) ?>" alt="" width="52" height="52" loading="lazy"><?php else: ?><span class="thumb" style="display:block" aria-hidden="true"></span><?php endif; ?></td>
        <td><a href="<?= e(admin_url('produse/' . $p['id'])) ?>"><strong><?= e($p['name']) ?></strong></a>
          <span class="sub"><?= e($p['category_name'] ?? 'Fără categorie') ?> · <span class="mono"><?= e($p['slug']) ?></span></span></td>
        <td class="num"><?php if ((int)$p['price_cents'] > 0): ?><strong><?= e(money((int)$p['price_cents'])) ?></strong><span class="sub">/ <?= e(Catalog::unitLabel($p)) ?></span><?php else: ?><span class="badge badge--review">fără preț</span><?php endif; ?></td>
        <td><?= e(Catalog::sizeLabel($p) ?: '—') ?></td>
        <td class="num"><?= $p['stock_mode'] === 'tracked' ? e(qty_fmt($p['stock_qty'])) . ' ' . e(Catalog::unitLabel($p)) : '<span class="muted">—</span>' ?></td>
        <td>
          <?= yesno((int)$p['is_active'] === 1) ?>
          <?= $orderable ? '<span class="badge badge--on">Comandabil</span>' : '<span class="badge badge--off">Doar în meniu</span>' ?>
          <?php if ((int)$p['is_extra'] === 1): ?><span class="badge">Supliment</span><?php endif; ?>
          <?php if ((int)$p['needs_review'] === 1): ?><span class="badge badge--review">De completat</span><?php endif; ?>
          <?php if ((int)$p['campaign_count'] > 0): ?><span class="sub">în <?= (int)$p['campaign_count'] ?> <?= (int)$p['campaign_count'] === 1 ? 'campanie' : 'campanii' ?></span><?php endif; ?>
        </td>
        <td class="actions">
          <a class="btn btn--sm" href="<?= e(admin_url('produse/' . $p['id'])) ?>">Editează</a>
          <?= post_button(admin_url('produse/' . $p['id'] . '/comuta'), (int)$p['is_active'] === 1 ? 'Dezactivează' : 'Activează', ['fields' => ['back' => $back]]) ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
