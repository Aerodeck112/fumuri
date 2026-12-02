<?php
/** FUMURI Club: setari, niveluri, recompense. @var array $s @var array $tiers @var array $rewards @var array $old */
use Fumuri\Core\View;

$v = static fn(string $k, mixed $d) => $old[$k] ?? $d;
$num = static fn(float $n): string => rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
$rows = $tiers;
while (count($rows) < 5) {
    $rows[] = ['name' => '', 'min' => '', 'cashback' => ''];
}
?>
<?= View::partial('admin/club/_tabs', ['tab' => 'settings']) ?>
<?php if (!$rulesReviewed): ?>
<p class="alert alert--warning">Regulamentul clubului este un <strong>model</strong>. Verifică-l și completează valabilitatea punctelor înainte de activare: <a href="<?= e(admin_url('pagini/' . (int)$rulesId)) ?>">deschide „Regulamentul FUMURI Club”</a>.</p>
<?php endif; ?>
<form method="post" action="<?= e(admin_url('club/setari')) ?>" class="card">
  <?= csrf_field() ?>
  <h2 class="card__title">Reguli</h2>
  <?= f_check('enabled', 'Club activ', $v('enabled', $s['enabled']), 'Afișează pagina FUMURI Club pe site, permite înscrierea și acordă puncte pentru comenzile finalizate.') ?>
  <div class="form-grid">
    <?= f_input('points_per_leu', 'Puncte pentru fiecare leu', $v('points_per_leu', $num($s['points_per_leu'])), ['hint' => 'Se calculează din valoarea comenzii, fără livrare și fără suma plătită din portofel.', 'attrs' => ['inputmode' => 'decimal']]) ?>
    <?= f_input('welcome', 'Puncte de bun venit', $v('welcome', $s['welcome']), ['hint' => 'La înscriere. 0 = fără bonus.', 'attrs' => ['inputmode' => 'numeric']]) ?>
    <?= f_input('referrer', 'Puncte pentru cel care recomandă', $v('referrer', $s['referrer']), ['hint' => 'După prima comandă finalizată a prietenului. 0 = fără bonus.', 'attrs' => ['inputmode' => 'numeric']]) ?>
    <?= f_input('referred', 'Puncte pentru cel recomandat', $v('referred', $s['referred']), ['hint' => 'La prima lui comandă finalizată. 0 = fără bonus.', 'attrs' => ['inputmode' => 'numeric']]) ?>
    <?= f_input('valid_days', 'Valabilitatea cupoanelor din recompense', $v('valid_days', $s['valid_days']), ['suffix' => 'zile', 'hint' => '0 = fără termen.', 'attrs' => ['inputmode' => 'numeric']]) ?>
  </div>
  <fieldset class="group">
    <legend>Niveluri</legend>
    <p class="hint">Nivelul se stabilește din punctele câștigate din comenzi. Primul nivel pornește de la 0. Cashback-ul (opțional) este procentul din valoarea comenzii care intră în portofelul membrului după finalizare. Lasă denumirea goală ca să elimini un nivel.</p>
    <div class="table-wrap"><table>
      <thead><tr><th>Denumire</th><th>De la (puncte)</th><th>Cashback (%)</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $i => $t): ?>
        <tr>
          <td><input type="text" name="tier_name[<?= $i ?>]" value="<?= e($old['tier_name'][$i] ?? $t['name']) ?>" maxlength="30" aria-label="Denumirea nivelului <?= $i + 1 ?>"></td>
          <td><input type="text" name="tier_min[<?= $i ?>]" value="<?= e($old['tier_min'][$i] ?? $t['min']) ?>" inputmode="numeric" aria-label="Pragul nivelului <?= $i + 1 ?>"></td>
          <td><input type="text" name="tier_cashback[<?= $i ?>]" value="<?= e($old['tier_cashback'][$i] ?? ($t['cashback'] === '' ? '' : $num((float)$t['cashback']))) ?>" inputmode="decimal" aria-label="Cashback-ul nivelului <?= $i + 1 ?>"></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </fieldset>
  <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează setările clubului</button></div>
</form>

<section class="card" id="recompense">
  <h2 class="card__title">Recompense</h2>
  <p class="hint">Membrul schimbă punctele pe un cupon de unică folosință, cu valoare fixă. Cuponul apare în contul lui și în <a href="<?= e(admin_url('promotii')) ?>">Promoții și cupoane</a> (cod care începe cu CLUB-).</p>
  <?php foreach (array_merge($rewards, [null]) as $rw): ?>
  <form method="post" action="<?= e(admin_url('club/recompensa')) ?>" class="reward-row">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($rw['id'] ?? 0) ?>">
    <div class="form-grid">
      <?= f_input('name', $rw ? 'Denumire' : 'Recompensă nouă', $rw['name'] ?? '', ['required' => true, 'id' => 'rw-name-' . (int)($rw['id'] ?? 0), 'attrs' => ['maxlength' => 150]]) ?>
      <?php foreach (array_diff(array_keys(\Fumuri\Core\I18n::SUPPORTED), ['ro']) as $loc): ?>
      <?= f_input('name_' . $loc, 'Denumire (' . strtoupper($loc) . ')', $rewardNames[(int)($rw['id'] ?? 0)][$loc] ?? '', ['id' => 'rw-name-' . $loc . '-' . (int)($rw['id'] ?? 0), 'hint' => 'Gol = apare denumirea în română.', 'attrs' => ['maxlength' => 150, 'lang' => $loc]]) ?>
      <?php endforeach; ?>
      <?= f_input('points_cost', 'Cost', $rw['points_cost'] ?? '', ['suffix' => 'puncte', 'required' => true, 'id' => 'rw-cost-' . (int)($rw['id'] ?? 0), 'attrs' => ['inputmode' => 'numeric']]) ?>
      <?= f_input('value', 'Valoarea cuponului', lei($rw['value_cents'] ?? null), ['suffix' => 'lei', 'required' => true, 'id' => 'rw-val-' . (int)($rw['id'] ?? 0), 'attrs' => ['inputmode' => 'decimal']]) ?>
      <?= f_input('min_order', 'Comandă minimă', lei($rw['min_order_cents'] ?? null), ['suffix' => 'lei', 'id' => 'rw-min-' . (int)($rw['id'] ?? 0), 'attrs' => ['inputmode' => 'decimal']]) ?>
      <?= f_input('sort', 'Ordine', $rw['sort'] ?? 0, ['id' => 'rw-sort-' . (int)($rw['id'] ?? 0), 'attrs' => ['inputmode' => 'numeric']]) ?>
    </div>
    <?= f_check('is_active', 'Activă', $rw['is_active'] ?? 1, null, 'rw-act-' . (int)($rw['id'] ?? 0)) ?>
    <div class="form-actions">
      <button class="btn <?= $rw ? '' : 'btn--primary' ?>" type="submit"><?= $rw ? 'Salvează recompensa' : 'Adaugă recompensa' ?></button>
      <?php if ($rw): ?><button class="btn btn--danger" type="submit" formaction="<?= e(admin_url('club/recompensa/' . (int)$rw['id'] . '/sterge')) ?>" data-confirm-click="Ștergi recompensa „<?= e($rw['name']) ?>”?">Șterge</button><?php endif; ?>
    </div>
  </form>
  <?php endforeach; ?>
</section>
