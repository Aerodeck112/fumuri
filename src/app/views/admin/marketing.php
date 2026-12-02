<?php
/** Marketing: coduri de masurare si explicatii. */
$hasGtm = $saved['gtm_id'] !== '';
$any = $saved['gtm_id'] !== '' || $saved['ga4_id'] !== '' || $saved['ads_id'] !== '' || $saved['meta_pixel_id'] !== '';
?>
<div class="stats">
  <a class="stat" href="<?= e(admin_url('clienti', ['marketing' => '1'])) ?>"><span class="stat__label">Clienți cu acord de marketing</span><strong class="stat__value"><?= (int)$optIn ?></strong><small>din <?= (int)$customers ?> clienți</small></a>
  <div class="stat"><span class="stat__label">Acorduri noi, 30 de zile</span><strong class="stat__value"><?= (int)$optIn30 ?></strong><small>bifa de la finalizarea comenzii</small></div>
  <div class="stat"><span class="stat__label">Măsurare</span><strong class="stat__value"><?= $any ? 'Activă' : 'Oprită' ?></strong><small><?= $any ? 'doar cu acordul vizitatorului' : 'niciun cod configurat' ?></small></div>
</div>

<div class="grid grid--side">
  <section class="card">
    <h2>Coduri de măsurare</h2>
    <p class="lead">Completează doar serviciile pe care le folosești. Un câmp gol înseamnă că serviciul respectiv nu este încărcat deloc.</p>
    <form method="post" action="<?= e(admin_url('marketing')) ?>">
      <?= csrf_field() ?>
      <fieldset class="group">
        <legend>Google</legend>
        <?= f_input('gtm_id', 'Google Tag Manager', $s['gtm_id'], ['placeholder' => 'GTM-XXXXXXX', 'hint' => 'Dacă îl completezi, site-ul încarcă doar Tag Manager, iar câmpurile Analytics și Ads de mai jos sunt ignorate: etichetele GA4 și Google Ads se configurează în Tag Manager.', 'attrs' => ['maxlength' => 20, 'spellcheck' => 'false', 'autocapitalize' => 'characters']]) ?>
        <?= f_input('ga4_id', 'Google Analytics 4', $s['ga4_id'], ['placeholder' => 'G-XXXXXXXXXX', 'hint' => 'ID-ul de măsurare din Analytics → Administrare → Fluxuri de date.', 'attrs' => ['maxlength' => 20, 'spellcheck' => 'false', 'autocapitalize' => 'characters']]) ?>
        <div class="form-grid">
          <?= f_input('ads_id', 'Google Ads', $s['ads_id'], ['placeholder' => 'AW-123456789', 'attrs' => ['maxlength' => 20, 'spellcheck' => 'false', 'autocapitalize' => 'characters']]) ?>
          <?= f_input('ads_purchase_label', 'Eticheta conversiei „Achiziție”', $s['ads_purchase_label'], ['hint' => 'Partea de după „/” din codul conversiei (AW-…/ETICHETA).', 'attrs' => ['maxlength' => 60, 'spellcheck' => 'false']]) ?>
        </div>
      </fieldset>
      <fieldset class="group">
        <legend>Meta (Facebook și Instagram)</legend>
        <?= f_input('meta_pixel_id', 'Meta Pixel', $s['meta_pixel_id'], ['placeholder' => '123456789012345', 'hint' => 'Doar cifrele ID-ului de pixel, din Meta Events Manager.', 'attrs' => ['maxlength' => 20, 'inputmode' => 'numeric', 'spellcheck' => 'false']]) ?>
      </fieldset>
      <?php if ($hasGtm && ($saved['ga4_id'] !== '' || $saved['ads_id'] !== '')): ?>
      <p class="alert alert--info">Ai completat și Tag Manager, și Analytics / Ads. Cât timp Tag Manager este completat, site-ul îl încarcă doar pe acesta, iar ID-urile Analytics și Ads de aici sunt ignorate. Configurează etichetele GA4 și Google Ads în Tag Manager.</p>
      <?php endif; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează codurile</button></div>
    </form>
  </section>

  <div>
    <section class="card" id="search-console">
      <h2>Google Search Console <?= yesno($gsc['meta'] !== '' || $gsc['file'] !== '', 'Configurat', 'Neconfigurat') ?></h2>
      <p class="lead">Arată cum apare site-ul în Google: căutări, clicuri, pagini indexate, probleme. Adaugă proprietatea <code><?= e($gsc['site']) ?></code> (tip „Prefix URL”) în <a href="https://search.google.com/search-console" target="_blank" rel="noopener">Search Console</a> și alege una dintre metodele de verificare de mai jos.</p>
      <form method="post" action="<?= e(admin_url('marketing/search-console')) ?>">
        <?= csrf_field() ?>
        <?= f_input('gsc_verification', 'Metoda „Etichetă HTML”', $gsc['meta'], ['hint' => 'Lipește eticheta <meta name="google-site-verification" …> primită de la Google sau doar valoarea din content="…". Site-ul o pune singur în toate paginile.', 'attrs' => ['maxlength' => 600, 'spellcheck' => 'false']]) ?>
        <?= f_input('gsc_file', 'Metoda „Fișier HTML”', $gsc['file'], ['placeholder' => 'google1234567890abcdef.html', 'hint' => 'Scrie doar numele fișierului descărcat de la Google. Nu trebuie încărcat pe server: site-ul răspunde singur la adresa lui.', 'attrs' => ['maxlength' => 80, 'spellcheck' => 'false']]) ?>
        <?php if ($gsc['fileUrl'] !== ''): ?><p class="hint">Fișierul de verificare răspunde la <a href="<?= e($gsc['fileUrl']) ?>" target="_blank" rel="noopener"><?= e($gsc['fileUrl']) ?></a>.</p><?php endif; ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează verificarea</button></div>
      </form>
      <h3 style="margin-top:18px">După verificare</h3>
      <p class="lead">În Search Console → „Sitemaps”, trimite harta site-ului. Se actualizează singură când adaugi produse, campanii sau pagini.</p>
      <p><code style="word-break:break-all"><?= e($gsc['sitemap']) ?></code></p>
      <p style="margin-top:10px"><button class="btn btn--sm" type="button" data-copy="<?= e($gsc['sitemap']) ?>">Copiază adresa</button> <a class="btn btn--sm" href="<?= e($gsc['sitemap']) ?>" target="_blank" rel="noopener">Deschide sitemap-ul</a></p>
      <p class="hint">A treia metodă, „Furnizor de nume de domeniu” (înregistrare TXT în DNS), se face din cPanel → Zone Editor și nu are nevoie de nimic aici.</p>
    </section>
    <section class="card">
      <h2>Feed de produse</h2>
      <p class="lead">Pentru Google Merchant Center (anunțuri cu produse) și cataloagele Meta. Se actualizează singur.</p>
      <p><code style="word-break:break-all"><?= e($feedUrl) ?></code></p>
      <p style="margin-top:10px"><button class="btn btn--sm" type="button" data-copy="<?= e($feedUrl) ?>">Copiază adresa</button> <a class="btn btn--sm" href="<?= e($feedUrl) ?>" target="_blank" rel="noopener">Deschide feedul</a></p>
    </section>
  </div>
</div>

<section class="card">
  <h2>Cum funcționează măsurarea</h2>
  <div class="grid grid--2">
    <div class="stack">
      <h3>Doar cu acordul vizitatorului</h3>
      <p>Niciun script de analiză sau marketing nu se încarcă înainte ca vizitatorul să își dea acordul în bannerul de cookie-uri. Dacă refuză, scripturile Google și Meta nu sunt încărcate deloc. Dacă acceptă, alegerea lui (analiză și / sau marketing) este transmisă către Google prin Consent Mode v2, iar Meta Pixel se încarcă doar cu acord pentru marketing.</p>
      <p>Vizitatorul își poate schimba oricând alegerea din linkul „Setări cookie-uri” din subsol. De aceea cifrele din Analytics vor fi mereu ceva mai mici decât numărul real de comenzi din <a href="<?= e(admin_url('comenzi')) ?>">Comenzi</a>.</p>
    </div>
    <div class="stack">
      <h3>Ce evenimente trimite site-ul</h3>
      <p>Site-ul publică în <code>dataLayer</code> evenimentele standard de comerț electronic:</p>
      <ul style="padding-left:20px">
        <li><code>view_item</code> – vizitatorul deschide un produs;</li>
        <li><code>add_to_cart</code> – adaugă în coș;</li>
        <li><code>begin_checkout</code> – începe finalizarea comenzii;</li>
        <li><code>purchase</code> – comanda este plasată. <code>transaction_id</code> este numărul comenzii, iar evenimentul se trimite o singură dată pentru fiecare comandă, chiar dacă pagina de confirmare este redeschisă.</li>
      </ul>
      <p>Dacă folosești Tag Manager, creează acolo etichetele GA4 și Google Ads și leagă-le de aceste evenimente. Fără Tag Manager, completează direct ID-urile: site-ul trimite singur evenimentele către Analytics, iar la <code>purchase</code> și conversia Google Ads (dacă ai completat eticheta conversiei). Meta Pixel primește aceleași evenimente (ViewContent, AddToCart, InitiateCheckout, Purchase).</p>
    </div>
  </div>
</section>
