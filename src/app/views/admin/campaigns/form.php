<?php
use Fumuri\Core\View;
use Fumuri\Services\Campaigns;

$id = (int)($c['id'] ?? 0);
$has = static fn(string $k): bool => array_key_exists($k, $old);
$scalar = static fn(mixed $v): string => is_scalar($v) ? (string)$v : '';
$val = static fn(string $k, mixed $default = ''): string => $has($k) ? $scalar($old[$k]) : $scalar($c[$k] ?? $default);
$chk = static fn(string $k, int $default = 0): bool => $has($k) ? $scalar($old[$k]) === '1' : (int)($c[$k] ?? $default) === 1;
$dtv = static fn(string $k): string => $has($k) ? $scalar($old[$k]) : dt_local($c[$k] ?? null);

$themes = [];
foreach (\Fumuri\Controllers\Admin\CampaignsController::THEMES as $t) {
    $themes[$t] = Campaigns::themeLabel($t);
}
/** Un rand din lista de intrebari frecvente ($i = index sau __i__ in sablon). */
$faqRow = static function (string $i, string $q, string $a): void { ?>
    <div class="repeater__row" data-repeater-row>
      <div>
        <div class="field"><label for="faq-q-<?= e($i) ?>">Întrebare</label><input type="text" id="faq-q-<?= e($i) ?>" name="faq[<?= e($i) ?>][q]" value="<?= e($q) ?>" maxlength="300"></div>
        <div class="field" style="margin-bottom:0"><label for="faq-a-<?= e($i) ?>">Răspuns</label><textarea id="faq-a-<?= e($i) ?>" name="faq[<?= e($i) ?>][a]" rows="2" maxlength="3000"><?= e($a) ?></textarea></div>
      </div>
      <div><button type="button" class="btn btn--sm btn--danger" data-repeater-remove>Elimină</button></div>
    </div>
<?php };
?>
<div class="toolbar">
  <a class="btn btn--sm" href="<?= e(admin_url('campanii')) ?>">← Toate campaniile</a>
  <?php if ($id): ?>
    <?= yesno((int)$c['is_active'] === 1, 'Activă', 'Inactivă') ?>
    <span class="spacer"></span>
    <?php if ((int)$c['is_active'] === 1): ?><a class="btn btn--sm" href="<?= e(url('/' . $c['slug'] . '/', [], 'ro')) ?>" target="_blank" rel="noopener">Vezi pagina campaniei</a><?php endif; ?>
    <?php if ($orderCount > 0): ?><a class="btn btn--sm" href="<?= e(admin_url('comenzi', ['campanie' => $id])) ?>">Comenzi (<?= (int)$orderCount ?>)</a><?php endif; ?>
  <?php endif; ?>
</div>

<?php if ($warnings): ?>
<div class="alert alert--warning">Campania este activă, dar nu poate primi comenzi cum trebuie:
  <ul><?php foreach ($warnings as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="post" action="<?= e(admin_url('campanii/salveaza')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <input type="hidden" name="_form" value="campaign">

  <div class="grid grid--side">
    <div>
      <section class="card">
        <h2>Date generale</h2>
        <div class="form-grid">
          <?= f_input('name', 'Denumire', $val('name'), ['required' => true, 'class' => 'wide', 'attrs' => ['maxlength' => 150]]) ?>
          <?= f_input('slug', 'Adresă (slug)', $val('slug'), ['hint' => 'Adresa paginii pe site: /adresa-campaniei/. Se completează singură din denumire. Nu o schimba după ce ai promovat campania.', 'attrs' => ['maxlength' => 120, 'data-slug-source' => '#f-name', 'autocomplete' => 'off']]) ?>
          <?= f_select('theme', 'Temă vizuală', $themes, $val('theme', 'generic')) ?>
        </div>
      </section>

      <section class="card">
        <h2>Partea de sus a paginii</h2>
        <?= f_input('hero_kicker', 'Text mic deasupra titlului', $val('hero_kicker'), ['attrs' => ['maxlength' => 150]]) ?>
        <?= f_input('hero_title', 'Titlu', $val('hero_title'), ['hint' => 'Dacă rămâne gol, se folosește denumirea campaniei.', 'attrs' => ['maxlength' => 255]]) ?>
        <?= f_textarea('hero_subtitle', 'Text sub titlu', $val('hero_subtitle'), ['rows' => 3, 'attrs' => ['maxlength' => 2000]]) ?>
        <?= View::partial('admin/catalog/_media_select', ['name' => 'hero_image', 'label' => 'Imagine principală', 'value' => $val('hero_image'), 'paths' => $media, 'imgId' => 'img-hero', 'hint' => 'Fotografiile se încarcă din meniul „Fotografii”.']) ?>
      </section>

      <section class="card">
        <h2>Texte</h2>
        <?= f_input('intro_title', 'Titlul prezentării', $val('intro_title'), ['attrs' => ['maxlength' => 255]]) ?>
        <?= f_textarea('intro_text', 'Textul prezentării', $val('intro_text'), ['rows' => 5, 'hint' => 'Un rând nou începe un paragraf nou.', 'attrs' => ['maxlength' => 10000]]) ?>
        <?= f_textarea('notice', 'Anunț important', $val('notice'), ['rows' => 2, 'hint' => 'Opțional. Apare evidențiat, sus în pagină.', 'attrs' => ['maxlength' => 5000]]) ?>
        <?= f_textarea('delivery_info', 'Informații despre ridicare și livrare', $val('delivery_info'), ['rows' => 3, 'hint' => 'Opțional. Dacă rămâne gol, se afișează textul standard al site-ului.', 'attrs' => ['maxlength' => 5000]]) ?>
      </section>

      <section class="card">
        <h2>Galerie</h2>
        <p class="hint" style="margin-bottom:10px">Cel mult trei fotografii afișate în pagina campaniei.</p>
        <?php for ($i = 0; $i < 3; $i++): ?>
          <?= View::partial('admin/catalog/_media_select', ['name' => 'gallery[' . $i . ']', 'label' => 'Fotografia ' . ($i + 1), 'value' => $gallery[$i] ?? '', 'paths' => $media, 'imgId' => 'img-gallery-' . $i]) ?>
        <?php endfor; ?>
      </section>

      <section class="card">
        <h2>Întrebări frecvente</h2>
        <div data-repeater>
          <div data-repeater-list>
            <?php foreach ($faq as $i => $row) { $faqRow((string)$i, $row['q'], $row['a']); } ?>
          </div>
          <template><?php $faqRow('__i__', '', ''); ?></template>
          <button type="button" class="btn btn--sm" data-repeater-add>Adaugă o întrebare</button>
          <p class="hint">Întrebările apar la finalul paginii campaniei, în ordinea de aici. Rândurile fără întrebare și răspuns sunt ignorate.</p>
        </div>
      </section>

      <section class="card">
        <h2>SEO</h2>
        <?= f_input('seo_title', 'Titlu pentru Google', $val('seo_title'), ['hint' => 'Opțional. Dacă rămâne gol, se folosește denumirea campaniei.', 'attrs' => ['maxlength' => 190]]) ?>
        <?= f_textarea('seo_description', 'Descriere pentru Google', $val('seo_description'), ['rows' => 2, 'hint' => 'Opțional, cel mult 320 de caractere.', 'attrs' => ['maxlength' => 320]]) ?>
      </section>

      <?= View::partial('admin/catalog/_translations', ['tr' => $tr, 'fields' => [
          'name' => ['Denumire', 'input', 150],
          'hero_kicker' => ['Text mic deasupra titlului', 'input', 150],
          'hero_title' => ['Titlu', 'input', 255],
          'intro_title' => ['Titlul prezentării', 'input', 255],
          'hero_subtitle' => ['Text sub titlu', 'textarea', 2000],
          'intro_text' => ['Textul prezentării', 'textarea', 10000],
          'notice' => ['Anunț important', 'textarea', 5000],
          'delivery_info' => ['Informații despre ridicare și livrare', 'textarea', 5000],
          'seo_title' => ['Titlu pentru Google', 'input', 190],
          'seo_description' => ['Descriere pentru Google', 'textarea', 320],
      ]]) ?>
    </div>

    <div>
      <section class="card">
        <h2>Stare</h2>
        <?= f_check('is_active', 'Campanie activă', $chk('is_active'), 'Pagina campaniei este vizibilă pe site și se pot plasa comenzi.') ?>
        <?= f_check('show_in_nav', 'Apare în meniul site-ului', $chk('show_in_nav', 1)) ?>
        <?= f_input('sort', 'Ordine de afișare', $val('sort', 0), ['hint' => 'Numerele mici apar primele.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 7]]) ?>
      </section>

      <section class="card">
        <h2>Perioade</h2>
        <?= f_input('order_deadline', 'Termen-limită pentru comenzi', $dtv('order_deadline'), ['type' => 'datetime-local', 'hint' => 'După această dată și oră nu se mai pot plasa comenzi în campanie.']) ?>
        <div class="form-grid">
          <?= f_input('pickup_from', 'Prima zi de ridicare', $val('pickup_from'), ['type' => 'date']) ?>
          <?= f_input('pickup_until', 'Ultima zi de ridicare', $val('pickup_until'), ['type' => 'date']) ?>
        </div>
        <p class="hint" style="margin:-6px 0 14px">Clientul alege la comandă o zi din acest interval.</p>
        <?= f_input('visible_from', 'Vizibilă de la', $dtv('visible_from'), ['type' => 'datetime-local', 'hint' => 'Opțional. Gol = imediat ce este activă.']) ?>
        <?= f_input('visible_until', 'Vizibilă până la', $dtv('visible_until'), ['type' => 'datetime-local', 'hint' => 'Opțional. Gol = până o dezactivezi.']) ?>
        <?= f_input('min_order', 'Comandă minimă', $has('min_order') ? $scalar($old['min_order']) : lei(($c['min_order_cents'] ?? 0) ?: null), ['suffix' => 'lei', 'hint' => 'Opțional. Gol = fără minim.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?>
      </section>
    </div>
  </div>

  <div class="form-actions form-actions--sticky">
    <button class="btn btn--primary" type="submit"><?= $id ? 'Salvează campania' : 'Creează campania' ?></button>
    <a class="btn" href="<?= e(admin_url('campanii')) ?>">Renunță</a>
    <?php if (!$id): ?><span class="hint">Produsele campaniei le alegi după ce o creezi.</span><?php endif; ?>
  </div>
</form>

<?php if ($id): ?>
<section class="card card--flush" id="produse" style="margin-top:18px">
  <h2>Produsele campaniei</h2>
  <p class="lead" style="padding:0 18px">Bifează preparatele care pot fi comandate în această campanie. „Stoc limitat” este numărul maxim care se poate vinde în campanie (gol = nelimitat). Coloana „Vândut” se actualizează singură din comenzi.</p>
  <?php if (!$products): ?>
    <p class="empty">Nu există preparate active. Adaugă sau activează produse din meniul „Produse”.</p>
  <?php else: ?>
  <form method="post" action="<?= e(admin_url('campanii/' . $id . '/produse')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="_form" value="campaign_products">
    <div class="table-wrap"><table>
      <thead><tr><th>În campanie</th><th>Produs</th><th class="num">Preț</th><th>Ordine</th><th>Stoc limitat</th><th class="num">Vândut</th><th>Evidențiat</th></tr></thead>
      <tbody>
      <?php foreach ($products as $p):
          $pid = (int)$p['id'];
          $o = is_array($oldItems[$pid] ?? null) ? $oldItems[$pid] : null;
          $attached = $p['attached'] !== null;
          $on = $oldItems ? ($o !== null && $scalar($o['on'] ?? '') === '1') : $attached;
          $sort = $o !== null ? $scalar($o['sort'] ?? '') : ($attached ? (string)(int)$p['cp_sort'] : '');
          $limit = $o !== null ? $scalar($o['stock_limit'] ?? '') : ($p['stock_limit'] !== null ? qty_fmt($p['stock_limit']) : '');
          $hl = $oldItems ? ($o !== null && $scalar($o['highlight'] ?? '') === '1') : (int)$p['is_highlight'] === 1;
          $sold = (float)($p['stock_sold'] ?? 0); ?>
        <tr>
          <td><label class="check"><input type="checkbox" name="items[<?= $pid ?>][on]" value="1"<?= $on ? ' checked' : '' ?>> <span class="sr-only">Include „<?= e($p['name']) ?>” în campanie</span></label></td>
          <td><a href="<?= e(admin_url('produse/' . $pid)) ?>"><strong><?= e($p['name']) ?></strong></a>
            <span class="sub"><?= e($p['category_name'] ?? 'Fără categorie') ?><?= (int)$p['is_active'] === 1 ? '' : ' · <span class="badge badge--off">produs inactiv</span>' ?><?= (int)$p['price_cents'] > 0 ? '' : ' · <span class="badge badge--review">fără preț</span>' ?><?= $p['stock_mode'] === 'tracked' ? ' · stoc general: ' . e(qty_fmt($p['stock_qty'])) : '' ?></span></td>
          <td class="num"><?= (int)$p['price_cents'] > 0 ? e(money((int)$p['price_cents'])) : '—' ?></td>
          <td style="width:110px"><input type="text" name="items[<?= $pid ?>][sort]" value="<?= e($sort) ?>" inputmode="numeric" maxlength="7" placeholder="0" aria-label="Ordinea produsului <?= e($p['name']) ?>"></td>
          <td style="width:140px"><input type="text" name="items[<?= $pid ?>][stock_limit]" value="<?= e($limit) ?>" inputmode="decimal" maxlength="10" placeholder="nelimitat" aria-label="Stoc limitat pentru <?= e($p['name']) ?>"></td>
          <td class="num"><?= $attached ? e(qty_fmt($sold)) : '<span class="muted">—</span>' ?><?php if ($attached && $p['stock_limit'] !== null): ?><span class="sub">din <?= e(qty_fmt($p['stock_limit'])) ?></span><?php endif; ?></td>
          <td><label class="check"><input type="checkbox" name="items[<?= $pid ?>][highlight]" value="1"<?= $hl ? ' checked' : '' ?>> <span class="sr-only">Evidențiază „<?= e($p['name']) ?>”</span></label></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <input type="hidden" name="_end" value="1">
    <div class="form-actions" style="padding:14px 18px;margin-top:0">
      <button class="btn btn--primary" type="submit">Salvează produsele campaniei</button>
      <span class="hint">Un produs care are deja vânzări în campanie nu poate fi scos din listă.</span>
    </div>
  </form>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Șterge campania</h2>
  <?php if ($orderCount > 0): ?>
    <p class="muted">Campania are <?= (int)$orderCount ?> <?= $orderCount === 1 ? 'comandă' : 'comenzi' ?> și nu poate fi ștearsă. Dacă s-a încheiat, dezactiveaz-o.</p>
  <?php else: ?>
    <p class="lead">Campania nu are comenzi, deci poate fi ștearsă definitiv. Produsele rămân în catalog.</p>
    <?= post_button(admin_url('campanii/' . $id . '/sterge'), 'Șterge campania', ['confirm' => 'Ștergi definitiv campania „' . $c['name'] . '”?', 'class' => 'btn btn--danger']) ?>
  <?php endif; ?>
</section>
<?php endif; ?>
