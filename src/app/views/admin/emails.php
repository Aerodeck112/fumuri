<?php
/** Emailuri: setari de trimitere, sabloane, test, jurnal. */
use Fumuri\Controllers\Admin\EmailsController as E;

$statusLabels = ['sent' => ['badge--on', 'trimis'], 'failed' => ['badge--cancelled', 'eșuat']];
$tplNames = array_column($templates, 'name', 'key');
?>
<?php if ($s['driver'] === 'log'): ?>
<p class="alert alert--warning"><strong>Mod de test:</strong> emailurile nu sunt trimise, ci doar salvate pe server. Clienții nu primesc confirmări. Alege „SMTP” sau „Funcția mail() a serverului” înainte de lansare.</p>
<?php endif; ?>

<div class="grid grid--side">
  <section class="card" id="setari">
    <h2>Trimiterea emailurilor</h2>
    <form method="post" action="<?= e(admin_url('emailuri/setari')) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <?= f_select('driver', 'Metoda de trimitere', E::DRIVERS, $s['driver'], ['hint' => 'SMTP este cea mai sigură variantă: emailurile pleacă de pe o căsuță reală a domeniului și ajung mai rar în Spam. Datele SMTP se găsesc în cPanel → Email Accounts → Connect Devices.']) ?>
      <fieldset class="group">
        <legend>Date SMTP (doar pentru metoda SMTP)</legend>
        <div class="form-grid">
          <?= f_input('host', 'Server SMTP', $s['host'], ['placeholder' => 'mail.domeniu.ro', 'attrs' => ['maxlength' => 190, 'spellcheck' => 'false', 'autocapitalize' => 'off']]) ?>
          <?= f_input('port', 'Port', $s['port'], ['type' => 'number', 'placeholder' => '465', 'attrs' => ['min' => 1, 'max' => 65535, 'step' => 1, 'inputmode' => 'numeric']]) ?>
          <?= f_select('encryption', 'Criptare', E::ENCRYPTIONS, $s['encryption']) ?>
          <?= f_input('user', 'Utilizator', $s['user'], ['hint' => 'De obicei adresa de email completă.', 'attrs' => ['maxlength' => 190, 'autocomplete' => 'off', 'spellcheck' => 'false', 'autocapitalize' => 'off']]) ?>
        </div>
        <div class="field">
          <label for="f-mail-pass">Parolă SMTP</label>
          <input type="password" id="f-mail-pass" name="mail_pass" value="" autocomplete="new-password" maxlength="255" placeholder="<?= $passSet ? 'lasă gol pentru a păstra parola actuală' : '' ?>">
          <p class="hint"><?= $passSet ? '<span class="badge badge--on">configurată (…' . e($passLast4) . ')</span>' : '<span class="badge badge--off">neconfigurată</span>' ?> Parola este păstrată criptat și nu mai este afișată după salvare.</p>
          <?php if ($passSet): ?><label class="check"><input type="checkbox" name="mail_pass_clear" value="1"> <span>Șterge parola salvată</span></label><?php endif; ?>
        </div>
      </fieldset>
      <div class="form-grid">
        <?= f_input('from_name', 'Numele expeditorului', $s['from_name'], ['required' => true, 'attrs' => ['maxlength' => 100]]) ?>
        <?= f_input('from_email', 'Adresa expeditorului', $s['from_email'], ['type' => 'email', 'required' => true, 'hint' => 'O adresă de pe domeniul site-ului. La SMTP, de regulă aceeași cu utilizatorul.', 'attrs' => ['maxlength' => 190]]) ?>
      </div>
      <?= f_textarea('notify_emails', 'Cine primește comenzile noi', $s['notify_emails'], ['rows' => 2, 'hint' => 'Una sau mai multe adrese, separate prin virgulă. Tot aici ajung și mesajele din formularul de contact.', 'attrs' => ['maxlength' => 2000, 'spellcheck' => 'false']]) ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează setările de email</button></div>
    </form>
  </section>

  <section class="card" id="test">
    <h2>Email de test</h2>
    <p class="lead">Trimite un mesaj de probă cu setările salvate. Dacă ai schimbat ceva în stânga, salvează mai întâi.</p>
    <form method="post" action="<?= e(admin_url('emailuri/test')) ?>">
      <?= csrf_field() ?>
      <?= f_input('to', 'Trimite la adresa', $testTo, ['type' => 'email', 'required' => true, 'attrs' => ['maxlength' => 190]]) ?>
      <button class="btn" type="submit">Trimite emailul de test</button>
    </form>
  </section>
</div>

<section class="card" id="automate">
  <h2>Emailuri automate</h2>
  <p class="lead">Sunt trimise de sarcina cron, o singură dată pentru fiecare comandă. Textele le modifici mai jos, la „Șabloane de email”.</p>
  <?php if (!$auto['cronOk'] && ($auto['reminder_enabled'] || $auto['review_enabled'])): ?><p class="alert alert--warning">Sarcina cron nu a rulat în ultima oră, deci emailurile automate nu pleacă. Vezi <a href="<?= e(admin_url('mentenanta')) ?>">Mentenanță → Verificări</a>.</p><?php endif; ?>
  <form method="post" action="<?= e(admin_url('emailuri/automate')) ?>">
    <?= csrf_field() ?>
    <div class="grid grid--2">
      <fieldset class="group">
        <legend>Reamintirea ridicării</legend>
        <?= f_check('reminder_enabled', 'Trimite clientului o reamintire cu o zi înainte', $auto['reminder_enabled'], 'Cu ziua și intervalul de ridicare, produsele și suma de plată. Este un mesaj despre comanda lui, deci nu are nevoie de acord de marketing.') ?>
        <?= f_input('reminder_hour', 'Începând cu ora', $auto['reminder_hour'], ['suffix' => ':00', 'hint' => 'Între 0 și 23. Reamintirile pleacă la prima rulare cron de după această oră.', 'attrs' => ['inputmode' => 'numeric']]) ?>
        <p class="hint">Trimise până acum: <?= (int)$auto['sentReminders'] ?>.</p>
      </fieldset>
      <fieldset class="group">
        <legend>Cererea de recenzie</legend>
        <?= f_check('review_enabled', 'Cere o recenzie după comanda finalizată', $auto['review_enabled'], 'Doar clienților care au bifat acordul pentru comunicări comerciale, cel mult o dată la 180 de zile. Emailul are link de dezabonare.') ?>
        <?= f_input('review_delay_hours', 'După câte ore de la finalizare', $auto['review_delay_hours'], ['suffix' => 'ore', 'attrs' => ['inputmode' => 'numeric']]) ?>
        <?= f_input('review_url', 'Linkul către pagina de recenzii', $auto['review_url'], ['type' => 'url', 'placeholder' => 'https://', 'hint' => 'De exemplu linkul „Cere recenzii” din Google Business Profile.', 'attrs' => ['maxlength' => 400]]) ?>
        <p class="hint">Trimise până acum: <?= (int)$auto['sentReviews'] ?>.</p>
      </fieldset>
    </div>
    <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează emailurile automate</button></div>
  </form>
</section>

<section class="card" id="sabloane">
  <h2>Șabloane de email</h2>
  <p class="lead">Textele emailurilor trimise automat. Codurile dintre acolade duble, de exemplu <code>{{order_number}}</code>, sunt înlocuite cu datele comenzii – nu le modifica. Antetul și subsolul cu datele restaurantului se adaugă automat.</p>
  <?php foreach ($templates as $t):
      $o = ($oldTemplate['key'] ?? null) === $t['key'] ? $oldTemplate : null;
      $vars = array_filter(array_map('trim', explode(',', (string)$t['variables']))); ?>
  <details class="box" id="sablon-<?= e($t['key']) ?>"<?= $o ? ' open' : '' ?>>
    <summary><?= e($t['name']) ?> <?= (int)$t['is_active'] === 1 ? '' : '<span class="badge badge--off">inactiv</span>' ?></summary>
    <div>
      <form method="post" action="<?= e(admin_url('emailuri/sablon')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="key" value="<?= e($t['key']) ?>">
        <div class="field"><label for="f-subject-<?= e($t['key']) ?>">Subiect <span class="req">*</span></label>
          <input type="text" id="f-subject-<?= e($t['key']) ?>" name="subject" value="<?= e($o['subject'] ?? $t['subject']) ?>" maxlength="250" required></div>
        <div class="field"><label for="f-body-<?= e($t['key']) ?>">Conținut (HTML simplu)</label>
          <textarea class="code" id="f-body-<?= e($t['key']) ?>" name="body" rows="14" spellcheck="false" required><?= e($o['body'] ?? $t['body']) ?></textarea>
          <p class="hint">Formatare disponibilă: <code>&lt;h1&gt;</code> titlu, <code>&lt;p&gt;</code> paragraf, <code>&lt;strong&gt;</code> îngroșat, <code>&lt;p class="box"&gt;</code> casetă evidențiată, <code>&lt;a class="btn" href="…"&gt;</code> buton. Orice alt cod (scripturi, stiluri, alte atribute) este eliminat la salvare.</p></div>
        <?php if ($vars): ?>
        <p class="small"><span class="muted">Coduri disponibile în acest șablon:</span>
          <?php foreach ($vars as $var): ?><code>{{<?= e($var) ?>}}</code> <?php endforeach; ?></p>
        <?php endif; ?>
        <?php if (!\Fumuri\Core\Mailer::isInternal($t['key'])): ?>
        <details class="box">
          <summary>Versiunile în maghiară și engleză</summary>
          <div>
            <p class="hint">Clientul primește emailul în limba în care a comandat. Mai jos sunt traducerile folosite acum; le poți ajusta. Păstrează aceleași coduri <code>{{…}}</code> ca în română. Un câmp golit revine la traducerea implicită.</p>
            <?php foreach (array_diff(array_keys(\Fumuri\Core\I18n::SUPPORTED), ['ro']) as $loc):
                [$trS, $trB] = \Fumuri\Core\Mailer::localized($t['key'], '', '', $loc); ?>
            <fieldset class="group">
              <legend><?= e(\Fumuri\Core\I18n::SUPPORTED[$loc]) ?> (<?= e(strtoupper($loc)) ?>)</legend>
              <div class="field"><label for="f-subject-<?= e($t['key'] . '-' . $loc) ?>">Subiect</label>
                <input type="text" id="f-subject-<?= e($t['key'] . '-' . $loc) ?>" name="tr[<?= e($loc) ?>][subject]" value="<?= e($o['tr'][$loc]['subject'] ?? $trS) ?>" maxlength="250" lang="<?= e($loc) ?>"></div>
              <div class="field"><label for="f-body-<?= e($t['key'] . '-' . $loc) ?>">Conținut (HTML simplu)</label>
                <textarea class="code" id="f-body-<?= e($t['key'] . '-' . $loc) ?>" name="tr[<?= e($loc) ?>][body]" rows="10" spellcheck="false" lang="<?= e($loc) ?>"><?= e($o['tr'][$loc]['body'] ?? $trB) ?></textarea></div>
            </fieldset>
            <?php endforeach; ?>
          </div>
        </details>
        <?php endif; ?>
        <div class="field field--check"><input type="hidden" name="is_active" value="0">
          <label class="check"><input type="checkbox" name="is_active" value="1"<?= ($o !== null ? !empty($o['is_active']) : (int)$t['is_active'] === 1) ? ' checked' : '' ?>> <span>Activ – acest email se trimite<small>Dacă îl dezactivezi, emailul nu se mai trimite deloc.</small></span></label></div>
        <div class="form-actions">
          <button class="btn btn--primary" type="submit">Salvează șablonul</button>
          <span class="muted small">Ultima modificare: <?= e(dmy($t['updated_at'])) ?></span>
        </div>
      </form>
    </div>
  </details>
  <?php endforeach; ?>
  <?php if (!$templates): ?><p class="empty">Nu există șabloane de email.</p><?php endif; ?>
</section>

<section class="card card--flush" id="jurnal">
  <h2>Ultimele emailuri <small>cele mai recente 40</small></h2>
  <?php if (!$log): ?>
    <p class="empty">Încă nu a fost trimis niciun email.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Data</th><th>Către</th><th>Subiect</th><th>Șablon</th><th>Stare</th></tr></thead>
    <tbody>
    <?php foreach ($log as $l): [$cls, $lbl] = $statusLabels[$l['status']] ?? ['badge--review', $l['status']]; ?>
      <tr>
        <td class="nowrap"><?= e(dmy($l['created_at'])) ?></td>
        <td><?= e($l['recipient']) ?></td>
        <td><?= e($l['subject']) ?><?php if ($l['order_id']): ?><span class="sub"><a href="<?= e(admin_url('comenzi/' . (int)$l['order_id'])) ?>">vezi comanda</a></span><?php endif; ?></td>
        <td class="small"><?= e($tplNames[$l['template']] ?? ($l['template'] === 'test' ? 'Email de test' : (string)$l['template'])) ?></td>
        <td><span class="badge <?= e($cls) ?>"><?= e($lbl) ?></span><?php if ($l['error']): ?><span class="sub"><?= e($l['error']) ?></span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
