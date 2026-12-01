<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Request;

/** Pagini de continut (termeni, confidentialitate, informatii) cu traduceri HU / EN. */
final class PagesController extends AdminController
{
    public const KINDS = ['legal' => 'Juridică', 'info' => 'Informativă', 'page' => 'Pagină simplă'];
    public const TR_LOCALES = ['hu' => 'Magyar (HU)', 'en' => 'English (EN)'];
    private const TR_FIELDS = ['title' => 190, 'body' => 200000, 'seo_title' => 190, 'seo_description' => 320];

    /** Adrese ocupate de rutele fixe ale site-ului: o pagina nu le poate folosi. */
    private const RESERVED = [
        'meniu', 'contact', 'cos', 'comanda', 'control', 'produs', 'plata', 'api', 'install', 'hu', 'en', 'sitemap.xml',
        'robots.txt', 'feed', 'cron', 'webhooks', 'assets', 'uploads', 'app', 'storage', 'vendor', 'index.php',
    ];

    /** Pagini catre care site-ul are linkuri fixe (formularul de comanda, bannerul de cookie-uri, meniul). */
    public const LINKED_SLUGS = ['termeni-si-conditii', 'politica-de-confidentialitate', 'politica-de-cookies', 'alergeni'];

    public const ALLOWED_TAGS = 'p, br, h2, h3, h4, ul, ol, li, strong, b, em, i, u, a, blockquote, table, thead, tbody, tr, th, td, hr, mark, span, small';

    public const SHORTCODES = [
        '[[firma]]' => 'Denumirea firmei',
        '[[cui]]' => 'CUI',
        '[[reg_com]]' => 'Nr. Registrul Comerțului',
        '[[sediu]]' => 'Sediul social',
        '[[adresa]]' => 'Adresa restaurantului și orașul',
        '[[telefon]]' => 'Telefon (link apelabil)',
        '[[email]]' => 'Email (link)',
        '[[site]]' => 'Domeniul site-ului',
        '[[url:slug-pagina]]' => 'Adresa unei alte pagini, de pus într-un link: <a href="[[url:alergeni]]">…</a>',
        '[[allergen_list]]' => 'Lista celor 14 alergeni',
    ];

    public function index(Request $req): string
    {
        return $this->view('pages/index', [
            'title' => 'Pagini',
            'rows' => App::db()->all('SELECT id, slug, title, kind, is_published, needs_review, show_in_footer, sort, updated_at, created_at FROM pages ORDER BY sort, id'),
        ]);
    }

    public function form(Request $req): string
    {
        $db = App::db();
        $id = (int)($req->params['id'] ?? 0);
        $page = null;
        $tr = [];
        if ($id > 0) {
            $page = $db->one('SELECT * FROM pages WHERE id = ?', [$id]);
            if (!$page) {
                $this->fail('pagini', 'Pagina nu există.');
            }
            foreach ($db->all("SELECT locale, field, `value` FROM content_translations WHERE entity = 'page' AND entity_id = ?", [$id]) as $r) {
                $tr[$r['locale']][$r['field']] = $r['value'];
            }
        }
        $old = $this->old();
        if ($old) {
            // Dupa o eroare de validare reafisam ce a scris utilizatorul.
            $oldTr = is_array($old['tr'] ?? null) ? $old['tr'] : [];
            foreach (array_keys(self::TR_LOCALES) as $loc) {
                foreach (array_keys(self::TR_FIELDS) as $field) {
                    if (is_string($oldTr[$loc][$field] ?? null)) {
                        $tr[$loc][$field] = $oldTr[$loc][$field];
                    }
                }
            }
            unset($old['tr'], $old['id']);
            $page = array_filter($old, 'is_scalar') + ($page ?? []);
        }
        return $this->view('pages/form', [
            'title' => $id > 0 ? 'Pagina „' . ($page['title'] ?? '') . '”' : 'Pagină nouă',
            'id' => $id,
            'p' => $page ?? ['kind' => 'page', 'is_published' => 0, 'show_in_footer' => 1, 'sort' => 0, 'needs_review' => 0],
            'tr' => $tr,
            'slugLocked' => $id > 0 && in_array((string)$db->val('SELECT slug FROM pages WHERE id = ?', [$id]), self::LINKED_SLUGS, true),
            'enabledLocales' => I18n::enabled(),
        ]);
    }

    public function save(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $back = $id > 0 ? 'pagini/' . $id : 'pagini/nou';
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM pages WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('pagini', 'Pagina nu mai există.');
            }
        }

        $title = $this->line($req->str('title', 190));
        if ($title === '') {
            $this->fail($back, 'Scrie titlul paginii.', $_POST);
        }
        $slug = mb_strtolower($req->str('slug', 150));
        if ($slug === '') {
            $slug = slugify($title);
        }
        if ($existing && in_array($existing['slug'], self::LINKED_SLUGS, true)) {
            // Site-ul are linkuri fixe catre aceasta adresa: nu poate fi schimbata.
            $slug = $existing['slug'];
        }
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,140}$/', $slug) || str_ends_with($slug, '-') || str_contains($slug, '--')) {
            $this->fail($back, 'Adresa paginii poate conține doar litere mici fără diacritice, cifre și cratime (de exemplu „despre-noi”) și trebuie să aibă cel puțin 2 caractere.', $_POST);
        }
        if (in_array($slug, self::RESERVED, true)) {
            $this->fail($back, 'Adresa „/' . $slug . '” este folosită deja de site. Alege alta.', $_POST);
        }
        if ($db->val('SELECT id FROM campaigns WHERE slug = ?', [$slug])) {
            $this->fail($back, 'Adresa „/' . $slug . '” este folosită de o campanie. Alege alta.', $_POST);
        }
        if ($db->val('SELECT id FROM pages WHERE slug = ? AND id <> ?', [$slug, $id])) {
            $this->fail($back, 'Există deja o pagină cu adresa „/' . $slug . '”. Alege alta.', $_POST);
        }
        $kind = $req->str('kind', 20);
        if (!isset(self::KINDS[$kind])) {
            $this->fail($back, 'Alege tipul paginii.', $_POST);
        }
        $rawBody = $this->text($_POST['body'] ?? '', self::TR_FIELDS['body'] + 1);
        if ($rawBody === '' && is_string($_POST['body'] ?? null) && trim($_POST['body']) !== '') {
            $this->fail($back, 'Conținutul paginii nu a putut fi citit (caractere nevalide). Lipește textul din nou, ca text simplu.');
        }
        if (mb_strlen($rawBody) > self::TR_FIELDS['body']) {
            $this->fail($back, 'Conținutul paginii este prea lung (maximum 200.000 de caractere).', $_POST);
        }
        $body = $this->cleanHtml($rawBody);
        $published = $req->bool('is_published');
        if ($published && trim(strip_tags($body)) === '') {
            $this->fail($back, 'Pagina nu are conținut. Scrie textul sau las-o nepublicată.', $_POST);
        }
        $sort = $req->str('sort', 8);
        if ($sort !== '' && !preg_match('/^-?\d{1,6}$/', $sort)) {
            $this->fail($back, 'Ordinea trebuie să fie un număr întreg (de exemplu 10, 20, 30).', $_POST);
        }

        $data = [
            'title' => $title,
            'slug' => $slug,
            'kind' => $kind,
            'body' => $body,
            'is_published' => $published ? 1 : 0,
            'show_in_footer' => $req->bool('show_in_footer') ? 1 : 0,
            'sort' => (int)$sort,
            'seo_title' => $this->line($req->str('seo_title', 190)) ?: null,
            'seo_description' => $this->line($req->str('seo_description', 320)) ?: null,
            'updated_at' => now(),
        ];
        // Bifa "Am verificat" scoate marcajul; nebifata, marcajul ramane cum era.
        if ($req->bool('reviewed')) {
            $data['needs_review'] = 0;
        }

        // Traduceri: valoare goala = sterge randul (se afiseaza textul in romana).
        $trIn = is_array($_POST['tr'] ?? null) ? $_POST['tr'] : [];
        $translations = [];
        foreach (array_keys(self::TR_LOCALES) as $loc) {
            foreach (self::TR_FIELDS as $field => $max) {
                $val = $this->text($trIn[$loc][$field] ?? '', $max);
                $val = $field === 'body' ? $this->cleanHtml($val) : $this->line($val);
                if ($field === 'body' && trim(strip_tags($val)) === '' && !str_contains($val, '<hr')) {
                    $val = '';
                }
                $translations[] = [$loc, $field, $val];
            }
        }

        $id = $db->tx(static function ($db) use ($id, $data, $translations): int {
            if ($id > 0) {
                $db->update('pages', $data, 'id = ?', [$id]);
            } else {
                $id = $db->insert('pages', $data + ['needs_review' => 0, 'created_at' => now()]);
            }
            foreach ($translations as [$loc, $field, $val]) {
                if ($val === '') {
                    $db->delete('content_translations', "entity = 'page' AND entity_id = ? AND locale = ? AND field = ?", [$id, $loc, $field]);
                } else {
                    $db->run(
                        "INSERT INTO content_translations (entity, entity_id, locale, field, `value`) VALUES ('page', ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
                        [$id, $loc, $field, $val]
                    );
                }
            }
            return $id;
        });
        I18n::flush();
        $this->audit($existing ? 'page.saved' : 'page.created', 'page', $id, ['slug' => $slug, 'is_published' => $data['is_published'], 'reviewed' => $req->bool('reviewed')]);
        $stillReview = $existing && (int)$existing['needs_review'] === 1 && !$req->bool('reviewed');
        $this->to(
            'pagini/' . $id,
            'Pagina a fost salvată.' . ($stillReview ? ' Este încă marcată „de verificat”: după ce ai verificat textul, bifează „Am verificat conținutul acestei pagini”.' : ''),
            $stillReview ? 'warning' : 'success'
        );
    }

    public function delete(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $page = $db->one('SELECT id, slug, title, kind FROM pages WHERE id = ?', [$id]);
        if (!$page) {
            $this->fail('pagini', 'Pagina nu mai există.');
        }
        if ($page['kind'] === 'legal') {
            $this->fail('pagini/' . $id, 'Paginile juridice nu pot fi șterse. Dacă nu mai vrei să apară pe site, debifează „Publicată”.');
        }
        if (in_array($page['slug'], self::LINKED_SLUGS, true)) {
            $this->fail('pagini/' . $id, 'Site-ul are linkuri fixe către această pagină, așa că nu poate fi ștearsă. O poți doar ascunde, debifând „Publicată”.');
        }
        $db->tx(static function ($db) use ($id): void {
            $db->delete('content_translations', "entity = 'page' AND entity_id = ?", [$id]);
            $db->delete('pages', 'id = ?', [$id]);
        });
        I18n::flush();
        $this->audit('page.deleted', 'page', $id, ['slug' => $page['slug'], 'title' => $page['title']]);
        $this->to('pagini', 'Pagina „' . $page['title'] . '” a fost ștearsă.');
    }

    /** Text pe mai multe randuri din formular: fara caractere de control, cu lungime maxima. */
    private function text(mixed $v, int $max): string
    {
        if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
            return '';
        }
        $v = str_replace(["\r\n", "\r"], "\n", $v);
        return mb_substr(trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v)), 0, $max);
    }

    private function line(string $v): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $v));
    }
}
