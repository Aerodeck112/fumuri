<?php
use Fumuri\Controllers\Admin\CategoriesController;
use Fumuri\Core\View;

$id = (int)($row['id'] ?? 0);
$has = static fn(string $k): bool => array_key_exists($k, $old);
$scalar = static fn(mixed $v): string => is_scalar($v) ? (string)$v : '';
$val = static fn(string $k, mixed $default = ''): string => $has($k) ? $scalar($old[$k]) : $scalar($row[$k] ?? $default);
$chk = static fn(string $k, int $default = 0): bool => $has($k) ? $scalar($old[$k]) === '1' : (int)($row[$k] ?? $default) === 1;
?>
<p class="lead">Categoriile grupează produsele în meniu. Cele de tip „Bar” sunt de regulă doar de prezentare și nu se comandă online.</p>

<section class="card card--flush">
  <?php if (!$rows): ?>
    <p class="empty">Nu există nicio categorie. Adaugă prima categorie cu formularul de mai jos.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Categorie</th><th>Tip</th><th>Comandă online</th><th>Stare</th><th class="num">Ordine</th><th class="num">Produse</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $c): ?>
      <tr>
        <td><a href="<?= e(admin_url('categorii', ['edit' => $c['id']])) ?>#formular"><strong><?= e($c['name']) ?></strong></a><span class="sub"><span class="mono"><?= e($c['slug']) ?></span><?= $c['note'] ? ' · ' . e(excerpt($c['note'], 60)) : '' ?></span></td>
        <td><?= e(CategoriesController::KINDS[$c['kind']] ?? $c['kind']) ?></td>
        <td><?= yesno((int)$c['is_orderable'] === 1, 'Da', 'Nu') ?></td>
        <td><?= yesno((int)$c['is_active'] === 1, 'Activă', 'Inactivă') ?></td>
        <td class="num"><?= (int)$c['sort'] ?></td>
        <td class="num"><a href="<?= e(admin_url('produse', ['categorie' => $c['id']])) ?>"><?= (int)$c['product_count'] ?></a><?php if ((int)$c['active_count'] !== (int)$c['product_count']): ?><span class="sub"><?= (int)$c['active_count'] ?> active</span><?php endif; ?></td>
        <td class="actions">
          <a class="btn btn--sm" href="<?= e(admin_url('categorii', ['edit' => $c['id']])) ?>#formular">Editează</a>
          <?php if ((int)$c['product_count'] === 0): ?>
            <?= post_button(admin_url('categorii/' . $c['id'] . '/sterge'), 'Șterge', ['confirm' => 'Ștergi categoria „' . $c['name'] . '”?', 'class' => 'btn btn--sm btn--danger']) ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<p class="hint" style="margin:-8px 0 18px">O categorie poate fi ștearsă doar dacă nu are produse. Altfel, dezactiveaz-o.</p>

<section class="card" id="formular">
  <h2><?= $id ? 'Editează categoria „' . e($row['name']) . '”' : 'Categorie nouă' ?></h2>
  <form method="post" action="<?= e(admin_url('categorii/salveaza')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="_form" value="category">
    <div class="form-grid">
      <?= f_input('name', 'Denumire', $val('name'), ['required' => true, 'attrs' => ['maxlength' => 150]]) ?>
      <?= f_input('slug', 'Adresă (slug)', $val('slug'), ['hint' => 'Se completează singură din denumire. Trebuie să fie unică.', 'attrs' => ['maxlength' => 120, 'data-slug-source' => '#f-name', 'autocomplete' => 'off']]) ?>
      <?= f_select('kind', 'Tip', CategoriesController::KINDS, $val('kind', 'food')) ?>
      <?= f_input('sort', 'Ordine de afișare', $val('sort', 0), ['hint' => 'Numerele mici apar primele în meniu.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 7]]) ?>
      <?= f_input('note', 'Notă afișată sub titlu', $val('note'), ['class' => 'wide', 'hint' => 'Opțional, o propoziție scurtă (de exemplu despre gramaje sau garnituri).', 'attrs' => ['maxlength' => 255]]) ?>
      <?= f_textarea('description', 'Descriere', $val('description'), ['rows' => 3, 'class' => 'wide', 'attrs' => ['maxlength' => 5000]]) ?>
    </div>
    <?= f_check('is_active', 'Activă', $chk('is_active', 1), 'Categoria și produsele ei apar în meniu.') ?>
    <?= f_check('is_orderable', 'Produsele pot fi comandate online', $chk('is_orderable', 1), 'Debifează pentru categoriile doar de prezentare (de exemplu băuturile de la bar).') ?>
    <fieldset class="group">
      <legend>SEO</legend>
      <?= f_input('seo_title', 'Titlu pentru Google', $val('seo_title'), ['hint' => 'Opțional.', 'attrs' => ['maxlength' => 190]]) ?>
      <?= f_textarea('seo_description', 'Descriere pentru Google', $val('seo_description'), ['rows' => 2, 'hint' => 'Opțional, cel mult 320 de caractere.', 'attrs' => ['maxlength' => 320]]) ?>
    </fieldset>
    <?= View::partial('admin/catalog/_translations', ['tr' => $tr, 'fields' => [
        'name' => ['Denumire', 'input', 150],
        'note' => ['Notă afișată sub titlu', 'input', 255],
        'description' => ['Descriere', 'textarea', 5000],
    ]]) ?>
    <div class="form-actions">
      <button class="btn btn--primary" type="submit"><?= $id ? 'Salvează categoria' : 'Adaugă categoria' ?></button>
      <?php if ($id): ?><a class="btn" href="<?= e(admin_url('categorii')) ?>">Renunță</a><?php endif; ?>
    </div>
  </form>
</section>
