<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;

/** Catalog: grupuri de optiuni suplimentare si optiunile lor (o singura pagina). */
final class OptionsController extends AdminController
{
    use CatalogSupport;

    public const SELECTIONS = ['multi' => 'Mai multe opțiuni (bife)', 'single' => 'O singură opțiune'];
    private const TR_FIELDS = ['name' => 150];

    public function index(Request $req): string
    {
        $db = App::db();
        $options = [];
        foreach ($db->all('SELECT * FROM options ORDER BY sort, id') as $o) {
            $options[(int)$o['group_id']][] = $o;
        }
        $usage = [];
        foreach ($db->all('SELECT pg.group_id, p.id, p.name, p.is_active FROM product_option_groups pg JOIN products p ON p.id = pg.product_id ORDER BY p.name, p.id') as $u) {
            $usage[(int)$u['group_id']][] = $u;
        }
        $tr = ['option_group' => [], 'option' => []];
        foreach ($db->all("SELECT entity, entity_id, locale, `value` FROM content_translations WHERE entity IN ('option_group', 'option') AND field = 'name'") as $t) {
            $tr[$t['entity']][(int)$t['entity_id']][$t['locale']] = (string)$t['value'];
        }
        $old = $this->old();
        if (!in_array($old['_form'] ?? '', ['group', 'option'], true)) {
            $old = [];
        }
        return $this->view('options', [
            'title' => 'Opțiuni suplimentare',
            'groups' => $db->all('SELECT * FROM option_groups ORDER BY sort, id'),
            'options' => $options,
            'usage' => $usage,
            'tr' => $tr,
            'old' => $old,
            'locales' => $this->trLocales(),
            'nextSort' => (int)$db->val('SELECT COALESCE(MAX(sort), 0) + 10 FROM option_groups'),
        ]);
    }

    public function saveGroup(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM option_groups WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('optiuni', 'Grupul de opțiuni nu există.');
            }
        }
        $back = 'optiuni#grup-' . ($id ?: 'nou');
        $bad = fn(string $msg) => $this->fail($back, $msg, $_POST);

        $name = $req->str('name', 150);
        if ($name === '') {
            $bad('Scrie denumirea grupului de opțiuni.');
        }
        $selection = $req->str('selection', 10);
        if (!isset(self::SELECTIONS[$selection])) {
            $bad('Alege din listă cum se selectează opțiunile.');
        }
        $max = $this->intIn($req->str('max_choices', 4), 1, 50);
        if ($max === false) {
            $bad('Numărul maxim de opțiuni alese trebuie să fie între 1 și 50. Lasă câmpul gol pentru „fără limită”.');
        }
        $sort = $this->intIn($req->str('sort', 9), -100000, 100000);
        if ($sort === false) {
            $bad('Ordinea de afișare trebuie să fie un număr întreg.');
        }
        $data = [
            'name' => $name,
            'selection' => $selection,
            'is_required' => (int)$req->bool('is_required'),
            'max_choices' => $selection === 'multi' ? $max : null,
            'is_active' => (int)$req->bool('is_active'),
            'sort' => $sort ?? 0,
        ];
        $id = (int)$db->tx(function () use ($db, $id, $data): int {
            if ($id > 0) {
                $db->update('option_groups', $data, 'id = ?', [$id]);
            } else {
                $id = $db->insert('option_groups', $data);
            }
            $this->saveTranslations('option_group', $id, self::TR_FIELDS);
            return $id;
        });
        $this->audit($existing ? 'option_group.updated' : 'option_group.created', 'option_group', $id, ['name' => $name]);
        $this->to('optiuni#grup-' . $id, $existing ? 'Grupul „' . $name . '” a fost salvat.' : 'Grupul „' . $name . '” a fost creat. Adaugă-i opțiuni, apoi bifează-l la produsele care îl folosesc.');
    }

    public function deleteGroup(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $g = $db->one('SELECT id, name FROM option_groups WHERE id = ?', [$id]);
        if (!$g) {
            $this->fail('optiuni', 'Grupul de opțiuni nu există.');
        }
        $db->tx(function () use ($db, $id): void {
            foreach ($db->col('SELECT id FROM options WHERE group_id = ?', [$id]) as $oid) {
                $this->deleteTranslations('option', (int)$oid);
            }
            // Optiunile si legaturile cu produsele se sterg odata cu grupul (chei externe cu CASCADE).
            $db->delete('option_groups', 'id = ?', [$id]);
            $this->deleteTranslations('option_group', $id);
        });
        $this->audit('option_group.deleted', 'option_group', $id, ['name' => $g['name']]);
        $this->to('optiuni', 'Grupul „' . $g['name'] . '” și opțiunile lui au fost șterse.');
    }

    public function saveOption(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM options WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('optiuni', 'Opțiunea nu există.');
            }
        }
        $groupId = $existing ? (int)$existing['group_id'] : $req->int('group_id');
        if (!$db->val('SELECT 1 FROM option_groups WHERE id = ?', [$groupId])) {
            $this->fail('optiuni', 'Grupul de opțiuni nu există.');
        }
        $back = 'optiuni#grup-' . $groupId;
        $bad = fn(string $msg) => $this->fail($back, $msg, $_POST);

        $name = $req->str('name', 150);
        if ($name === '') {
            $bad('Scrie denumirea opțiunii.');
        }
        $price = $this->cents($req->str('price', 20));
        if ($price === false || ($price ?? 0) > 1000000) {
            $bad('Scrie prețul suplimentar în lei, de exemplu 11 sau 4,50. Scrie 0 dacă opțiunea este gratuită.');
        }
        $sort = $this->intIn($req->str('sort', 9), -100000, 100000);
        if ($sort === false) {
            $bad('Ordinea de afișare trebuie să fie un număr întreg.');
        }
        $data = [
            'name' => $name,
            'price_cents' => $price ?? 0,
            'is_active' => (int)$req->bool('is_active'),
            'sort' => $sort ?? 0,
        ];
        $id = (int)$db->tx(function () use ($db, $id, $groupId, $data): int {
            if ($id > 0) {
                $db->update('options', $data, 'id = ?', [$id]);
            } else {
                $id = $db->insert('options', $data + ['group_id' => $groupId]);
            }
            $this->saveTranslations('option', $id, self::TR_FIELDS);
            return $id;
        });
        $this->audit($existing ? 'option.updated' : 'option.created', 'option', $id, ['name' => $name, 'group_id' => $groupId, 'price_cents' => $data['price_cents']]);
        $this->to($back, 'Opțiunea „' . $name . '” a fost salvată.');
    }

    public function deleteOption(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $o = $db->one('SELECT id, name, group_id FROM options WHERE id = ?', [$id]);
        if (!$o) {
            $this->fail('optiuni', 'Opțiunea nu există.');
        }
        $db->tx(function () use ($db, $id): void {
            $db->delete('options', 'id = ?', [$id]);
            $this->deleteTranslations('option', $id);
        });
        $this->audit('option.deleted', 'option', $id, ['name' => $o['name'], 'group_id' => (int)$o['group_id']]);
        $this->to('optiuni#grup-' . (int)$o['group_id'], 'Opțiunea „' . $o['name'] . '” a fost ștearsă.');
    }
}
