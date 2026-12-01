<?php
/** Utilizatori si roluri. */
use Fumuri\Core\Auth;

$isEdit = $edit !== null;
$editSelf = $isEdit && (int)$edit['id'] === (int)$me['id'];
$no2fa = count(array_filter($rows, static fn($r) => (int)$r['is_active'] === 1 && (int)$r['totp_enabled'] !== 1));
?>
<?php if ($no2fa > 0): ?>
<p class="alert alert--info"><?= $no2fa ?> <?= $no2fa === 1 ? 'cont activ nu are' : 'conturi active nu au' ?> autentificarea în doi pași. Fiecare utilizator o activează singur din „Contul meu”<?= $require2fa ? '; este obligatorie, deci i se cere la prima autentificare' : '; o poți face obligatorie din „Securitate”' ?>.</p>
<?php endif; ?>

<section class="card card--flush">
  <h2>Conturi <small><?= count($rows) ?></small></h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Nume</th><th>Email</th><th>Rol</th><th>Stare</th><th>Doi pași</th><th>Ultima autentificare</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $u): $self = (int)$u['id'] === (int)$me['id']; ?>
      <tr>
        <td><strong><?= e($u['name']) ?></strong><?= $self ? ' <span class="badge">tu</span>' : '' ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e(Auth::ROLES[$u['role']] ?? $u['role']) ?></td>
        <td><?= yesno($u['is_active']) ?><?php if ($u['locked_until'] && strtotime($u['locked_until']) > time()): ?><span class="sub">blocat până la <?= e(dmy($u['locked_until'])) ?></span><?php endif; ?></td>
        <td><?= yesno($u['totp_enabled'], 'Activă', 'Inactivă') ?></td>
        <td class="nowrap"><?= $u['last_login_at'] ? e(dmy($u['last_login_at'])) : '<span class="muted">niciodată</span>' ?></td>
        <td class="actions">
          <a class="btn btn--sm" href="<?= e(admin_url('utilizatori', ['editeaza' => (int)$u['id']])) ?>#formular">Modifică</a>
          <?php if (!$self): ?>
            <?php if ((int)$u['totp_enabled'] === 1): ?>
              <?= post_button(admin_url('utilizatori/' . (int)$u['id'] . '/reset-2fa'), 'Resetează 2FA', ['confirm' => 'Resetezi autentificarea în doi pași pentru ' . $u['name'] . '? Folosește asta doar dacă și-a pierdut telefonul și codurile de recuperare. Până o reconfigurează, contul este protejat doar de parolă.']) ?>
            <?php endif; ?>
            <?= post_button(admin_url('utilizatori/' . (int)$u['id'] . '/sterge'), 'Șterge', ['confirm' => 'Ștergi definitiv contul utilizatorului ' . $u['name'] . '? Dacă vrei doar să îi oprești accesul, dezactivează contul.', 'class' => 'btn btn--sm btn--danger']) ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<div class="grid grid--2">
  <section class="card" id="formular">
    <h2><?= $isEdit ? 'Modifică utilizatorul ' . e($edit['name']) : 'Adaugă un utilizator' ?></h2>
    <form method="post" action="<?= e(admin_url('utilizatori/salveaza')) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
      <?= f_input('name', 'Nume', $f['name'] ?? '', ['required' => true, 'attrs' => ['maxlength' => 120, 'autocomplete' => 'off']]) ?>
      <?= f_input('email', 'Email (folosit la autentificare)', $f['email'] ?? '', ['type' => 'email', 'required' => true, 'attrs' => ['maxlength' => 190, 'autocomplete' => 'off']]) ?>
      <?php if ($editSelf): ?>
        <input type="hidden" name="role" value="<?= e($edit['role']) ?>"><input type="hidden" name="is_active" value="1">
        <p class="hint">Acesta este contul tău: nu îți poți schimba rolul și nu îl poți dezactiva. Parola se schimbă din <a href="<?= e(admin_url('profil')) ?>">Contul meu</a>.</p>
      <?php else: ?>
        <?= f_select('role', 'Rol', Auth::ROLES, $f['role'] ?? 'staff', ['hint' => 'Vezi în tabelul alăturat ce poate face fiecare rol. Dă fiecărui om doar accesul de care are nevoie.']) ?>
        <?= f_check('is_active', 'Cont activ', ($f['is_active'] ?? '1') === '1', 'Un cont dezactivat nu se mai poate autentifica și este deconectat imediat.') ?>
        <?= f_input('password', $isEdit ? 'Parolă nouă (opțional)' : 'Parolă', '', ['type' => 'password', 'required' => !$isEdit, 'hint' => 'Minimum 12 caractere, cu litere mici, litere mari și cifre.' . ($isEdit ? ' Lasă gol ca să păstrezi parola actuală.' : ''), 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 12, 'maxlength' => 200]]) ?>
        <?= f_input('password_confirm', 'Repetă parola', '', ['type' => 'password', 'required' => !$isEdit, 'attrs' => ['autocomplete' => 'new-password', 'maxlength' => 200]]) ?>
      <?php endif; ?>
      <div class="form-actions">
        <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Salvează utilizatorul' : 'Creează contul' ?></button>
        <?php if ($isEdit): ?><a class="btn" href="<?= e(admin_url('utilizatori')) ?>">Renunță</a><?php endif; ?>
      </div>
    </form>
  </section>

  <section class="card card--flush">
    <h2>Ce poate face fiecare rol</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Secțiune</th><?php foreach (Auth::ROLES as $rk => $rl): ?><th title="<?= e($rl) ?>"><?= e(explode(' ', $rl)[0]) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach (Auth::PERMISSION_LABELS as $pk => $pl): ?>
        <tr>
          <td><?= e($pl) ?></td>
          <?php foreach (Auth::ROLES as $rk => $rl): $can = $rk === 'owner' || in_array($pk, Auth::PERMISSIONS[$rk] ?? [], true); ?>
          <td><?= $can ? '<span class="badge badge--on">da</span>' : '<span class="muted" aria-label="nu">—</span>' ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="hint" style="padding:10px 14px">Proprietarul are acces la tot, inclusiv la utilizatori, securitate, backup și actualizări. Trebuie să existe mereu cel puțin un proprietar activ.</p>
  </section>
</div>
