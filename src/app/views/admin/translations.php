<?php
/** Limbile site-ului si textele interfetei. */
use Fumuri\Controllers\Admin\TranslationsController as T;
use Fumuri\Core\I18n;

$locales = array_keys(I18n::SUPPORTED);
$totalOverrides = array_sum($counts);
?>
<section class="card" id="limbi">
  <h2>Limbile site-ului</h2>
  <form method="post" action="<?= e(admin_url('traduceri/limbi')) ?>" data-confirm="Salvezi limbile active? Paginile în limbile bifate devin publice.">
    <?= csrf_field() ?>
    <div class="toolbar" style="margin:0 0 10px">
      <?php foreach (I18n::SUPPORTED as $loc => $name): $isDefault = $loc === I18n::DEFAULT; ?>
      <label class="check"><input type="checkbox" name="locales[]" value="<?= e($loc) ?>"<?= in_array($loc, $enabled, true) ? ' checked' : '' ?><?= $isDefault ? ' disabled' : '' ?>>
        <span><?= e($name) ?> (<?= e(strtoupper($loc)) ?>)<?= $isDefault ? '<small>limba principală, mereu activă</small>' : '<small>adrese de forma /' . e($loc) . '/…</small>' ?></span></label>
      <?php endforeach; ?>
    </div>
    <p class="alert alert--info">Când activezi o limbă, adresele <code>/hu/</code>, respectiv <code>/en/</code> devin publice, apare comutatorul de limbă pe site, iar paginile primesc etichete <code>hreflang</code> pentru Google. Activeaz-o doar după ce ai tradus textele de mai jos, produsele, campaniile și paginile – ce nu este tradus apare în română.</p>
    <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează limbile</button></div>
  </form>
</section>

<section class="card" id="texte">
  <h2>Textele site-ului <small><?= (int)$totalOverrides ?> personalizate</small></h2>
  <p class="lead">Butoane, etichete și mesaje afișate clienților. Scrie doar unde vrei alt text decât cel implicit; un câmp gol folosește textul implicit (afișat cu gri). Textele produselor, campaniilor și paginilor se traduc în formularele lor.</p>

  <form class="filters" method="get" action="<?= e(admin_url('traduceri')) ?>">
    <div class="field"><label for="grup">Grup de texte</label>
      <select id="grup" name="grup">
        <?php foreach ($groups as $gk => $n): ?>
        <option value="<?= e($gk) ?>"<?= $gk === $group && $q === '' ? ' selected' : '' ?>><?= e(T::GROUP_LABELS[$gk] ?? ucfirst($gk)) ?> (<?= (int)$n ?><?= !empty($counts[$gk]) ? ', ' . (int)$counts[$gk] . ' personalizate' : '' ?>)</option>
        <?php endforeach; ?>
      </select></div>
    <button class="btn btn--dark" type="submit">Arată grupul</button>
  </form>
  <form class="filters" method="get" action="<?= e(admin_url('traduceri')) ?>">
    <div class="field"><label for="q">Sau caută un text în toate grupurile</label><input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="de exemplu: Adaugă în coș"></div>
    <button class="btn btn--dark" type="submit">Caută</button>
    <?php if ($q !== ''): ?><a class="btn" href="<?= e(admin_url('traduceri', ['grup' => $group])) ?>#texte">Renunță la căutare</a><?php endif; ?>
  </form>

  <?php if ($q !== ''): ?>
    <p><strong><?= count($keys) ?></strong> <?= count($keys) === 1 ? 'text găsit' : 'texte găsite' ?> pentru „<?= e($q) ?>”.<?= $truncated ? ' Sunt afișate primele ' . count($keys) . ' – restrânge căutarea.' : '' ?></p>
  <?php endif; ?>

  <?php if (!$keys): ?>
    <p class="empty">Niciun text de afișat.</p>
  <?php else: ?>
  <form method="post" action="<?= e(admin_url('traduceri')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="grup" value="<?= e($group) ?>">
    <input type="hidden" name="q" value="<?= e($q) ?>">
    <div class="table-wrap"><table>
      <thead><tr><th style="width:26%">Text implicit (română)</th>
        <?php foreach ($locales as $loc): ?><th><?= e(I18n::SUPPORTED[$loc]) ?><?= in_array($loc, $enabled, true) ? '' : ' <span class="badge badge--off">neactivată</span>' ?></th><?php endforeach; ?>
      </tr></thead>
      <tbody>
      <?php foreach ($keys as $key => $text): ?>
        <tr>
          <td><?= e($text) ?><span class="sub mono"><?= e($key) ?></span></td>
          <?php foreach ($locales as $loc):
              $file = I18n::fileValue($loc, (string)$key);
              $cur = $overrides[$key][$loc] ?? ''; ?>
          <td><input type="text" name="tr[<?= e($key) ?>][<?= e($loc) ?>]" value="<?= e($cur) ?>" maxlength="2000" lang="<?= e($loc) ?>"
                placeholder="<?= e($file ?? ($loc === I18n::DEFAULT ? '' : 'netradus – se afișează în română')) ?>"
                aria-label="<?= e($key) ?> – <?= e(I18n::SUPPORTED[$loc]) ?>"<?= $cur !== '' ? ' style="border-color:var(--red)"' : '' ?>></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="hint">Codurile dintre acolade, de exemplu <code>{n}</code> sau <code>{amount}</code>, sunt înlocuite de site cu valori – păstrează-le neschimbate în traducere. Câmpurile cu chenar roșu au text personalizat.</p>
    <div class="form-actions form-actions--sticky"><button class="btn btn--primary" type="submit">Salvează textele afișate</button></div>
  </form>
  <?php endif; ?>
</section>
