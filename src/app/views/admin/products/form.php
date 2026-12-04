<?php
use Fumuri\Core\View;
use Fumuri\Services\Catalog;

$id = (int)($p['id'] ?? 0);
$has = static fn(string $k): bool => array_key_exists($k, $old);
$scalar = static fn(mixed $v): string => is_scalar($v) ? (string)$v : '';
/** Valoarea unui camp text: ce a scris utilizatorul (dupa o eroare) sau valoarea salvata. */
$val = static fn(string $k, mixed $default = ''): string => $has($k) ? $scalar($old[$k]) : $scalar($p[$k] ?? $default);
$num = static fn(string $k): string => $has($k) ? $scalar($old[$k]) : (isset($p[$k]) ? qty_fmt($p[$k]) : '');
$chk = static fn(string $k, int $default = 0): bool => $has($k) ? $scalar($old[$k]) === '1' : (int)($p[$k] ?? $default) === 1;

$catOptions = ['' => '— alege categoria —'];
foreach ($categories as $c) {
    $catOptions[(int)$c['id']] = $c['name'] . ($c['kind'] === 'bar' ? ' (bar)' : ($c['kind'] === 'seasonal' ? ' (sezonier)' : '')) . ((int)$c['is_orderable'] === 1 ? '' : ' – nu se comandă online');
}
$unitOptions = [];
foreach (Catalog::UNITS as $key => [$short, $long]) {
    $unitOptions[$key] = $long . ' (' . $short . ')';
}
$needsReview = (int)($p['needs_review'] ?? 0) === 1;
$stockShown = isset($p['stock_qty']) ? qty_fmt($p['stock_qty']) : '0';
?>
<div class="toolbar">
  <a class="btn btn--sm" href="<?= e(admin_url('produse')) ?>">← Toate produsele</a>
  <?php if ($id): ?>
    <?= yesno((int)$p['is_active'] === 1) ?>
    <?php if ($needsReview): ?><span class="badge badge--review">De completat</span><?php endif; ?>
    <span class="spacer"></span>
    <?php if ((int)$p['is_active'] === 1): ?><a class="btn btn--sm" href="<?= e(url('/produs/' . $p['slug'], [], 'ro')) ?>" target="_blank" rel="noopener">Vezi pe site</a><?php endif; ?>
  <?php endif; ?>
</div>

<form method="post" action="<?= e(admin_url('produse/salveaza')) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <input type="hidden" name="_form" value="product">

  <?php if ($needsReview): ?>
  <div class="alert alert--warning">
    <strong>Produsul are date de completat.</strong>
    <?php if (!empty($p['review_note'])): ?><p style="font-weight:400;margin:4px 0 10px"><?= e($p['review_note']) ?></p><?php endif; ?>
    <?= f_check('review_done', 'Datele sunt complete', $chk('review_done'), 'Bifează după ce ai completat ce lipsea. Nota de mai sus dispare la salvare.') ?>
  </div>
  <?php endif; ?>

  <div class="grid grid--side">
    <div>
      <section class="card">
        <h2>Date de bază</h2>
        <div class="form-grid">
          <?= f_input('name', 'Denumire', $val('name'), ['required' => true, 'class' => 'wide', 'attrs' => ['maxlength' => 190]]) ?>
          <?= f_input('slug', 'Adresă (slug)', $val('slug'), ['hint' => 'Apare în adresa paginii: /produs/adresa-produsului. Se completează singură din denumire. Trebuie să fie unică.', 'attrs' => ['maxlength' => 160, 'data-slug-source' => '#f-name', 'autocomplete' => 'off']]) ?>
          <?= f_select('category_id', 'Categorie', $catOptions, $val('category_id'), ['attrs' => ['required' => true]]) ?>
          <?= f_input('sku', 'Cod intern (SKU)', $val('sku'), ['hint' => 'Opțional.', 'attrs' => ['maxlength' => 60]]) ?>
          <?= f_textarea('short_description', 'Descriere scurtă', $val('short_description'), ['rows' => 2, 'class' => 'wide', 'hint' => 'Una-două propoziții afișate în liste, sub denumire.', 'attrs' => ['maxlength' => 500]]) ?>
          <?= f_textarea('description', 'Descriere', $val('description'), ['rows' => 5, 'class' => 'wide', 'hint' => 'Text mai lung, afișat în pagina produsului.', 'attrs' => ['maxlength' => 10000]]) ?>
          <?= f_textarea('ingredients', 'Ingrediente', $val('ingredients'), ['rows' => 3, 'class' => 'wide', 'hint' => 'Separă ingredientele cu virgule, de exemplu: pulpă de porc afumată, chiflă brioche, sos BBQ.', 'attrs' => ['maxlength' => 5000]]) ?>
        </div>
      </section>

      <section class="card">
        <h2>Preț și cantitate</h2>
        <div class="form-grid">
          <?= f_input('price', 'Preț', $has('price') ? $scalar($old['price']) : lei($p['price_cents'] ?? null), ['suffix' => 'lei', 'hint' => 'De exemplu 175 sau 41,50. Un produs fără preț nu poate fi activ.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?>
          <?= f_input('compare_price', 'Preț vechi (tăiat)', $has('compare_price') ? $scalar($old['compare_price']) : lei($p['compare_price_cents'] ?? null), ['suffix' => 'lei', 'hint' => 'Opțional. Trebuie să fie mai mare decât prețul.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?>
          <?= f_input('vat_rate', 'Cotă TVA', $num('vat_rate'), ['suffix' => '%', 'hint' => 'Opțional.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 6]]) ?>
          <?= f_select('unit_type', 'Se vinde la', $unitOptions, $val('unit_type', 'bucata')) ?>
          <?= f_input('unit_label', 'Etichetă unitate', $val('unit_label'), ['hint' => 'Opțional. Înlocuiește eticheta obișnuită (de exemplu „buc.”).', 'attrs' => ['maxlength' => 60]]) ?>
          <?= f_input('weight_grams', 'Gramaj', $val('weight_grams'), ['suffix' => 'g', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 7]]) ?>
          <?= f_input('volume_ml', 'Volum', $val('volume_ml'), ['suffix' => 'ml', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 6]]) ?>
          <?= f_input('serves_min', 'Persoane (de la)', $val('serves_min'), ['hint' => 'Pentru câte persoane este porția. Opțional.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 3]]) ?>
          <?= f_input('serves_max', 'Persoane (până la)', $val('serves_max'), ['hint' => 'Lasă gol dacă este un număr fix.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 3]]) ?>
        </div>
      </section>

      <section class="card">
        <h2>Alergeni</h2>
        <fieldset class="group">
          <legend>Produsul conține</legend>
          <div class="form-grid">
            <?php foreach ($allergens as $a): ?>
            <div class="field field--check"><label class="check"><input type="checkbox" name="allergens[]" value="<?= (int)$a['id'] ?>"<?= in_array((int)$a['id'], $selAllergens, true) ? ' checked' : '' ?>> <span><?= e($a['name']) ?></span></label></div>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <?= f_input('allergens_note', 'Notă despre alergeni', $val('allergens_note'), ['hint' => 'Opțional, de exemplu: „Poate conține urme de arahide”.', 'attrs' => ['maxlength' => 500]]) ?>
        <?= f_check('allergens_confirmed', 'Alergenii au fost confirmați de restaurant', $chk('allergens_confirmed'), 'Doar după ce bifezi aici, alergenii sunt afișați pe site. Până atunci clientul vede doar ingredientele și îndemnul de a întreba restaurantul.') ?>
      </section>

      <section class="card">
        <h2>Opțiuni suplimentare</h2>
        <?php if (!$groups): ?>
          <p class="muted">Nu există grupuri de opțiuni. Le poți crea în <a href="<?= e(admin_url('optiuni')) ?>">Opțiuni suplimentare</a>.</p>
        <?php else: ?>
          <p class="hint" style="margin-bottom:10px">Clientul le poate alege când adaugă produsul în coș (de exemplu „+ cartofi prăjiți”). Grupurile se administrează în <a href="<?= e(admin_url('optiuni')) ?>">Opțiuni suplimentare</a>.</p>
          <?php foreach ($groups as $g): ?>
          <div class="field field--check"><label class="check"><input type="checkbox" name="option_groups[]" value="<?= (int)$g['id'] ?>"<?= in_array((int)$g['id'], $selGroups, true) ? ' checked' : '' ?>>
            <span><?= e($g['name']) ?><small><?= (int)$g['options_count'] ?> <?= (int)$g['options_count'] === 1 ? 'opțiune activă' : 'opțiuni active' ?><?= (int)$g['is_active'] === 1 ? '' : ' · grup inactiv, nu se afișează' ?></small></span></label></div>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>

      <section class="card">
        <h2>SEO</h2>
        <?= f_input('seo_title', 'Titlu pentru Google', $val('seo_title'), ['hint' => 'Opțional. Dacă rămâne gol, se folosește denumirea.', 'attrs' => ['maxlength' => 190]]) ?>
        <?= f_textarea('seo_description', 'Descriere pentru Google', $val('seo_description'), ['rows' => 2, 'hint' => 'Opțional, cel mult 320 de caractere.', 'attrs' => ['maxlength' => 320]]) ?>
      </section>

      <?= View::partial('admin/catalog/_translations', ['tr' => $tr, 'fields' => [
          'name' => ['Denumire', 'input', 190],
          'unit_label' => ['Etichetă unitate', 'input', 60],
          'short_description' => ['Descriere scurtă', 'textarea', 500],
          'description' => ['Descriere', 'textarea', 10000],
          'ingredients' => ['Ingrediente', 'textarea', 5000],
          'allergens_note' => ['Notă despre alergeni', 'textarea', 500],
      ]]) ?>
    </div>

    <div>
      <section class="card">
        <h2>Vizibilitate și vânzare</h2>
        <?= f_check('is_active', 'Activ', $chk('is_active'), 'Apare pe site. Este nevoie de preț.') ?>
        <?= f_check('is_orderable', 'Poate fi comandat online', $chk('is_orderable', 1), 'Debifează pentru produsele doar de prezentare.') ?>
        <?= f_check('is_featured', 'Recomandat pe prima pagină', $chk('is_featured'), 'Are nevoie de fotografie.') ?>
        <?= f_check('is_extra', 'Supliment oferit în coș', $chk('is_extra'), 'Sosuri, garnituri: sunt propuse clientului înainte de comandă.') ?>
        <?= f_check('exclude_from_promotions', 'Exclus din promoții și cupoane', $chk('exclude_from_promotions'), 'Reducerile nu se aplică acestui produs.') ?>
        <?= f_input('sort', 'Ordine de afișare', $val('sort', 0), ['hint' => 'Numerele mici apar primele în categorie.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 7]]) ?>
      </section>

      <section class="card">
        <h2>Fotografie</h2>
        <?= View::partial('admin/catalog/_media_select', ['name' => 'image', 'label' => 'Din biblioteca de fotografii', 'value' => $val('image'), 'paths' => $media, 'imgId' => 'img-product']) ?>
        <div class="field">
          <label for="f-image_upload">sau încarcă o fotografie nouă</label>
          <input type="file" id="f-image_upload" name="image_upload" accept="image/jpeg,image/png,image/webp">
          <p class="hint">JPG, PNG sau WebP, cel mult <?= e($maxUpload) ?>. Fotografia încărcată o înlocuiește pe cea aleasă din listă.</p>
        </div>
      </section>

      <section class="card">
        <h2>Stoc și limite de comandă</h2>
        <?= f_select('stock_mode', 'Stoc', ['none' => 'Nelimitat (fără evidență)', 'tracked' => 'Urmărit (scade la fiecare comandă)'], $val('stock_mode', 'none')) ?>
        <input type="hidden" name="stock_qty_shown" value="<?= e($stockShown) ?>">
        <div class="form-grid">
          <?= f_input('stock_qty', 'Cantitate în stoc', $has('stock_qty') ? $scalar($old['stock_qty']) : $stockShown, ['hint' => 'Contează doar la stoc urmărit. La 0, produsul nu mai poate fi comandat.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?>
          <?= f_input('qty_step', 'Pas de cantitate', $num('qty_step'), ['hint' => 'De regulă 1. Pentru vânzare la kg poți folosi 0,5.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 10]]) ?>
          <?= f_input('min_qty', 'Cantitate minimă', $num('min_qty'), ['attrs' => ['inputmode' => 'decimal', 'maxlength' => 10]]) ?>
          <?= f_input('max_qty', 'Cantitate maximă', $num('max_qty'), ['hint' => 'Pe comandă. Gol = fără limită.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 10]]) ?>
          <?= f_input('capacity_units', 'Unități de capacitate', $num('capacity_units'), ['hint' => 'Cât ocupă o bucată din capacitatea de producție a unui interval (vezi Capacitate și intervale).', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 8]]) ?>
          <?= f_input('lead_time_hours', 'Timp de pregătire', $val('lead_time_hours', 0), ['suffix' => 'ore', 'hint' => 'Cu câte ore înainte trebuie comandat. 0 = fără restricție.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 3]]) ?>
        </div>
      </section>

      <?php if (!$needsReview): ?>
      <details class="box"<?= $chk('needs_review') ? ' open' : '' ?>>
        <summary>Marchează „de completat”</summary>
        <div>
          <?= f_check('needs_review', 'Produsul are date de completat', $chk('needs_review'), 'Apare în lista „De completat” și în lista de verificare de pe panoul principal.') ?>
          <?= f_input('review_note', 'Ce lipsește', $val('review_note'), ['attrs' => ['maxlength' => 500]]) ?>
        </div>
      </details>
      <?php endif; ?>

      <?php if ($campaigns): ?>
      <section class="card">
        <h2>Campanii</h2>
        <ul class="small">
          <?php foreach ($campaigns as $c): ?><li><a href="<?= e(admin_url('campanii/' . $c['id'])) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?>
        </ul>
        <p class="hint">Produsele unei campanii se aleg din pagina campaniei.</p>
      </section>
      <?php endif; ?>
    </div>
  </div>

  <div class="form-actions form-actions--sticky">
    <button class="btn btn--primary" type="submit">Salvează produsul</button>
    <a class="btn" href="<?= e(admin_url('produse')) ?>">Renunță</a>
  </div>
</form>

<?php if ($id): ?>
<section class="card" style="margin-top:18px">
  <h2>Șterge produsul</h2>
  <?php if ($orderCount > 0): ?>
    <p class="muted">Produsul apare în <?= (int)$orderCount ?> <?= $orderCount === 1 ? 'comandă' : 'comenzi' ?> și nu poate fi șters. Dacă nu îl mai vinzi, debifează „Activ” și salvează.</p>
  <?php else: ?>
    <p class="lead">Produsul nu apare în nicio comandă, deci poate fi șters definitiv. Fotografia rămâne în bibliotecă.</p>
    <?= post_button(admin_url('produse/' . $id . '/sterge'), 'Șterge produsul', ['confirm' => 'Ștergi definitiv produsul „' . $p['name'] . '”?', 'class' => 'btn btn--danger']) ?>
  <?php endif; ?>
</section>
<?php endif; ?>
