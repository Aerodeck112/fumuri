<?php
/**
 * Rand de meniu: nume, gramaj, ingrediente, pret (+ buton de adaugare cand produsul se poate comanda).
 * @var array $p  @var bool $canAdd  @var ?int $campaignId  @var bool $soldOut
 */
use Fumuri\Core\View;
use Fumuri\Services\Catalog;

$size = Catalog::sizeLabel($p);
$serves = Catalog::servesLabel($p);
?>
<li class="menu-row<?= $p['image'] ? ' menu-row--photo' : '' ?>">
  <?php if ($p['image']): ?>
  <a class="menu-row__thumb" href="<?= e(url('/produs/' . $p['slug'], !empty($campaignId) ? ['c' => $campaignId] : [])) ?>" tabindex="-1" aria-hidden="true"><?= picture($p['image'], '', '96px') ?></a>
  <?php endif; ?>
  <div class="menu-row__main">
    <h3 class="menu-row__name">
      <a href="<?= e(url('/produs/' . $p['slug'], !empty($campaignId) ? ['c' => $campaignId] : [])) ?>"><?= e($p['name']) ?></a>
      <?php if ($size !== '' || $serves !== ''): ?><span class="menu-row__size"><?= e(trim($size . ($serves !== '' ? ($size !== '' ? ', ' : '') . $serves : ''))) ?></span><?php endif; ?>
    </h3>
    <?php if ($p['ingredients']): ?><p class="menu-row__desc"><?= e($p['ingredients']) ?></p><?php endif; ?>
    <?php if (!empty($soldOut)): ?><p class="stock stock--out"><?= e(t('product.sold_out')) ?></p><?php endif; ?>
  </div>
  <div class="menu-row__price">
    <strong><?= e(money((int)$p['price_cents'])) ?></strong>
    <?php if (!empty($canAdd) && Catalog::hasOptions((int)$p['id'])): ?>
      <a class="add__quick" href="<?= e(url('/produs/' . $p['slug'], !empty($campaignId) ? ['c' => $campaignId] : [])) ?>" aria-label="<?= e(t('cart.choose_named', ['name' => $p['name']])) ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      </a>
    <?php elseif (!empty($canAdd)): ?>
      <?= View::partial('public/partials/add', ['p' => $p, 'campaignId' => $campaignId ?? null, 'compact' => true]) ?>
    <?php endif; ?>
  </div>
</li>
