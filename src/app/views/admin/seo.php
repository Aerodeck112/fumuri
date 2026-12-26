<?php
/** SEO: titluri, verificare Google, lista de verificare. */
use Fumuri\Controllers\Admin\SeoController as Seo;

$len = static fn(string $v): int => mb_strlen($v);
$row = static function (bool $ok, string $title, string $text, string $path, string $link, bool $infoOnly = false): string {
    $state = $ok ? 'ok' : ($infoOnly ? 'todo' : 'block');
    return '<li class="is-' . $state . '"><span class="mark" aria-hidden="true">' . ($ok ? '✓' : '!') . '</span><span><strong>' . e($title) . '</strong>'
        . '<small>' . e($text) . ($ok ? '' : ' <a href="' . e(admin_url($path)) . '">' . e($link) . '</a>') . '</small></span></li>';
};
$c = $checks;
?>
<div class="grid grid--side">
  <section class="card">
    <h2>Titluri și descriere</h2>
    <form method="post" action="<?= e(admin_url('seo')) ?>">
      <?= csrf_field() ?>
      <?= f_input('home_title', 'Titlul primei pagini', $s['home_title'], ['required' => true, 'hint' => 'Apare în rezultatele Google și în tabul browserului. Recomandat: cel mult ' . Seo::TITLE_WARN . ' de caractere. Acum: ' . $len($s['home_title']) . '.', 'attrs' => ['maxlength' => 190]]) ?>
      <?php if ($len($s['home_title']) > Seo::TITLE_WARN): ?><p class="alert alert--warning">Titlul are <?= $len($s['home_title']) ?> de caractere. Google afișează de obicei primele <?= Seo::TITLE_WARN ?>; restul poate fi tăiat.</p><?php endif; ?>
      <?= f_textarea('home_description', 'Descrierea primei pagini', $s['home_description'], ['rows' => 3, 'required' => true, 'hint' => 'Textul de sub titlu în rezultatele Google. Recomandat: cel mult ' . Seo::DESC_WARN . ' de caractere. Acum: ' . $len($s['home_description']) . '.', 'attrs' => ['maxlength' => 320]]) ?>
      <?php if ($len($s['home_description']) > Seo::DESC_WARN): ?><p class="alert alert--warning">Descrierea are <?= $len($s['home_description']) ?> de caractere. Google afișează de obicei primele <?= Seo::DESC_WARN ?>.</p><?php endif; ?>
      <?= f_input('title_suffix', 'Sufixul titlurilor', $s['title_suffix'], ['hint' => 'Se adaugă după titlul celorlalte pagini (produse, campanii, pagini), dacă titlul rămâne suficient de scurt. De exemplu: „| FUMURI Târgu Mureș”. Gol = fără sufix.', 'attrs' => ['maxlength' => 60]]) ?>
      <?= f_input('gsc_verification', 'Cod de verificare Google Search Console', $s['gsc_verification'], ['hint' => 'Același cod se poate seta și din Marketing → Google Search Console (unde găsești și metoda cu fișier HTML). În Search Console alege metoda „Etichetă HTML” și lipește aici eticheta primită (sau doar codul din content="…"). Păstrăm doar codul.', 'attrs' => ['maxlength' => 600, 'spellcheck' => 'false', 'autocomplete' => 'off']]) ?>
      <?= f_select('ai_access', 'Asistenții AI (ChatGPT, Gemini, Perplexity, Claude, Copilot)', \Fumuri\Services\Seo::AI_ACCESS, $s['ai_access'], ['hint' => 'Stabilește ce scriem în robots.txt pentru roboții asistenților AI. Ca restaurantul să poată fi recomandat și citat de ei, lasă „Permite tuturor”. „Doar căutare” îi lasă să citească site-ul când răspund cuiva, dar le cere să nu folosească textele la antrenarea modelelor.']) ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează setările SEO</button></div>
    </form>
    <p class="hint">Titlul și descrierea fiecărui produs, ale campaniilor și ale paginilor se completează în formularele lor (secțiunea „Pentru Google”).</p>
  </section>

  <div>
    <section class="card">
      <h2>Adrese utile</h2>
      <?php foreach ($links as $label => $href): ?>
      <p style="margin-bottom:10px"><span class="muted small"><?= e($label) ?></span><br><a href="<?= e($href) ?>" target="_blank" rel="noopener" style="overflow-wrap:anywhere"><?= e($href) ?></a></p>
      <?php endforeach; ?>
      <p class="hint">Harta site-ului și fișierele pentru asistenții AI se actualizează singure când schimbi produse, prețuri, program sau campanii.</p>
    </section>
    <section class="card">
      <h2>Anunță motoarele de căutare</h2>
      <p>După ce schimbi meniul, prețurile sau pornești o campanie, apasă butonul: trimitem toate adresele site-ului prin IndexNow către Bing și partenerii lui (de acolo își iau o parte din rezultate și ChatGPT sau Copilot). Google nu folosește IndexNow; el citește harta site-ului din Search Console.</p>
      <?php if (!empty($indexNow['last'])): ?>
      <p class="muted small">Ultima trimitere: <?= e(date_ro((string)$indexNow['last']['at'], false, true)) ?>, <?= (int)$indexNow['last']['count'] ?> adrese, <?= in_array((int)$indexNow['last']['status'], [200, 202], true) ? 'primită' : 'neconfirmată (cod ' . (int)$indexNow['last']['status'] . ')' ?>.</p>
      <?php endif; ?>
      <form method="post" action="<?= e(admin_url('seo/indexnow')) ?>">
        <?= csrf_field() ?>
        <button class="btn" type="submit"<?= empty($indexNow['ready']) ? ' disabled' : '' ?>>Trimite adresele acum</button>
      </form>
    </section>
  </div>
</div>

<section class="card">
  <h2>Listă de verificare SEO</h2>
  <ul class="checklist">
    <?= $row($c['https'], 'Site servit prin HTTPS', $c['https'] ? 'Adresa site-ului începe cu https://.' : 'Google favorizează site-urile securizate. Activează certificatul SSL din cPanel și actualizează adresa site-ului.', 'setari', 'Vezi Setări generale') ?>
    <?= $row($c['address'], 'Adresa restaurantului', $c['address'] ? 'Adresa și orașul sunt completate.' : 'Fără adresă, Google nu poate asocia site-ul cu locația restaurantului (date structurate pentru căutări locale).', 'setari', 'Completează în Setări generale') ?>
    <?= $row($c['geo'], 'Coordonate pe hartă', $c['geo'] ? 'Latitudinea și longitudinea sunt completate.' : 'Coordonatele ajută Google Maps să plaseze corect restaurantul.', 'setari', 'Completează în Setări generale', true) ?>
    <?= $row($c['phone'], 'Telefon', $c['phone'] ? 'Numărul de telefon este completat.' : 'Telefonul apare în datele trimise către Google.', 'setari', 'Completează în Setări generale') ?>
    <?= $row($c['maps'], 'Link către Google Maps', $c['maps'] ? 'Linkul către hartă este completat.' : 'Linkul apare pe pagina de contact, în întrebările frecvente și în datele pentru Google și asistenții AI.', 'setari', 'Completează în Setări generale', true) ?>
    <?= $row($c['social'], 'Profiluri sociale', $c['social'] ? 'Profilurile trimise către Google și asistenții AI: ' . implode(', ', array_map(static fn($u) => \Fumuri\Services\Seo::cleanProfileUrl($u), $social)) . '.' : 'Adaugă linkurile de Facebook și Instagram: ajută Google și asistenții AI să lege site-ul de profilurile restaurantului.', 'setari', 'Completează în Setări generale', true) ?>
    <?= $row($c['hours'], 'Programul restaurantului', $c['hours'] ? 'Orarul este completat și trimis către Google.' : 'Fără orar, Google nu poate afișa „Deschis acum”.', 'program', 'Completează programul') ?>
    <?= $row($c['productsNoImage'] === 0, 'Fotografii la preparate', $c['productsNoImage'] === 0 ? 'Toate cele ' . $c['productsTotal'] . ' preparate active au fotografie.' : $c['productsNoImage'] . ' din ' . $c['productsTotal'] . ' preparate active nu au fotografie. Produsele cu fotografie atrag mai multe clicuri și pot apărea în Google Imagini și Merchant.', 'produse', 'Vezi produsele', true) ?>
    <?= $row($c['productsNoSeo'] === 0, 'Descrieri SEO la preparate', $c['productsNoSeo'] === 0 ? 'Toate preparatele active au descriere SEO.' : $c['productsNoSeo'] . ' din ' . $c['productsTotal'] . ' preparate active nu au descriere SEO proprie. Nu este o problemă: se folosește automat lista de ingrediente. Scrie o descriere doar la preparatele importante.', 'produse', 'Vezi produsele', true) ?>
    <?= $row(!$c['campaignsNoSeo'], 'Titlu și descriere SEO la campanii', !$c['campaignsNoSeo'] ? ($c['campaignsTotal'] > 0 ? 'Toate campaniile au titlu și descriere SEO.' : 'Nu există campanii.') : 'Fără titlu sau descriere SEO: ' . implode(', ', array_column($c['campaignsNoSeo'], 'name')) . '.', 'campanii', 'Vezi campaniile') ?>
    <?= $row($c['pagesReview'] === 0, 'Pagini verificate', $c['pagesReview'] === 0 ? 'Nicio pagină publicată nu mai este marcată „de verificat”.' : $c['pagesReview'] . ' pagini publicate conțin încă text-model.', 'pagini', 'Vezi paginile', true) ?>
  </ul>
</section>

<section class="card">
  <h2>Cum ajunge restaurantul în răspunsurile asistenților AI</h2>
  <div class="grid grid--2">
    <div>
      <h3>Ce face site-ul singur</h3>
      <ul class="stack" style="padding-left:20px">
        <li>Le spune clar roboților AI că pot citi paginile publice (robots.txt).</li>
        <li>Le oferă un rezumat curat, în română, maghiară și engleză: adresă, telefon, program, pagini și meniul cu prețuri (llms.txt și llms-full.txt, vezi „Adrese utile”).</li>
        <li>Afișează pe prima pagină și la Contact întrebările frecvente, cu răspunsuri luate din Setări: unde este restaurantul, programul, ce se mănâncă, cum se comandă.</li>
        <li>Trimite aceleași date și în format tehnic (date structurate) către Google și Bing.</li>
      </ul>
    </div>
    <div>
      <h3>Ce depinde de tine</h3>
      <ol class="stack" style="padding-left:20px">
        <li>Ține la zi adresa, telefonul, programul și linkul de hartă în Setări generale: din ele se construiesc toate răspunsurile.</li>
        <li>Asistenții AI recomandă localuri pe baza recenziilor și a profilurilor publice. Completează, cu exact aceleași date ca pe site: Google Business Profile, <a href="https://www.bingplaces.com" target="_blank" rel="noopener">Bing Places</a> (de acolo își iau date Copilot și, în parte, ChatGPT), <a href="https://businessconnect.apple.com" target="_blank" rel="noopener">Apple Business Connect</a> și TripAdvisor.</li>
        <li>Adaugă site-ul și în <a href="https://www.bing.com/webmasters" target="_blank" rel="noopener">Bing Webmaster Tools</a> (se poate importa direct din Search Console) și trimite harta site-ului.</li>
        <li>Cere recenzii clienților mulțumiți și răspunde la ele. Niciun site nu poate „convinge” un asistent AI altfel decât prin informații corecte și păreri reale.</li>
      </ol>
    </div>
  </div>
</section>

<section class="card">
  <h2>Cum apare restaurantul în Google</h2>
  <div class="grid grid--2">
    <div>
      <h3>Google Search Console</h3>
      <ol class="stack" style="padding-left:20px">
        <li>Intră pe <a href="https://search.google.com/search-console" target="_blank" rel="noopener">search.google.com/search-console</a> și adaugă site-ul ca proprietate de tip „Prefix URL”.</li>
        <li>Alege verificarea prin „Etichetă HTML”, copiază eticheta și lipește-o în câmpul de mai sus. Salvează, apoi apasă „Verifică” în Search Console.</li>
        <li>La „Sitemaps”, trimite adresa hărții site-ului afișată mai sus.</li>
        <li>După câteva zile vezi acolo ce caută oamenii când găsesc restaurantul și dacă Google semnalează probleme.</li>
      </ol>
    </div>
    <div>
      <h3>Profilul companiei pe Google (Google Business Profile)</h3>
      <ol class="stack" style="padding-left:20px">
        <li>Revendică sau creează profilul pe <a href="https://business.google.com" target="_blank" rel="noopener">business.google.com</a>. De el depinde apariția pe Google Maps și în căutările de tip „restaurant bbq Târgu Mureș”.</li>
        <li>Folosește exact aceleași date ca pe site: nume, adresă, telefon, program.</li>
        <li>Adaugă linkul site-ului și, la „Comenzi” / „Meniu”, linkul către campania activă sau către meniu.</li>
        <li>Încarcă fotografii reale și răspunde la recenzii – contează mult pentru poziția în rezultatele locale.</li>
      </ol>
    </div>
  </div>
</section>
