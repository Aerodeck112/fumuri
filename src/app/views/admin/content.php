<?php
/** Textele si imaginile primei pagini. */
$paths = array_column($media, 'path');
$imgField = static function (string $name, string $label, string $current, string $hint) use ($media, $paths): string {
    $id = 'f-' . str_replace('_', '-', $name);
    $h = '<div class="field"><label for="' . e($id) . '">' . e($label) . '</label><div class="media-pick">'
        . '<img id="' . e($id) . '-preview"' . ($current !== '' ? ' src="' . e(upload_url($current)) . '"' : ' hidden') . ' alt="Previzualizare" width="110" height="82">'
        . '<div style="flex:1;min-width:0"><select id="' . e($id) . '" name="' . e($name) . '" data-preview="#' . e($id) . '-preview" data-base="' . e(base_path() . '/uploads/') . '" required>';
    if ($current === '' || !in_array($current, $paths, true)) {
        $h .= '<option value="' . e($current) . '" selected>' . ($current === '' ? '— alege o fotografie —' : e($current) . ' (nu mai este în bibliotecă)') . '</option>';
    }
    $folder = null;
    foreach ($media as $m) {
        if ($m['folder'] !== $folder) {
            $h .= ($folder !== null ? '</optgroup>' : '') . '<optgroup label="' . e($m['folder']) . '">';
            $folder = $m['folder'];
        }
        $h .= '<option value="' . e($m['path']) . '"' . ($m['path'] === $current ? ' selected' : '') . '>' . e(basename($m['path'])) . ($m['alt'] ? ' – ' . e(excerpt($m['alt'], 60)) : '') . '</option>';
    }
    $h .= ($folder !== null ? '</optgroup>' : '') . '</select><p class="hint">' . e($hint) . '</p></div></div></div>';
    return $h;
};
?>
<p class="lead">Aici schimbi textele și fotografiile mari de pe prima pagină a site-ului. Campaniile, produsele și paginile au propriile secțiuni în meniu.</p>

<form method="post" action="<?= e(admin_url('continut')) ?>">
  <?= csrf_field() ?>
  <div class="grid grid--2">
    <section class="card">
      <h2>Partea de sus a paginii</h2>
      <?= f_input('hero_title', 'Titlul principal', $v['hero_title'], ['required' => true, 'hint' => 'Primul lucru pe care îl vede vizitatorul. Cel mult 160 de caractere.', 'attrs' => ['maxlength' => 160]]) ?>
      <?= f_textarea('hero_text', 'Textul de sub titlu', $v['hero_text'], ['rows' => 2, 'required' => true, 'attrs' => ['maxlength' => 400]]) ?>
      <?= $imgField('hero_image', 'Imaginea principală', $v['hero_image'], 'Se folosește și ca imagine la distribuirea site-ului pe Facebook sau WhatsApp. Alege o fotografie lată, de calitate.') ?>
    </section>

    <section class="card">
      <h2>Secțiunea „Povestea”</h2>
      <?= f_input('story_title', 'Titlu', $v['story_title'], ['required' => true, 'attrs' => ['maxlength' => 160]]) ?>
      <?= f_textarea('story_text', 'Text', $v['story_text'], ['rows' => 6, 'required' => true, 'hint' => 'Fiecare rând nou devine un paragraf. Fără coduri HTML.', 'attrs' => ['maxlength' => 3000]]) ?>
      <?= $imgField('story_image', 'Imagine', $v['story_image'], 'Apare lângă text.') ?>
    </section>
  </div>

  <section class="card">
    <h2>Descrierea restaurantului</h2>
    <?= f_textarea('description', 'Descriere scurtă', $v['description'], ['rows' => 3, 'hint' => 'O frază-două despre restaurant. Este trimisă către Google împreună cu datele restaurantului (nume, adresă, program). Cel mult 500 de caractere.', 'attrs' => ['maxlength' => 500]]) ?>
  </section>

  <section class="card" id="traduceri">
    <h2>Traducerile acestor texte</h2>
    <p class="lead">Ce văd vizitatorii care aleg maghiara sau engleza. Dacă schimbi un text în română, schimbă și traducerea lui de aici. Un câmp lăsat gol afișează textul în română.</p>
    <div class="grid grid--2">
      <?php foreach ($tr as $loc => $fields): ?>
      <fieldset class="group">
        <legend><?= e(\Fumuri\Core\I18n::SUPPORTED[$loc]) ?> (<?= e(strtoupper($loc)) ?>)<?= in_array($loc, \Fumuri\Core\I18n::enabled(), true) ? '' : ' – limbă neactivată' ?></legend>
        <?php foreach ($texts as $field => [$key, $label, $max, $multiline]): ?>
          <?= $multiline
              ? f_textarea('tr[' . $loc . '][' . $field . ']', $label, $fields[$field], ['rows' => 5, 'id' => 'tr-' . $loc . '-' . $field, 'attrs' => ['maxlength' => $max, 'lang' => $loc]])
              : f_input('tr[' . $loc . '][' . $field . ']', $label, $fields[$field], ['id' => 'tr-' . $loc . '-' . $field, 'attrs' => ['maxlength' => $max, 'lang' => $loc]]) ?>
        <?php endforeach; ?>
      </fieldset>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="form-actions">
    <button class="btn btn--primary" type="submit">Salvează textele</button>
    <a class="btn" href="<?= e(url('/', [], 'ro')) ?>" target="_blank" rel="noopener">Vezi prima pagină</a>
    <a class="btn" href="<?= e(admin_url('fotografii')) ?>">Încarcă fotografii noi</a>
  </div>
</form>

<section class="card" id="brand">
  <h2>Pagini de brand</h2>
  <p class="lead">Paginile de mai jos fac parte din site (din v1.3.0). Debifează o pagină ca să o ascunzi din meniu, din subsol și din sitemap.</p>
  <form method="post" action="<?= e(admin_url('continut/brand')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <?php foreach (\Fumuri\Controllers\BrandController::PAGES as $bk => [$bpath, $bname]): ?>
      <?= f_check($bk, 'FUMURI ' . $bname, \Fumuri\Controllers\BrandController::on($bk), $bpath) ?>
      <?php endforeach; ?>
    </div>
    <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează</button></div>
  </form>
</section>
