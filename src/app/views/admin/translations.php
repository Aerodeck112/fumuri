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

<section class="card" id="continut">
  <h2>Ce a rămas netradus</h2>
  <p class="lead">Produsele, categoriile, campaniile, paginile și fotografiile au traducerile lor, pe care le scrii în formularul fiecăruia. Site-ul vine cu traduceri pentru tot conținutul instalat. Aici vezi ce ai adăugat sau ai schimbat între timp și pare încă scris doar în română. Denumirile care rămân la fel în orice limbă (de exemplu „Mojito”) nu apar în listă.</p>
  <div class="grid grid--2">
    <?php foreach ($coverage as $loc => $c): $done = $c['total'] - $c['missing']; ?>
    <div>
      <h3><?= e(I18n::SUPPORTED[$loc]) ?> (<?= e(strtoupper($loc)) ?>)<?= in_array($loc, $enabled, true) ? '' : ' <span class="badge badge--off">neactivată</span>' ?></h3>
      <p><strong><?= (int)$done ?></strong> din <?= (int)$c['total'] ?> texte traduse<?= $c['missing'] ? ' · <strong>' . (int)$c['missing'] . '</strong> netraduse' : ' · totul este tradus' ?>.</p>
      <?php if ($c['items']): ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Unde</th><th>Ce lipsește</th></tr></thead>
        <tbody>
          <?php foreach ($c['items'] as $it): ?>
          <tr><td><a href="<?= e(admin_url($it['url'])) ?>"><?= e(excerpt($it['name'], 60)) ?></a><span class="sub"><?= e($it['label']) ?></span></td>
            <td class="small"><?= e(implode(', ', array_map(static fn(string $f) => T::FIELD_LABELS[$f] ?? $f, $it['fields']))) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if ($c['missing'] > 0 && count($c['items']) >= 60): ?><p class="hint">Sunt afișate primele 60 de locuri.</p><?php endif; ?>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <form method="post" action="<?= e(admin_url('traduceri/implicite')) ?>">
    <?= csrf_field() ?>
    <div class="form-actions"><button class="btn" type="submit">Aplică din nou traducerile implicite</button>
      <span class="muted small">Completează doar ce lipsește. Nu modifică traducerile scrise de tine.</span></div>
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
