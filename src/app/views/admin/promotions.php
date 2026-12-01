<?php
use Fumuri\Controllers\Admin\PromotionsController as P;

$scalar = static fn(mixed $v): string => is_scalar($v) ? (string)$v : '';
/** Campurile celor doua formulare au aceleasi nume, deci primesc ID-uri diferite (prefix). */
$uid = static fn(string $html, string $prefix): string => str_replace(['id="f-', 'for="f-'], ['id="' . $prefix . '-', 'for="' . $prefix . '-'], $html);
/** Valoarea reducerii, asa cum se scrie in formular: procent intreg sau suma in lei. */
$valueText = static fn(array $r): string => !isset($r['value']) ? '' : ($r['type'] === 'fixed' ? lei((int)$r['value']) : (string)(int)$r['value']);
$valueLabel = static fn(array $r): string => $r['type'] === 'fixed' ? money((int)$r['value']) : (int)$r['value'] . '%';
$now = now();
/** Starea unei perioade de valabilitate. */
$period = static function (array $r) use ($now): string {
    if (!$r['starts_at'] && !$r['ends_at']) {
        return '<span class="muted">fără limită de timp</span>';
    }
    $h = ($r['starts_at'] ? 'de la ' . e(dmy($r['starts_at'])) : '') . ($r['starts_at'] && $r['ends_at'] ? '<br>' : '') . ($r['ends_at'] ? 'până la ' . e(dmy($r['ends_at'])) : '');
    if ($r['ends_at'] && $r['ends_at'] < $now) {
        $h .= ' <span class="badge badge--off">expirată</span>';
    } elseif ($r['starts_at'] && $r['starts_at'] > $now) {
        $h .= ' <span class="badge badge--review">nu a început</span>';
    }
    return $h;
};
$campaignOptions = ['' => 'Toate comenzile (și din campanii)'];
foreach ($campaigns as $c) {
    $campaignOptions[(int)$c['id']] = 'Doar campania: ' . $c['name'] . ((int)$c['is_active'] === 1 ? '' : ' (inactivă)');
}

/** Campurile comune promotiilor si cupoanelor. $v = functie care intoarce valoarea unui camp. */
$discountFields = static function (callable $v, callable $chk, string $prefix, string $valueShown) use ($uid, $campaignOptions): void { ?>
      <?= $uid(f_select('type', 'Tipul reducerii', P::TYPES, $v('type', 'percent')), $prefix) ?>
      <?= $uid(f_input('value', 'Valoare', $valueShown, ['required' => true, 'hint' => 'La procent: un număr întreg între 1 și 100. La sumă fixă: suma în lei, de exemplu 25.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]), $prefix) ?>
      <?= $uid(f_select('applies_to', 'Se aplică la', P::APPLIES, $v('applies_to', 'all')), $prefix) ?>
      <?= $uid(f_select('campaign_id', 'Campanie', $campaignOptions, $v('campaign_id')), $prefix) ?>
      <?= $uid(f_input('min_order', 'Comandă minimă', $v('min_order'), ['suffix' => 'lei', 'hint' => 'Opțional. Reducerea se aplică doar de la această valoare a produselor.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]), $prefix) ?>
      <?= $uid(f_input('max_discount', 'Reducere maximă', $v('max_discount'), ['suffix' => 'lei', 'hint' => 'Opțional, doar la procente: plafonul reducerii.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]), $prefix) ?>
      <?= $uid(f_input('starts_at', 'Valabilă de la', $v('starts_at'), ['type' => 'datetime-local', 'hint' => 'Opțional.']), $prefix) ?>
      <?= $uid(f_input('ends_at', 'Valabilă până la', $v('ends_at'), ['type' => 'datetime-local', 'hint' => 'Opțional.']), $prefix) ?>
<?php };

// ---- valorile formularului de promotie
$po = $oldPromo;
$pv = static function (string $k, mixed $default = '') use ($po, $promo, $scalar): string {
    if ($po) {
        return $scalar($po[$k] ?? '');
    }
    return match ($k) {
        'min_order' => lei(($promo['min_order_cents'] ?? 0) ?: null),
        'max_discount' => lei($promo['max_discount_cents'] ?? null),
        'starts_at', 'ends_at' => dt_local($promo[$k] ?? null),
        default => $scalar($promo[$k] ?? $default),
    };
};
$pchk = static fn(string $k, int $default = 0): bool => $po ? $scalar($po[$k] ?? '0') === '1' : (int)($promo[$k] ?? $default) === 1;
$promoId = (int)$promo['id'];
$promoProtected = $promoId && ($promo['code'] ?? '') === P::PROTECTED_CODE;

// ---- valorile formularului de cupon
$co = $oldCoupon;
$cv = static function (string $k, mixed $default = '') use ($co, $coupon, $scalar): string {
    if ($co) {
        return $scalar($co[$k] ?? '');
    }
    return match ($k) {
        'min_order' => lei(($coupon['min_order_cents'] ?? 0) ?: null),
        'max_discount' => lei($coupon['max_discount_cents'] ?? null),
        'starts_at', 'ends_at' => dt_local($coupon[$k] ?? null),
        default => $scalar($coupon[$k] ?? $default),
    };
};
$cchk = static fn(string $k, int $default = 0): bool => $co ? $scalar($co[$k] ?? '0') === '1' : (int)($coupon[$k] ?? $default) === 1;
$couponId = (int)$coupon['id'];
$ids = static function (mixed $json): array {
    $a = is_string($json) ? json_decode($json, true) : null;
    return is_array($a) ? array_map('intval', $a) : [];
};
$exclProducts = $co ? array_map('intval', array_filter((array)($co['excluded_products'] ?? []), 'is_scalar')) : $ids($coupon['excluded_product_ids'] ?? null);
$exclCategories = $co ? array_map('intval', array_filter((array)($co['excluded_categories'] ?? []), 'is_scalar')) : $ids($coupon['excluded_category_ids'] ?? null);
?>
<section class="card">
  <h2>Cum se combină reducerile</h2>
  <p class="lead">Un client poate avea dreptul la mai multe reduceri în aceeași comandă: promoțiile automate de mai jos și un cupon. Iată cum le calculează site-ul:</p>
  <ol class="small" style="list-style:decimal;padding-left:22px;max-width:85ch;margin-bottom:14px">
    <li style="margin-bottom:6px">Se adună toate reducerile care se potrivesc comenzii: promoțiile automate active (aflate în perioada lor, pentru modul de predare ales și cu valoarea minimă atinsă) și cuponul scris de client, dacă este valabil.</li>
    <li style="margin-bottom:6px">Fiecare reducere se calculează doar din produsele care acceptă reduceri. Produsele marcate „Exclus din promoții și cupoane” nu intră la socoteală, iar la cupoane nici produsele sau categoriile excluse de cupon. O reducere nu poate depăși plafonul ei („Reducere maximă”) și nici valoarea acestor produse.</li>
    <li>Apoi se aplică regula aleasă mai jos:
      <ul style="list-style:disc;padding-left:20px;margin-top:4px">
        <li><strong>Se aplică doar cea mai mare reducere:</strong> clientul primește o singură reducere, cea mai mare în lei. Bifa „Cumulabilă” nu mai contează.</li>
        <li><strong>Reducerile cumulabile se adună:</strong> reducerile marcate „Cumulabilă” se aplică pe rând – întâi promoțiile automate, în ordinea lor, apoi cuponul – fiecare la suma rămasă după cele dinainte. O reducere care nu este cumulabilă se aplică singură, în locul celorlalte, doar dacă este mai mare decât toate cele cumulabile la un loc.</li>
      </ul></li>
  </ol>
  <p class="hint" style="margin-bottom:14px">Exemplu de calcul: la produse de 200 lei, o promoție cumulabilă de 5% înseamnă 10 lei, iar un cupon cumulabil de 10% se aplică la cei 190 lei rămași, adică 19 lei – în total 29 lei. Cu regula „doar cea mai mare reducere”, clientul ar primi doar cuponul: 10% din 200 lei, adică 20 lei.</p>
  <form method="post" action="<?= e(admin_url('promotii/reguli')) ?>">
    <?= csrf_field() ?>
    <fieldset class="group">
      <legend>Regula folosită acum</legend>
      <?php foreach (P::STACKING as $key => $label): ?>
      <div class="field field--check"><label class="check"><input type="radio" name="stacking" value="<?= e($key) ?>"<?= $stacking === $key ? ' checked' : '' ?>> <span><?= e($label) ?></span></label></div>
      <?php endforeach; ?>
    </fieldset>
    <button class="btn btn--primary" type="submit">Salvează regula</button>
  </form>
</section>

<section class="card card--flush" id="promotii">
  <h2>Promoții automate <small>se aplică singure, fără cod</small></h2>
  <?php if (!$promos): ?>
    <p class="empty">Nu există nicio promoție automată.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Promoție</th><th>Reducere</th><th>Se aplică la</th><th>Perioadă</th><th>Cumulabilă</th><th>Stare</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($promos as $r): ?>
      <tr>
        <td><strong><?= e($r['name']) ?></strong><span class="sub">cod intern: <span class="mono"><?= e($r['code']) ?></span> · ordine <?= (int)$r['sort'] ?></span></td>
        <td><strong><?= e($valueLabel($r)) ?></strong>
          <?php if ((int)$r['min_order_cents'] > 0): ?><span class="sub">de la <?= e(money((int)$r['min_order_cents'])) ?></span><?php endif; ?>
          <?php if ($r['max_discount_cents'] !== null): ?><span class="sub">cel mult <?= e(money((int)$r['max_discount_cents'])) ?></span><?php endif; ?></td>
        <td><?= e(P::APPLIES[$r['applies_to']] ?? $r['applies_to']) ?><?php if ($r['campaign_id']): ?><span class="sub">doar campania: <?= e($r['campaign_name'] ?? 'ștearsă') ?></span><?php endif; ?></td>
        <td class="small"><?= $period($r) ?></td>
        <td><?= yesno((int)$r['stackable'] === 1, 'Da', 'Nu') ?></td>
        <td><?= yesno((int)$r['is_active'] === 1, 'Activă', 'Inactivă') ?></td>
        <td class="actions">
          <a class="btn btn--sm" href="<?= e(admin_url('promotii', ['promotie' => $r['id']])) ?>#promotie">Editează</a>
          <?php if ($r['code'] !== P::PROTECTED_CODE): ?>
            <?= post_button(admin_url('promotii/' . $r['id'] . '/sterge'), 'Șterge', ['confirm' => 'Ștergi promoția „' . $r['name'] . '”?', 'class' => 'btn btn--sm btn--danger']) ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="card" id="promotie">
  <h2><?= $promoId ? 'Editează promoția „' . e($promo['name']) . '”' : 'Promoție nouă' ?></h2>
  <form method="post" action="<?= e(admin_url('promotii/salveaza')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $promoId ?>">
    <input type="hidden" name="_form" value="promotion">
    <div class="form-grid">
      <?= $uid(f_input('name', 'Denumire', $pv('name'), ['required' => true, 'hint' => 'Clientul o vede în coș, lângă suma redusă.', 'attrs' => ['maxlength' => 150]]), 'pr') ?>
      <?php if ($promoProtected): ?>
        <div class="field"><label>Cod intern</label><p><span class="mono"><?= e($promo['code']) ?></span></p><p class="hint">Reducerea pentru ridicare personală: codul nu se poate schimba, iar promoția nu se poate șterge. O poți dezactiva.</p></div>
      <?php else: ?>
        <?= $uid(f_input('code', 'Cod intern', $pv('code'), ['required' => true, 'hint' => 'Unic, cu litere mici, cifre și cratime (de exemplu „reducere-iarna”). Clientul nu îl vede.', 'attrs' => ['maxlength' => 40, 'pattern' => '[a-z0-9]+(-[a-z0-9]+)*', 'autocomplete' => 'off', 'autocapitalize' => 'none']]), 'pr') ?>
      <?php endif; ?>
      <?php $discountFields($pv, $pchk, 'pr', $po ? $scalar($po['value'] ?? '') : $valueText($promo)); ?>
      <?= $uid(f_input('sort', 'Ordine', $pv('sort', 0), ['hint' => 'La cumul, promoțiile se aplică în această ordine.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 7]]), 'pr') ?>
    </div>
    <?= $uid(f_check('stackable', 'Cumulabilă', $pchk('stackable', 1), 'Se poate aduna cu alte reduceri cumulabile (vezi regula de mai sus).'), 'pr') ?>
    <?= $uid(f_check('is_active', 'Activă', $pchk('is_active', 1)), 'pr') ?>
    <div class="form-actions">
      <button class="btn btn--primary" type="submit"><?= $promoId ? 'Salvează promoția' : 'Adaugă promoția' ?></button>
      <?php if ($promoId): ?><a class="btn" href="<?= e(admin_url('promotii')) ?>#promotii">Renunță</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="card card--flush" id="cupoane">
  <h2>Cupoane <small>clientul scrie codul în coș</small></h2>
  <?php if (!$coupons): ?>
    <p class="empty">Nu există niciun cupon. Adaugă primul cupon cu formularul de mai jos.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Cod</th><th>Reducere</th><th>Valabilitate</th><th class="num">Utilizări</th><th>Stare</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($coupons as $r):
        $usedUp = $r['usage_limit'] !== null && (int)$r['used_count'] >= (int)$r['usage_limit'];
        $deletable = (int)$r['used_count'] === 0 && (int)$r['redemptions'] === 0; ?>
      <tr>
        <td><strong class="mono"><?= e($r['code']) ?></strong><?php if ($r['description']): ?><span class="sub"><?= e($r['description']) ?></span><?php endif; ?></td>
        <td><strong><?= e($valueLabel($r)) ?></strong>
          <?php if ((int)$r['min_order_cents'] > 0): ?><span class="sub">de la <?= e(money((int)$r['min_order_cents'])) ?></span><?php endif; ?>
          <?php if ($r['max_discount_cents'] !== null): ?><span class="sub">cel mult <?= e(money((int)$r['max_discount_cents'])) ?></span><?php endif; ?>
          <span class="sub"><?= e(mb_strtolower(P::APPLIES[$r['applies_to']] ?? $r['applies_to'])) ?><?= $r['campaign_id'] ? ' · doar campania: ' . e($r['campaign_name'] ?? 'ștearsă') : '' ?><?= (int)$r['stackable'] === 1 ? ' · cumulabil' : ' · necumulabil' ?></span></td>
        <td class="small"><?= $period($r) ?></td>
        <td class="num"><?= (int)$r['used_count'] ?> / <?= $r['usage_limit'] !== null ? (int)$r['usage_limit'] : '∞' ?>
          <?php if ($r['usage_per_customer'] !== null): ?><span class="sub">cel mult <?= (int)$r['usage_per_customer'] ?> / client</span><?php endif; ?>
          <?php if ($usedUp): ?><span class="sub">epuizat</span><?php endif; ?></td>
        <td><?= yesno((int)$r['is_active'] === 1) ?></td>
        <td class="actions">
          <a class="btn btn--sm" href="<?= e(admin_url('promotii', ['cupon' => $r['id']])) ?>#cupon">Editează</a>
          <?php if ($deletable): ?>
            <?= post_button(admin_url('cupoane/' . $r['id'] . '/sterge'), 'Șterge', ['confirm' => 'Ștergi cuponul „' . $r['code'] . '”?', 'class' => 'btn btn--sm btn--danger']) ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="hint" style="padding:0 18px 14px">Un cupon folosit deja în comenzi nu poate fi șters, doar dezactivat.</p>
  <?php endif; ?>
</section>

<section class="card" id="cupon">
  <h2><?= $couponId ? 'Editează cuponul „' . e($coupon['code']) . '”' : 'Cupon nou' ?></h2>
  <form method="post" action="<?= e(admin_url('cupoane/salveaza')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $couponId ?>">
    <input type="hidden" name="_form" value="coupon">
    <div class="form-grid">
      <?= $uid(f_input('code', 'Codul cuponului', $cv('code'), ['required' => true, 'hint' => '3–40 de caractere: litere A–Z, cifre și cratime. Se salvează cu majuscule.', 'attrs' => ['maxlength' => 40, 'pattern' => '[A-Za-z0-9\-]{3,40}', 'autocomplete' => 'off', 'autocapitalize' => 'characters']]), 'cp') ?>
      <?= $uid(f_input('description', 'Descriere internă', $cv('description'), ['hint' => 'Opțional: pentru cine este cuponul. Clientul nu o vede.', 'attrs' => ['maxlength' => 255]]), 'cp') ?>
      <?php $discountFields($cv, $cchk, 'cp', $co ? $scalar($co['value'] ?? '') : $valueText($coupon)); ?>
      <?= $uid(f_input('usage_limit', 'Număr total de utilizări', $cv('usage_limit'), ['hint' => 'Opțional. Gol = nelimitat.' . ($couponId ? ' Folosit până acum: ' . (int)($coupon['used_count'] ?? 0) . '.' : ''), 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 7]]), 'cp') ?>
      <?= $uid(f_input('usage_per_customer', 'Utilizări pentru un client', $cv('usage_per_customer'), ['hint' => 'Opțional. Clientul este recunoscut după adresa de email.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 4]]), 'cp') ?>
      <div class="field">
        <label for="cp-excluded-products">Produse excluse</label>
        <select id="cp-excluded-products" name="excluded_products[]" multiple size="8">
          <?php foreach ($products as $category => $list): ?>
          <optgroup label="<?= e($category) ?>">
            <?php foreach ($list as $pr): ?><option value="<?= (int)$pr['id'] ?>"<?= in_array((int)$pr['id'], $exclProducts, true) ? ' selected' : '' ?>><?= e($pr['name']) ?><?= (int)$pr['is_active'] === 1 ? '' : ' (inactiv)' ?></option><?php endforeach; ?>
          </optgroup>
          <?php endforeach; ?>
        </select>
        <p class="hint">Opțional. Cuponul nu reduce prețul acestor produse. Ține apăsată tasta Ctrl (Cmd pe Mac) ca să alegi mai multe.<?= $exclProducts ? ' Alese acum: ' . count($exclProducts) . '.' : '' ?></p>
      </div>
      <div class="field">
        <label for="cp-excluded-categories">Categorii excluse</label>
        <select id="cp-excluded-categories" name="excluded_categories[]" multiple size="8">
          <?php foreach ($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>"<?= in_array((int)$cat['id'], $exclCategories, true) ? ' selected' : '' ?>><?= e($cat['name']) ?></option><?php endforeach; ?>
        </select>
        <p class="hint">Opțional. Cuponul nu reduce prețul produselor din aceste categorii.<?= $exclCategories ? ' Alese acum: ' . count($exclCategories) . '.' : '' ?></p>
      </div>
    </div>
    <?= $uid(f_check('stackable', 'Cumulabil', $cchk('stackable', 1), 'Se poate aduna cu promoțiile automate cumulabile (vezi regula de mai sus).'), 'cp') ?>
    <?= $uid(f_check('is_active', 'Activ', $cchk('is_active', 1)), 'cp') ?>
    <div class="form-actions">
      <button class="btn btn--primary" type="submit"><?= $couponId ? 'Salvează cuponul' : 'Adaugă cuponul' ?></button>
      <?php if ($couponId): ?><a class="btn" href="<?= e(admin_url('promotii')) ?>#cupoane">Renunță</a><?php endif; ?>
    </div>
  </form>
</section>
