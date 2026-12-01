# FUMURI Control Center – convenții pentru module de administrare

Document pentru dezvoltatori. Citește-l înainte de a adăuga un modul nou în `/control`.

## Unde stă fiecare lucru

| Ce | Unde |
|---|---|
| Rute | `src/app/routes.php` (deja definite pentru toate modulele – NU le modifica; implementează exact metodele numite acolo) |
| Controlere admin | `src/app/Controllers/Admin/*Controller.php`, extind `AdminController` |
| Șabloane admin | `src/app/views/admin/<modul>.php` sau `src/app/views/admin/<modul>/<pagina>.php` |
| Layout | `src/app/views/layouts/admin.php` (nu îl modifica) |
| Servicii (logică) | `src/app/Services/*.php` |
| Schema DB | `src/app/migrations/0001_schema.php` (citește-o: numele coloanelor sunt sursa de adevăr) |
| CSS / JS admin | `frontend/css/admin.css`, `frontend/js/admin.js` → `cd frontend && npm run build` |
| Exemple complete | `OrdersController.php` + `views/admin/orders/*.php`, `ProfileController.php` + `views/admin/profile.php` |

## Controler

```php
namespace Fumuri\Controllers\Admin;

final class XController extends AdminController
{
    public function index(Request $req): string          // GET: întoarce HTML
    {
        return $this->view('x/index', ['title' => 'Titlul paginii', 'rows' => ...]);
    }

    public function save(Request $req): never             // POST: validează, salvează, redirecționează
    {
        $id = $req->int('id');
        $name = $req->str('name', 150);                   // text curățat, lungime maximă
        if ($name === '') {
            $this->fail('x', 'Scrie denumirea.', $_POST); // flash de eroare + păstrează valorile
        }
        // ... App::db()->insert()/update() ...
        $this->audit('x.saved', 'x', $id);               // jurnal de audit pentru orice modificare
        $this->to('x', 'Modificările au fost salvate.');  // redirect + mesaj de succes
    }
}
```

Metode disponibile în `AdminController`: `view($tpl, $data)`, `to($path, $msg, $type)`, `fail($path, $msg, $input)`,
`audit(...)`, `old()` (valorile reafișate după eroare), `dt()` / `date()` (parsare dată), `cleanHtml()` (HTML permis în pagini).

`Request`: `$req->str('camp', max)`, `$req->int('camp')`, `$req->bool('camp')`, `$req->get('q')`, `$req->post('camp')`, `$req->params['id']`.

Baza de date – `App::db()`: `all($sql, $params)`, `one()`, `val()`, `col()`, `insert($table, $data)`, `update($table, $data, $where, $params)`,
`delete($table, $where, $params)`, `tx(fn)`. **Întotdeauna parametri `?`** – niciodată valori concatenate în SQL.
Numele de coloane/tabele vin doar din cod. Pentru `ORDER BY` / filtre folosește liste albe.

Setări (tabela `settings`): `Settings::get('cheie', $default)`, `Settings::bool()`, `Settings::int()`, `Settings::set()`.
Secrete (chei API, parole SMTP): `Settings::setSecret('cheie', $valoare)` / `Settings::secret('cheie')` – se stochează criptat.
Nu afișa niciodată un secret înapoi în formular: arată doar „configurat (…ultimele 4)” și tratează câmpul gol ca „păstrează valoarea”.

Bani: în DB sunt **bani întregi (cenți)**. Din formular: `to_cents($req->str('price', 20))`. Afișare: `money($cents)`; în câmp: `lei($cents)`.

## Securitate – reguli obligatorii

1. Orice formular POST conține `<?= csrf_field() ?>` (verificarea e automată în `bootstrap.php`).
2. Orice valoare afișată trece prin `e()`. Ajutoarele `f_input`, `f_select` etc. escapează singure.
3. Permisiunile sunt verificate în rute (`perm:...`). Nu adăuga rute noi fără middleware.
4. Fără JavaScript inline și fără atribute `onclick` (CSP le blochează). Pentru confirmări: `<form data-confirm="Mesaj">`
   sau `<button data-confirm-click="Mesaj">`. Comportamentele noi se scriu în `frontend/js/admin.js`.
5. Fișiere încărcate: numai prin `Fumuri\Services\Media::storeUpload($_FILES['x'], 'media')` (validează și re-encodează imaginea).
6. Ștergeri: prin POST, cu confirmare. Nu șterge date comerciale (comenzi, clienți). Produsele/categoriile/campaniile
   folosite în comenzi se dezactivează, nu se șterg.
7. Exporturi CSV: fiecare celulă trece prin `OrdersController::csvSafe()`; separator `;`, BOM UTF-8 la început.

## Șabloane

Șablonul primește `$title` (apare în bara de sus – nu repeta un `<h1>`), datele tale și `$me` (utilizatorul curent).
Ajutoare (`src/app/admin_helpers.php`):

```php
<?= f_input('name', 'Denumire', $row['name'] ?? '', ['required' => true, 'hint' => '...', 'attrs' => ['maxlength' => 150]]) ?>
<?= f_input('price', 'Preț', lei($row['price_cents'] ?? null), ['suffix' => 'lei', 'attrs' => ['inputmode' => 'decimal']]) ?>
<?= f_input('starts_at', 'De la', dt_local($row['starts_at'] ?? null), ['type' => 'datetime-local']) ?>
<?= f_textarea('description', 'Descriere', $row['description'] ?? '', ['rows' => 4]) ?>
<?= f_select('kind', 'Tip', ['food' => 'Mâncare', 'bar' => 'Bar'], $row['kind'] ?? 'food') ?>
<?= f_check('is_active', 'Activ', $row['is_active'] ?? 1, 'Text ajutător opțional') ?>   // trimite mereu 0 sau 1
<?= post_button(admin_url('x/' . $id . '/sterge'), 'Șterge', ['confirm' => 'Ștergi?', 'class' => 'btn btn--sm btn--danger']) ?>
<?= yesno($row['is_active']) ?>  <?= status_badge($o['status']) ?>  <?= dmy($row['created_at']) ?>
```

Clase CSS existente (folosește-le; adaugă clase noi doar dacă e nevoie, în `admin.css`):

- structură: `.card`, `.card--flush` (tabel până la margini), `.grid .grid--2 / --3 / --side`, `.toolbar` (+ `.spacer`), `.filters`, `.lead`, `.muted`, `.small`
- tabele: `<div class="table-wrap"><table>`, `td.num`, `td.actions`, `<span class="sub">` (rând secundar), `.thumb`, `.empty`
- formulare: `.form-grid` (coloane automate; `.wide` = pe toată lățimea), `.form-actions`, `fieldset.group > legend`, `.hint`
- butoane: `.btn`, `.btn--primary`, `.btn--dark`, `.btn--danger`, `.btn--sm`, `.btn--lg`
- stări: `.badge`, `.badge--on / --off / --review`, `.alert .alert--success / --error / --warning / --info`
- diverse: `.tabs`, `dl.kv`, `.timeline`, `details.box`, `pre.log`, `.media-grid`, `.media-pick`, `.stats > .stat`

Limba interfeței: **română, cu diacritice**, propoziții scurte, la persoana a doua. Butoanele spun exact ce fac
(„Salvează produsul”, nu „Trimite”). Mesajele de eroare spun ce s-a întâmplat și ce are de făcut utilizatorul.

## Traduceri de conținut (HU / EN)

Textele în română stau în coloanele tabelului. Traducerile stau în `content_translations (entity, entity_id, locale, field, value)`.
Entități folosite: `product`, `category`, `campaign`, `page`, `option_group`, `option`. Într-un formular, pune traducerile
într-un `<details class="box"><summary>Traduceri</summary>` cu câmpuri `tr[hu][name]`, `tr[en][name]`…; la salvare:
valoare goală → șterge rândul, altfel `INSERT ... ON DUPLICATE KEY UPDATE`. Apoi `I18n::flush()`.

## Verificare înainte de predare

```bash
for f in src/app/Controllers/Admin/*.php src/app/views/admin/**/*.php; do php -l "$f"; done
cd frontend && npm run build
```

Server local de dezvoltare (deja pornit în sesiunea de lucru): `http://127.0.0.1:8080`, cont `admin@fumuri.test` / `Fumuri-Dev-2026!`.
Baza de date `fumuri_dev` (utilizator `fumuri`, parolă `devpass`, gazdă 127.0.0.1). **Nu rula `tools/dev-setup.php`** (șterge baza de date).
