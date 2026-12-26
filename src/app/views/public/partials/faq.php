<?php
/**
 * Intrebari frecvente despre restaurant. Raspunsurile vin din datele salvate in Control Center
 * (Seo::siteFaq()), deci raman corecte cand se schimba adresa, programul sau meniul.
 *
 * @var array<int,array{q:string,a:string,link:?array{0:string,1:string}}> $faq
 */
if (!empty($faq)): ?>
<section class="band band--faq" aria-labelledby="h-faq">
  <div class="wrap narrow">
    <h2 id="h-faq" class="h-display h-display--sm"><?= e(t('faq.title')) ?></h2>
    <div class="faq">
      <?php foreach ($faq as $f): ?>
      <details>
        <summary><?= e($f['q']) ?></summary>
        <p><?= e($f['a']) ?><?php if ($f['link']): $ext = (bool)preg_match('#^https?://#', $f['link'][1]); ?>
          <a href="<?= e($ext ? $f['link'][1] : url($f['link'][1])) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>><?= e($f['link'][0]) ?></a><?php endif; ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
