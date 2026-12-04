<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;

/** Catalog: categorii de produse (o singura pagina: lista + formular). */
final class CategoriesController extends AdminController
{
    use CatalogSupport;

    /** Campuri traduse (aceleasi pe care le localizeaza Catalog::category) => lungime maxima. */
    public const TR_FIELDS = ['name' => 150, 'description' => 5000, 'note' => 255];
    public const KINDS = ['food' => 'Mâncare', 'bar' => 'Bar (băuturi)', 'seasonal' => 'Sezonier (doar în campanii)'];

    public function index(Request $req): string
    {
        $db = App::db();
        $editId = (int)$this->query($req, 'edit', 10);
        $row = null;
        if ($editId > 0) {
            $row = $db->one('SELECT * FROM categories WHERE id = ?', [$editId]);
            if (!$row) {
                $this->fail('categorii', 'Categoria nu există.');
            }
        }
        $old = $this->old();
        if (($old['_form'] ?? '') !== 'category' || (int)($old['id'] ?? 0) !== $editId) {
            $old = [];
        }
        return $this->view('categories', [
            'title' => 'Categorii',
            'rows' => $db->all(
                'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count,
                        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS active_count
                 FROM categories c ORDER BY c.sort, c.id'
            ),
            'row' => $row ?? ['id' => 0, 'kind' => 'food', 'is_orderable' => 1, 'is_active' => 1, 'sort' => (int)$db->val('SELECT COALESCE(MAX(sort), 0) + 10 FROM categories')],
            'old' => $old,
            'tr' => $old && is_array($old['tr'] ?? null) ? $old['tr'] : $this->translations('category', $editId),
        ]);
    }

    public function save(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM categories WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('categorii', 'Categoria nu există.');
            }
        }
        $back = ($id ? 'categorii?edit=' . $id : 'categorii') . '#formular';
        $bad = fn(string $msg) => $this->fail($back, $msg, $_POST);

        $name = $req->str('name', 150);
        if ($name === '') {
            $bad('Scrie denumirea categoriei.');
        }
        $slug = trim(mb_substr(slugify($req->str('slug', 120) ?: $name), 0, 120), '-');
        if ($slug === '') {
            $bad('Adresa (slug) nu poate fi goală. Folosește litere mici, cifre și cratime.');
        }
        if ($db->val('SELECT 1 FROM categories WHERE slug = ? AND id <> ?', [$slug, $id])) {
            $bad('Există deja o categorie cu adresa „' . $slug . '”. Alege altă adresă (slug).');
        }
        $kind = $req->str('kind', 20);
        if (!isset(self::KINDS[$kind])) {
            $bad('Alege tipul categoriei din listă.');
        }
        $sort = $this->intIn($req->str('sort', 9), -100000, 100000);
        if ($sort === false) {
            $bad('Ordinea de afișare trebuie să fie un număr întreg.');
        }

        $data = [
            'slug' => $slug,
            'name' => $name,
            'description' => $req->str('description', 5000) ?: null,
            'note' => $req->str('note', 255) ?: null,
            'kind' => $kind,
            'is_orderable' => (int)$req->bool('is_orderable'),
            'is_active' => (int)$req->bool('is_active'),
            'sort' => $sort ?? 0,
            'seo_title' => $req->str('seo_title', 190) ?: null,
            'seo_description' => $req->str('seo_description', 320) ?: null,
        ];
        $id = (int)$db->tx(function () use ($db, $id, $data): int {
            if ($id > 0) {
                $db->update('categories', $data + ['updated_at' => now()], 'id = ?', [$id]);
            } else {
                $id = $db->insert('categories', $data + ['created_at' => now()]);
            }
            $this->saveTranslations('category', $id, self::TR_FIELDS);
            return $id;
        });
        $this->audit($existing ? 'category.updated' : 'category.created', 'category', $id, ['name' => $name]);
        $this->to('categorii', 'Categoria „' . $name . '” a fost salvată.');
    }

    public function delete(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $c = $db->one('SELECT id, name FROM categories WHERE id = ?', [$id]);
        if (!$c) {
            $this->fail('categorii', 'Categoria nu există.');
        }
        $products = (int)$db->val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
        if ($products > 0) {
            $this->fail('categorii', 'Categoria „' . $c['name'] . '” are ' . $products . ($products === 1 ? ' produs' : ' produse') . ' și nu poate fi ștearsă. Mută produsele în altă categorie sau dezactivează categoria.');
        }
        $db->tx(function () use ($db, $id): void {
            $db->delete('categories', 'id = ?', [$id]);
            $this->deleteTranslations('category', $id);
        });
        $this->audit('category.deleted', 'category', $id, ['name' => $c['name']]);
        $this->to('categorii', 'Categoria „' . $c['name'] . '” a fost ștearsă.');
    }
}
