<?php
/** Formular pagina de continut (nou / modificare). */
use Fumuri\Controllers\Admin\PagesController as P;

$isLegal = ($p['kind'] ?? '') === 'legal';
$needsReview = (int)($p['needs_review'] ?? 0) === 1;
?>
<div class="toolbar">
  <a class="btn btn--sm" href="<?= e(admin_url('pagini')) ?>">← Toate paginile</a>
  <?php if ($needsReview): ?><span class="badge badge--review">de verificat</span><?php endif; ?>
  <span class="spacer"></span>
  <?php if ($id > 0 && !empty($p['is_published']) && !empty($p['slug'])): ?>
    <a class="btn btn--sm" href="<?= e(url('/' . $p['slug'], [], 'ro')) ?>" target="_blank" rel="noopener">Vezi pagina pe site</a>
  <?php endif; ?>
</div>

<?php if ($needsReview): ?>
<p class="alert alert--warning">Textul acestei pagini este un model. Verifică-l și adaptează-l (termene, condiții, date de contact), apoi bifează „Am verificat conținutul acestei pagini” și salvează.</p>
<?php endif; ?>

<form method="post" action="<?= e(admin_url('pagini/salveaza')) ?>">
  <?= csrf_field() ?>
  <?php if ($id > 0): ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php endif; ?>
  <div class="grid grid--side">
    <div>
      <section class="card">
        <h2>Conținut</h2>
        <div class="form-grid">
          <?= f_input('title', 'Titlu', $p['title'] ?? '', ['required' => true, 'class' => 'wide', 'attrs' => ['maxlength' => 190]]) ?>
          <?= f_input('slug', 'Adresa paginii', $p['slug'] ?? '', [
              'hint' => $slugLocked ? 'Site-ul are linkuri fixe către această adresă, de aceea nu poate fi schimbată.' : 'Partea de după numele site-ului, de exemplu „despre-noi”. Doar litere mici, cifre și cratime. Lasă gol ca să fie generată din titlu.',
              'attrs' => ['maxlength' => 141, 'pattern' => '[a-z0-9][a-z0-9\-]{1,140}', 'readonly' => $slugLocked, 'data-slug-source' => $id > 0 ? null : '#f-title', 'spellcheck' => 'false'],
          ]) ?>
          <?= f_select('kind', 'Tip', P::KINDS, $p['kind'] ?? 'page', ['hint' => 'Paginile juridice nu pot fi șterse, doar ascunse.']) ?>
        </div>
        <?= f_textarea('body', 'Text (HTML simplu)', $p['body'] ?? '', ['rows' => 22, 'attrs' => ['class' => 'code', 'spellcheck' => 'false']]) ?>
        <p class="hint">Scrie paragrafele între <code>&lt;p&gt;</code> și <code>&lt;/p&gt;</code>, iar subtitlurile între <code>&lt;h2&gt;</code> și <code>&lt;/h2&gt;</code>. La salvare, orice alt cod (scripturi, stiluri, formulare) este eliminat automat.</p>
      </section>

      <section class="card">
        <h2>Pentru Google (SEO)</h2>
        <?= f_input('seo_title', 'Titlu pentru motoarele de căutare', $p['seo_title'] ?? '', ['hint' => 'Opțional. Dacă lipsește, se folosește titlul paginii. Recomandat: cel mult 60 de caractere.', 'attrs' => ['maxlength' => 190]]) ?>
        <?= f_textarea('seo_description', 'Descriere pentru motoarele de căutare', $p['seo_description'] ?? '', ['rows' => 2, 'hint' => 'Opțional. Dacă lipsește, se folosește începutul textului. Recomandat: cel mult 160 de caractere.', 'attrs' => ['maxlength' => 320]]) ?>
      </section>

      <details class="box"<?= array_filter($tr) ? ' open' : '' ?>>
        <summary>Traduceri (maghiară, engleză)</summary>
        <div>
          <p class="hint">Câmpurile lăsate goale folosesc textul în română. Traducerile apar pe site doar pentru limbile activate în <a href="<?= e(admin_url('traduceri')) ?>">Traduceri</a><?= count($enabledLocales) < 2 ? ' (acum este activă doar româna)' : '' ?>.</p>
          <?php foreach (P::TR_LOCALES as $loc => $locLabel): ?>
          <fieldset class="group">
            <legend><?= e($locLabel) ?><?= in_array($loc, $enabledLocales, true) ? '' : ' – limbă neactivată' ?></legend>
            <?= f_input('tr[' . $loc . '][title]', 'Titlu', $tr[$loc]['title'] ?? '', ['attrs' => ['maxlength' => 190, 'lang' => $loc]]) ?>
            <?= f_textarea('tr[' . $loc . '][body]', 'Text (HTML simplu)', $tr[$loc]['body'] ?? '', ['rows' => 12, 'attrs' => ['class' => 'code', 'spellcheck' => 'false', 'lang' => $loc]]) ?>
            <?= f_input('tr[' . $loc . '][seo_title]', 'Titlu SEO', $tr[$loc]['seo_title'] ?? '', ['attrs' => ['maxlength' => 190, 'lang' => $loc]]) ?>
            <?= f_textarea('tr[' . $loc . '][seo_description]', 'Descriere SEO', $tr[$loc]['seo_description'] ?? '', ['rows' => 2, 'attrs' => ['maxlength' => 320, 'lang' => $loc]]) ?>
          </fieldset>
          <?php endforeach; ?>
        </div>
      </details>
    </div>

    <div>
      <section class="card">
        <h2>Publicare</h2>
        <?= f_check('is_published', 'Publicată', $p['is_published'] ?? 0, 'Paginile nepublicate nu sunt vizibile pe site.') ?>
        <?= f_check('show_in_footer', 'Afișează linkul în subsolul site-ului', $p['show_in_footer'] ?? 1) ?>
        <?= f_input('sort', 'Ordine', $p['sort'] ?? 0, ['type' => 'number', 'hint' => 'Numerele mai mici apar primele în subsol.', 'attrs' => ['step' => 1, 'min' => -999999, 'max' => 999999]]) ?>
        <?php if ($id > 0): ?>
          <?= f_check('reviewed', 'Am verificat conținutul acestei pagini', false, $needsReview ? 'Bifează după ce ai citit și adaptat textul. Marcajul „de verificat” dispare.' : 'Pagina este deja marcată ca verificată.') ?>
        <?php endif; ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează pagina</button></div>
      </section>

      <section class="card">
        <h2>Coduri disponibile</h2>
        <p class="hint">Scrie codul în text, iar site-ul îl înlocuiește cu datele din <a href="<?= e(admin_url('setari')) ?>">Setări generale</a>. Dacă o informație lipsește din setări, pe site apare un marcaj vizibil „de completat”.</p>
        <dl class="kv">
          <?php foreach (P::SHORTCODES as $code => $what): ?>
          <dt><code><?= e($code) ?></code></dt><dd class="small"><?= e($what) ?></dd>
          <?php endforeach; ?>
        </dl>
      </section>

      <section class="card">
        <h2>Formatare permisă</h2>
        <p class="small">Taguri HTML acceptate:</p>
        <p class="small mono" style="line-height:1.9"><?= e(P::ALLOWED_TAGS) ?></p>
        <p class="hint">Exemple: <code>&lt;strong&gt;text îngroșat&lt;/strong&gt;</code>, <code>&lt;a href="https://…"&gt;link&lt;/a&gt;</code>, liste cu <code>&lt;ul&gt;&lt;li&gt;…&lt;/li&gt;&lt;/ul&gt;</code>.</p>
      </section>
    </div>
  </div>
</form>

<?php if ($id > 0 && !$isLegal && !$slugLocked): ?>
<section class="card">
  <h2>Șterge pagina</h2>
  <p class="lead">Pagina și traducerile ei sunt șterse definitiv. Dacă vrei doar să o ascunzi, debifează „Publicată”.</p>
  <?= post_button(admin_url('pagini/' . (int)$id . '/sterge'), 'Șterge pagina', ['confirm' => 'Ștergi definitiv această pagină, împreună cu traducerile ei?', 'class' => 'btn btn--danger']) ?>
</section>
<?php endif; ?>
