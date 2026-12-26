<?php
/** Setari generale. */
$missingLegal = $s['legal_name'] === '' || $s['cui'] === '' || $s['reg_com'] === '' || $s['legal_address'] === '';
$cronOk = $info['lastRun'] !== null && strtotime($info['lastRun']) > time() - 3600;
?>
<?php if ($s['address'] === '' || $missingLegal): ?>
<p class="alert alert--warning">Completează <?= $s['address'] === '' ? 'adresa restaurantului' : '' ?><?= $s['address'] === '' && $missingLegal ? ' și ' : '' ?><?= $missingLegal ? 'datele firmei' : '' ?>. Sunt afișate în subsolul site-ului, în emailuri și în paginile juridice; până atunci, acolo apare marcajul „de completat”.</p>
<?php endif; ?>

<form method="post" action="<?= e(admin_url('setari')) ?>">
  <?= csrf_field() ?>
  <div class="grid grid--2">
    <section class="card">
      <h2>Restaurantul</h2>
      <div class="form-grid">
        <?= f_input('name', 'Numele restaurantului', $s['name'], ['required' => true, 'attrs' => ['maxlength' => 100]]) ?>
        <?= f_input('tagline', 'Slogan', $s['tagline'], ['attrs' => ['maxlength' => 150]]) ?>
        <?= f_input('phone', 'Telefon', $s['phone'], ['type' => 'tel', 'hint' => 'Afișat pe site și în emailuri. Format recomandat: +40…', 'attrs' => ['maxlength' => 25, 'autocomplete' => 'off']]) ?>
        <?= f_input('email', 'Email', $s['email'], ['type' => 'email', 'hint' => 'Adresa de contact afișată pe site.', 'attrs' => ['maxlength' => 190, 'autocomplete' => 'off']]) ?>
        <?= f_input('address', 'Adresa (strada și numărul)', $s['address'], ['class' => 'wide', 'hint' => 'De aici își ridică clienții comenzile.', 'attrs' => ['maxlength' => 200]]) ?>
        <?= f_input('city', 'Oraș', $s['city'], ['attrs' => ['maxlength' => 100]]) ?>
        <?= f_input('county', 'Județ', $s['county'], ['attrs' => ['maxlength' => 100]]) ?>
        <?= f_input('postal_code', 'Cod poștal', $s['postal_code'], ['attrs' => ['maxlength' => 6, 'inputmode' => 'numeric', 'pattern' => '[0-9]{6}']]) ?>
      </div>
      <fieldset class="group">
        <legend>Pe hartă</legend>
        <div class="form-grid">
          <?= f_input('geo_lat', 'Latitudine', $s['geo_lat'], ['attrs' => ['maxlength' => 14, 'inputmode' => 'decimal']]) ?>
          <?= f_input('geo_lng', 'Longitudine', $s['geo_lng'], ['attrs' => ['maxlength' => 14, 'inputmode' => 'decimal']]) ?>
          <?= f_input('maps_url', 'Link Google Maps', $s['maps_url'], ['type' => 'url', 'class' => 'wide', 'placeholder' => 'https://', 'hint' => 'În Google Maps: caută restaurantul → Distribuie → Copiază linkul. Coordonatele: clic dreapta pe locație, primul rând din meniu.', 'attrs' => ['maxlength' => 300]]) ?>
        </div>
      </fieldset>
    </section>

    <div>
      <section class="card">
        <h2>Datele firmei</h2>
        <p class="lead">Obligatorii prin lege pe un site care vinde online. Apar în subsol și în paginile juridice (codurile <code>[[firma]]</code>, <code>[[cui]]</code>, <code>[[reg_com]]</code>, <code>[[sediu]]</code>).</p>
        <div class="form-grid">
          <?= f_input('legal_name', 'Denumirea firmei', $s['legal_name'], ['class' => 'wide', 'hint' => 'Exact ca în certificatul de înregistrare, cu forma juridică (S.R.L., P.F.A. …).', 'attrs' => ['maxlength' => 150]]) ?>
          <?= f_input('cui', 'CUI', $s['cui'], ['attrs' => ['maxlength' => 20]]) ?>
          <?= f_input('reg_com', 'Nr. Registrul Comerțului', $s['reg_com'], ['attrs' => ['maxlength' => 30]]) ?>
          <?= f_input('legal_address', 'Sediul social', $s['legal_address'], ['class' => 'wide', 'attrs' => ['maxlength' => 250]]) ?>
          <?= f_input('capital', 'Capitalul social', $s['capital'], ['hint' => 'Opțional. De exemplu: 200 lei. Apare în subsol.', 'attrs' => ['maxlength' => 40]]) ?>
        </div>
      </section>

      <section class="card">
        <h2>Rețele sociale</h2>
        <?= f_input('facebook', 'Facebook', $s['facebook'], ['type' => 'url', 'placeholder' => 'https://', 'attrs' => ['maxlength' => 300]]) ?>
        <?= f_input('instagram', 'Instagram', $s['instagram'], ['type' => 'url', 'placeholder' => 'https://', 'attrs' => ['maxlength' => 300]]) ?>
        <?= f_input('tiktok', 'TikTok', $s['tiktok'], ['type' => 'url', 'placeholder' => 'https://', 'attrs' => ['maxlength' => 300]]) ?>
        <p class="hint">Adresa completă a paginii, începând cu https://. Linkurile goale nu se afișează.</p>
      </section>
    </div>
  </div>

  <section class="card">
    <h2>Magazin</h2>
    <div class="grid grid--2">
      <div>
        <?= f_check('menu_ordering', 'Permite comenzi din meniul zilnic, nu doar din campanii', $s['menu_ordering'] === '1', 'Dacă este debifată, meniul este doar de prezentare, iar clienții pot comanda numai produsele din campaniile active.') ?>
        <p class="alert alert--warning">Înainte să activezi comenzile din meniu, verifică în <a href="<?= e(admin_url('program')) ?>">Program restaurant</a> timpul minim de pregătire (acum: <?= (int)$leadHours ?> <?= $leadHours === 1 ? 'oră' : 'ore' ?>) și numărul de comenzi pe interval. Bucătăria trebuie să poată onora aceste comenzi pe lângă cele din restaurant.</p>
        <?= f_check('show_bar_menu', 'Afișează meniul de bar pe site', $s['show_bar_menu'] === '1', 'Băuturile sunt doar de prezentare; nu se pot comanda online.') ?>
      </div>
      <div>
        <?= f_input('number_prefix', 'Prefixul numerelor de comandă', $s['number_prefix'], ['required' => true, 'hint' => '2–4 litere mari. Numerele arată ca ' . ($s['number_prefix'] !== '' ? $s['number_prefix'] : 'FM') . date('y') . '-00001. Schimbarea se aplică doar comenzilor noi.', 'attrs' => ['maxlength' => 4, 'pattern' => '[A-Za-z]{2,4}', 'style' => 'max-width:140px;text-transform:uppercase', 'spellcheck' => 'false']]) ?>
      </div>
    </div>
  </section>

  <section class="card" id="decor">
    <h2>Decor de sezon</h2>
    <div class="grid grid--2">
      <div>
        <?= f_check('winter', 'Decor de iarnă pe site (ninsoare)', $s['winter'] === '1', 'Fulgi care cad discret peste paginile site-ului și o margine de zapadă sub meniu. Pe paginile de coș și de plată nu ninge. Vizitatorii o pot opri din subsolul site-ului; celor care au cerut „mișcare redusă” în telefon sau calculator nu li se afișează.') ?>
      </div>
      <div>
        <?= f_input('winter_until', 'Afișat până la data de (inclusiv)', $s['winter_until'], ['type' => 'date', 'hint' => 'După această dată decorul dispare singur. ' . ($s['winter'] === '1' && $s['winter_until'] !== '' ? (winter_on() ? 'Acum este afișat pe site.' : 'Data a trecut: decorul nu mai este afișat.') : 'Acum este oprit.')]) ?>
      </div>
    </div>
  </section>

  <div class="form-actions form-actions--sticky"><button class="btn btn--primary" type="submit">Salvează setările</button></div>
</form>

<section class="card" id="anpc">
  <h2>ANPC – pictograma SAL</h2>
  <p class="lead">Magazinele online afișează pictograma „Soluționarea Alternativă a Litigiilor”, cu link către platforma ANPC <code>reclamatiisal.anpc.ro</code> (Ordinul ANPC 449/2022, modificat prin Ordinul 270/2026). Linkul este deja pus în subsolul site-ului, iar pictograma se afișează la 250 px lățime, cu proporția ei reală. Încarcă aici pictograma oficială primită sau descărcată de pe <a href="https://anpc.ro" target="_blank" rel="noopener">anpc.ro</a> și încarc-o aici; până atunci, în subsol apare o variantă text cu același link.</p>
  <?php if ($s['sal_image'] !== ''): ?>
  <p><img src="<?= e(upload_url($s['sal_image'])) ?>" alt="Pictograma SAL încărcată" style="width:250px;height:auto;border:1px solid var(--line);background:#fff"></p>
  <?= post_button(admin_url('setari/sal'), 'Elimină pictograma', ['confirm' => 'Elimini pictograma? În subsol va apărea varianta text.', 'class' => 'btn btn--sm btn--danger', 'fields' => ['remove' => '1']]) ?>
  <?php endif; ?>
  <form method="post" action="<?= e(admin_url('setari/sal')) ?>" enctype="multipart/form-data" style="margin-top:12px">
    <?= csrf_field() ?>
    <div class="field"><label for="f-sal"><?= $s['sal_image'] !== '' ? 'Înlocuiește pictograma' : 'Pictograma oficială (PNG, JPG sau WebP)' ?></label><input type="file" id="f-sal" name="sal" accept="image/png,image/jpeg,image/webp" required></div>
    <div class="form-actions"><button class="btn btn--primary" type="submit">Încarcă pictograma</button></div>
  </form>
</section>

<section class="card">
  <h2>Informații tehnice</h2>
  <dl class="kv">
    <dt>Versiunea aplicației</dt><dd><?= e($info['version']) ?></dd>
    <dt>Versiunea PHP</dt><dd><?= e($info['php']) ?></dd>
    <dt>Adresa site-ului</dt><dd><?= $info['url'] !== '' ? '<code>' . e($info['url']) . '</code>' : '—' ?> <span class="muted small">(stabilită la instalare, în storage/config.php)</span></dd>
    <dt>Fus orar</dt><dd><?= e($info['timezone']) ?></dd>
    <dt>Ultima rulare cron</dt><dd><?= $info['lastRun'] !== null ? e(dmy($info['lastRun'])) . ' ' . ($cronOk ? '<span class="badge badge--on">funcționează</span>' : '<span class="badge badge--review">nu a rulat în ultima oră</span>') : '<span class="badge badge--off">niciodată</span>' ?></dd>
  </dl>
  <h3 style="margin-top:18px">Sarcina programată (cron)</h3>
  <p class="lead">Eliberează la timp rezervările neplătite și face curățenie în jurnale. În cPanel → Cron Jobs, adaugă comanda de mai jos cu rulare la fiecare 5 minute (<code>*/5 * * * *</code>). Fără cron, aceleași sarcini rulează la vizitele pe site, dar mai puțin punctual.</p>
  <?php if ($info['cron'] !== ''): ?>
  <pre class="log"><?= e($info['cron']) ?></pre>
  <p><button class="btn btn--sm" type="button" data-copy="<?= e($info['cron']) ?>">Copiază comanda</button> <span class="hint">Adresa conține o cheie secretă: nu o publica.</span></p>
  <?php else: ?>
  <p class="alert alert--error">Cheia pentru cron lipsește din setări. Rulează migrațiile din „Actualizări”.</p>
  <?php endif; ?>
</section>
