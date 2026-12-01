<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Services\Media;

/** Biblioteca de fotografii: incarcare, text alternativ, stergere. */
final class MediaController extends AdminController
{
    use CatalogSupport;

    private const PER_PAGE = 60;

    /**
     * Unde este folosita fiecare imagine: [cale => [descrieri]].
     * O imagine folosita nu poate fi stearsa.
     */
    private function usage(): array
    {
        $db = App::db();
        $out = [];
        foreach ($db->all("SELECT name, image FROM products WHERE image IS NOT NULL AND image <> ''") as $p) {
            $out[(string)$p['image']][] = 'produsul „' . $p['name'] . '”';
        }
        foreach ($db->all('SELECT name, hero_image, gallery FROM campaigns') as $c) {
            if ((string)$c['hero_image'] !== '') {
                $out[(string)$c['hero_image']][] = 'campania „' . $c['name'] . '” (imaginea principală)';
            }
            $gallery = json_decode((string)$c['gallery'], true);
            foreach (is_array($gallery) ? $gallery : [] as $g) {
                if (is_string($g) && $g !== '') {
                    $out[$g][] = 'campania „' . $c['name'] . '” (galerie)';
                }
            }
        }
        // Aceleasi valori implicite ca in paginile publice.
        $out[(string)Settings::get('home.hero_image', 'site/smoker-pulpa.jpg')][] = 'prima pagină (imaginea principală)';
        $out[(string)Settings::get('home.story_image', 'site/pitmaster.jpg')][] = 'prima pagină (secțiunea despre restaurant)';
        return $out;
    }

    private function folderParam(string $folder): string
    {
        return preg_match('/^[a-z0-9_-]{1,60}$/', $folder) ? $folder : '';
    }

    public function index(Request $req): string
    {
        $db = App::db();
        $folders = $db->all('SELECT folder, COUNT(*) AS n FROM media GROUP BY folder ORDER BY folder');
        $folder = $this->folderParam($this->query($req, 'folder', 60));
        if ($folder !== '' && !in_array($folder, array_column($folders, 'folder'), true)) {
            $folder = '';
        }
        $where = $folder !== '' ? ' WHERE folder = ?' : '';
        $params = $folder !== '' ? [$folder] : [];
        $total = (int)$db->val('SELECT COUNT(*) FROM media' . $where, $params);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int)$this->query($req, 'pagina', 6)));
        $rows = $db->all('SELECT * FROM media' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE), $params);
        $usage = $this->usage();
        foreach ($rows as &$r) {
            $variants = Media::variants((string)$r['path']);
            // Cea mai mica varianta WebP este suficienta pentru miniatura.
            $r['thumb'] = $variants ? reset($variants) : $r['path'];
            $r['used'] = $usage[$r['path']] ?? [];
        }
        unset($r);
        return $this->view('media', [
            'title' => 'Fotografii',
            'rows' => $rows,
            'folders' => $folders,
            'folder' => $folder,
            'total' => $total,
            'all' => (int)array_sum(array_column($folders, 'n')),
            'page' => $page,
            'pages' => $pages,
            'maxUpload' => $this->uploadLimit(),
            'maxFiles' => max(1, (int)ini_get('max_file_uploads')),
        ]);
    }

    public function upload(Request $req): never
    {
        $in = $_FILES['files'] ?? null;
        $files = [];
        if (is_array($in) && is_array($in['name'] ?? null)) {
            // $_FILES pentru un camp multiplu: [name => [..], tmp_name => [..], ...] -> lista de fisiere
            foreach (array_keys($in['name']) as $i) {
                $files[] = [
                    'name' => is_scalar($in['name'][$i] ?? null) ? (string)$in['name'][$i] : '',
                    'type' => is_scalar($in['type'][$i] ?? null) ? (string)$in['type'][$i] : '',
                    'tmp_name' => is_scalar($in['tmp_name'][$i] ?? null) ? (string)$in['tmp_name'][$i] : '',
                    'error' => is_numeric($in['error'][$i] ?? null) ? (int)$in['error'][$i] : UPLOAD_ERR_NO_FILE,
                    'size' => is_numeric($in['size'][$i] ?? null) ? (int)$in['size'][$i] : 0,
                ];
            }
        } elseif (is_array($in) && isset($in['name'])) {
            $files[] = $in;
        }
        $files = array_values(array_filter($files, static fn($f) => (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE));
        if (!$files) {
            $this->fail('fotografii', 'Alege cel puțin o fotografie (JPG, PNG sau WebP), apoi apasă „Încarcă fotografiile”.');
        }
        $saved = [];
        foreach ($files as $f) {
            try {
                $saved[] = Media::storeUpload($f, 'media');
            } catch (\RuntimeException $e) {
                Session::flash('error', '„' . $this->clean($f['name'], 80) . '” nu a fost încărcată: ' . $e->getMessage());
            }
        }
        if (!$saved) {
            $this->to('fotografii');
        }
        $this->audit('media.uploaded', 'media', null, ['paths' => $saved]);
        $n = count($saved);
        $this->to('fotografii?folder=media', $n === 1 ? 'Fotografia a fost încărcată.' : $n . ' fotografii au fost încărcate.');
    }

    /** Textul alternativ al unei fotografii (pentru cititoare de ecran si Google). */
    public function alt(Request $req): never
    {
        $db = App::db();
        $path = $req->str('path', 255);
        $folder = $this->folderParam($req->str('folder', 60));
        $back = 'fotografii' . ($folder !== '' ? '?folder=' . $folder : '');
        $m = $db->one('SELECT id, path FROM media WHERE path = ?', [$path]);
        if (!$m) {
            $this->fail($back, 'Fotografia nu există în bibliotecă.');
        }
        $alt = $req->str('alt', 255);
        $db->update('media', ['alt' => $alt !== '' ? $alt : null], 'id = ?', [(int)$m['id']]);
        $this->audit('media.alt', 'media', (int)$m['id'], ['path' => $m['path']]);
        $this->to($back . '#m-' . (int)$m['id'], 'Textul alternativ pentru „' . basename((string)$m['path']) . '” a fost salvat.');
    }

    public function delete(Request $req): never
    {
        $db = App::db();
        $path = $req->str('path', 255);
        $folder = $this->folderParam($req->str('folder', 60));
        $back = 'fotografii' . ($folder !== '' ? '?folder=' . $folder : '');
        $m = $db->one('SELECT id, path FROM media WHERE path = ?', [$path]);
        if (!$m) {
            $this->fail($back, 'Fotografia nu există în bibliotecă.');
        }
        $used = $this->usage()[$m['path']] ?? [];
        if ($used) {
            $this->fail($back . '#m-' . (int)$m['id'], 'Fotografia „' . basename((string)$m['path']) . '” nu poate fi ștearsă, pentru că este folosită la: ' . implode(', ', array_slice($used, 0, 5)) . (count($used) > 5 ? ' și altele' : '') . '. Alege întâi altă fotografie acolo.');
        }
        Media::delete((string)$m['path']);
        $this->audit('media.deleted', 'media', (int)$m['id'], ['path' => $m['path']]);
        $this->to($back, 'Fotografia „' . basename((string)$m['path']) . '” a fost ștearsă.');
    }
}
