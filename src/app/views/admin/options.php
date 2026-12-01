<?php
use Fumuri\Controllers\Admin\OptionsController;

$localeNames = ['hu' => 'Maghiară', 'en' => 'Engleză'];
$scalar = static fn(mixed $v): string => is_scalar($v) ? (string)$v : '';
$oldForm = (string)($old['_form'] ?? '');
$oldId = (int)($old['id'] ?? 0);
$oldGroup = (int)($old['group_id'] ?? 0);

/** Valorile unui formular de grup: cele scrise de utilizator (dupa o eroare) sau cele salvate. */
$groupValues = static function (array $g) use ($old, $oldForm, $oldId, $scalar, $tr): array {
    $id = (int)($g['id'] ?? 0);
    $use = $oldForm === 'group' && $oldId === $id;
    $v = [];
    foreach (['name', 'selection', 'max_choices', 'sort'] as $k) {
        $v[$k] = $use ? $scalar($old[$k] ?? '') : $scalar($g[$k] ?? '');
    }
    foreach (['is_required', 'is_active'] as $k) {
        $v[$k] = $use ? $scalar($old[$k] ?? '0') === '1' : (int)($g[$k] ?? 0) === 1;
    }
    $v['tr'] = $use && is_array($old['tr'] ?? null) ? $old['tr'] : array_map(static fn($name) => ['name' => $name], $tr['option_group'][$id] ?? []);
    $v['dirty'] = $use;
    return $v;
};

/** Valorile unui rand de optiune (existenta sau noua, intr-un grup). */
$optionValues = static function (array $o, int $groupId) use ($old, $oldForm, $oldId, $oldGroup, $scalar, $tr): array {
    $id = (int)($o['id'] ?? 0);
    $use = $oldForm === 'option' && $oldId === $id && ($id > 0 || $oldGroup === $groupId);
    return [
        'name' => $use ? $scalar($old['name'] ?? '') : $scalar($o['name'] ?? ''),
        'price' => $use ? $scalar($old['price'] ?? '') : ($id ? lei((int)$o['price_cents']) : ''),
        'sort' => $use ? $scalar($old['sort'] ?? '') : $scalar($o['sort'] ?? ''),
        'is_active' => $use ? $scalar($old['is_active'] ?? '0') === '1' : (int)($o['is_active'] ?? 1) === 1,
        'tr' => $use && is_array($old['tr'] ?? null) ? $old['tr'] : array_map(static fn($name) => ['name' => $name], $tr['option'][$id] ?? []),
        'dirty' => $use,
    ];
};

/** Formularul unui grup (nou sau existent). Campurile au ID-uri unice pe pagina. */
$groupForm = static function (array $g, array $v) use ($locales, $localeNames, $scalar): void {
    $id = (int)($g['id'] ?? 0);
    $p = 'g' . ($id ?: 'new'); ?>
  <form method="post" action="<?= e(admin_url('optiuni/grup')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="_form" value="group">
    <div class="form-grid">
      <div class="field"><label for="<?= $p ?>-name">Denumirea grupului <span class="req">*</span></label>
        <input type="text" id="<?= $p ?>-name" name="name" value="<?= e($v['name']) ?>" maxlength="150" required>
        <p class="hint">Clientul o vede deasupra opțiunilor, de exemplu „Adaugă la sandwich”.</p></div>
      <div class="field"><label for="<?= $p ?>-selection">Clientul poate alege</label>
        <select id="<?= $p ?>-selection" name="selection">
          <?php foreach (OptionsController::SELECTIONS as $k => $label): ?><option value="<?= e($k) ?>"<?= $v['selection'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="<?= $p ?>-max">Cel mult câte opțiuni</label>
        <input type="text" id="<?= $p ?>-max" name="max_choices" value="<?= e($v['max_choices']) ?>" inputmode="numeric" maxlength="2">
        <p class="hint">Doar pentru „mai multe opțiuni”. Gol = fără limită.</p></div>
      <div class="field"><label for="<?= $p ?>-sort">Ordine de afișare</label>
        <input type="text" id="<?= $p ?>-sort" name="sort" value="<?= e($v['sort']) ?>" inputmode="numeric" maxlength="7"></div>
      <?php foreach ($locales as $loc => $_): ?>
      <div class="field"><label for="<?= $p ?>-tr-<?= e($loc) ?>">Denumire în <?= e(mb_strtolower($localeNames[$loc] ?? $loc)) ?></label>
        <input type="text" id="<?= $p ?>-tr-<?= e($loc) ?>" name="tr[<?= e($loc) ?>][name]" value="<?= e($scalar($v['tr'][$loc]['name'] ?? '')) ?>" maxlength="150" lang="<?= e($loc) ?>">
        <p class="hint">Opțional. Gol = se afișează în română.</p></div>
      <?php endforeach; ?>
    </div>
    <div class="field field--check"><input type="hidden" name="is_required" value="0">
      <label class="check" for="<?= $p ?>-required"><input type="checkbox" id="<?= $p ?>-required" name="is_required" value="1"<?= $v['is_required'] ? ' checked' : '' ?>> <span>Alegere obligatorie<small>Clientul nu poate adăuga produsul în coș fără să aleagă din acest grup.</small></span></label></div>
    <div class="field field--check"><input type="hidden" name="is_active" value="0">
      <label class="check" for="<?= $p ?>-active"><input type="checkbox" id="<?= $p ?>-active" name="is_active" value="1"<?= $v['is_active'] ? ' checked' : '' ?>> <span>Grup activ<small>Grupurile inactive nu se afișează pe site.</small></span></label></div>
    <button class="btn btn--primary" type="submit"><?= $id ? 'Salvează grupul' : 'Creează grupul' ?></button>
  </form>
<?php };

/** Un rand din tabelul de optiuni; campurile sunt legate de formular prin atributul form. */
$optionRow = static function (array $o, int $groupId, array $v) use ($locales, $localeNames, $scalar): void {
    $id = (int)($o['id'] ?? 0);
    $fid = $id ? 'opt-' . $id : 'opt-new-' . $groupId;
    $hasTr = (bool)array_filter(array_map(static fn($t) => is_array($t) ? trim($scalar($t['name'] ?? '')) : '', $v['tr'])); ?>
      <tr>
        <td>
          <form id="<?= $fid ?>" class="inline" method="post" action="<?= e(admin_url('optiuni/optiune')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="group_id" value="<?= $groupId ?>"><input type="hidden" name="_form" value="option"></form>
          <input form="<?= $fid ?>" type="text" name="name" value="<?= e($v['name']) ?>" maxlength="150" required aria-label="<?= $id ? 'Denumirea opțiunii' : 'Denumirea opțiunii noi' ?>"<?= $id ? '' : ' placeholder="Opțiune nouă, de exemplu: Cartofi prăjiți"' ?>>
          <details<?= $v['dirty'] && $hasTr ? ' open' : '' ?> style="margin-top:6px">
            <summary class="small muted" style="cursor:pointer">Traduceri<?= $hasTr ? ' (completate)' : '' ?></summary>
            <?php foreach ($locales as $loc => $_): ?>
            <input form="<?= $fid ?>" type="text" name="tr[<?= e($loc) ?>][name]" value="<?= e($scalar($v['tr'][$loc]['name'] ?? '')) ?>" maxlength="150" lang="<?= e($loc) ?>" aria-label="Denumire în <?= e(mb_strtolower($localeNames[$loc] ?? $loc)) ?>" placeholder="<?= e($localeNames[$loc] ?? $loc) ?>" style="margin-top:6px">
            <?php endforeach; ?>
          </details>
        </td>
        <td style="width:150px"><div class="input-suffix"><input form="<?= $fid ?>" type="text" name="price" value="<?= e($v['price']) ?>" inputmode="decimal" maxlength="10" aria-label="Preț suplimentar" placeholder="0"><span>lei</span></div></td>
        <td style="width:100px"><input form="<?= $fid ?>" type="text" name="sort" value="<?= e($v['sort']) ?>" inputmode="numeric" maxlength="7" aria-label="Ordine de afișare" placeholder="0"></td>
        <td><input form="<?= $fid ?>" type="hidden" name="is_active" value="0">
          <label class="check"><input form="<?= $fid ?>" type="checkbox" name="is_active" value="1"<?= $v['is_active'] ? ' checked' : '' ?>> <span>Activă</span></label></td>
        <td class="actions">
          <button form="<?= $fid ?>" class="btn btn--sm<?= $id ? '' : ' btn--dark' ?>" type="submit"><?= $id ? 'Salvează' : 'Adaugă opțiunea' ?></button>
          <?php if ($id): ?><?= post_button(admin_url('optiuni/optiune/' . $id . '/sterge'), 'Șterge', ['confirm' => 'Ștergi opțiunea „' . $scalar($o['name'] ?? '') . '”?', 'class' => 'btn btn--sm btn--danger']) ?><?php endif; ?>
        </td>
      </tr>
<?php };
?>
<p class="lead">Opțiunile suplimentare sunt alegeri pe care clientul le face când adaugă un produs în coș (de exemplu „+ cartofi prăjiți” sau tipul de sos). Creezi un grup, îi adaugi opțiuni, apoi bifezi grupul în pagina fiecărui produs care îl folosește.</p>

<?php if (!$groups): ?>
<p class="alert alert--info">Nu există încă niciun grup de opțiuni. Creează primul grup cu formularul de mai jos.</p>
<?php endif; ?>

<?php foreach ($groups as $g):
    $gid = (int)$g['id'];
    $gv = $groupValues($g);
    $used = $usage[$gid] ?? [];
    $list = $options[$gid] ?? []; ?>
<section class="card" id="grup-<?= $gid ?>">
  <h2><?= e($g['name']) ?> <?= yesno((int)$g['is_active'] === 1) ?>
    <small><?= e(OptionsController::SELECTIONS[$g['selection']] ?? $g['selection']) ?><?= (int)$g['is_required'] === 1 ? ' · obligatoriu' : '' ?><?= $g['max_choices'] ? ' · cel mult ' . (int)$g['max_choices'] : '' ?></small></h2>
  <p class="small" style="margin-bottom:12px">
    <?php if ($used): ?>
      <span class="muted">Folosit la <?= count($used) ?> <?= count($used) === 1 ? 'produs' : 'produse' ?>:</span>
      <?php foreach ($used as $i => $u): ?><?= $i ? ', ' : '' ?><a href="<?= e(admin_url('produse/' . $u['id'])) ?>"><?= e($u['name']) ?></a><?= (int)$u['is_active'] === 1 ? '' : ' <span class="muted">(inactiv)</span>' ?><?php endforeach; ?>
    <?php else: ?>
      <span class="muted">Nu este folosit de niciun produs. Bifează grupul în pagina produsului, la „Opțiuni suplimentare”.</span>
    <?php endif; ?>
  </p>

  <div class="table-wrap"><table>
    <thead><tr><th>Opțiune</th><th>Preț suplimentar</th><th>Ordine</th><th>Stare</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
      <?php foreach ($list as $o) { $optionRow($o, $gid, $optionValues($o, $gid)); } ?>
      <?php $optionRow(['id' => 0, 'sort' => $list ? (int)max(array_column($list, 'sort')) + 10 : 10], $gid, $optionValues(['id' => 0, 'sort' => $list ? (int)max(array_column($list, 'sort')) + 10 : 10], $gid)); ?>
    </tbody>
  </table></div>
  <?php if (!$list): ?><p class="hint">Grupul nu are încă opțiuni, deci nu apare pe site. Adaugă prima opțiune în rândul de mai sus.</p><?php endif; ?>

  <details class="box" style="margin-top:14px"<?= $gv['dirty'] ? ' open' : '' ?>>
    <summary>Setările grupului</summary>
    <div>
      <?php $groupForm($g, $gv); ?>
      <div class="form-actions">
        <?= post_button(admin_url('optiuni/grup/' . $gid . '/sterge'), 'Șterge grupul', ['confirm' => 'Ștergi grupul „' . $g['name'] . '” cu ' . count($list) . (count($list) === 1 ? ' opțiune' : ' opțiuni') . '? Va fi scos de la ' . count($used) . (count($used) === 1 ? ' produs.' : ' produse.'), 'class' => 'btn btn--sm btn--danger']) ?>
        <span class="hint">Comenzile deja plasate păstrează opțiunile alese.</span>
      </div>
    </div>
  </details>
</section>
<?php endforeach; ?>

<section class="card" id="grup-nou">
  <h2>Grup nou</h2>
  <?php $new = ['id' => 0, 'selection' => 'multi', 'is_active' => 1, 'sort' => $nextSort]; $groupForm($new, $groupValues($new)); ?>
</section>
