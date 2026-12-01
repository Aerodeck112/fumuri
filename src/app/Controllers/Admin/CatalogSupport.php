<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Request;

/**
 * Ajutoare comune modulelor de catalog, campanii si promotii:
 * traduceri de continut (HU / EN), validarea sumelor si a numerelor, biblioteca media.
 */
trait CatalogSupport
{
    /** Limbile in care se traduce continutul (toate, mai putin romana). @return array<string,string> */
    protected function trLocales(): array
    {
        $l = I18n::SUPPORTED;
        unset($l[I18n::DEFAULT]);
        return $l;
    }

    /** Parametru text din URL (ignora valorile de tip array). */
    protected function query(Request $req, string $key, int $max = 100): string
    {
        $v = $req->get($key, '');
        return is_scalar($v) ? mb_substr(trim((string)$v), 0, $max) : '';
    }

    /** Text curatat dintr-o valoare oarecare (campuri din array-uri POST). */
    protected function clean(mixed $v, int $max): string
    {
        if (!is_scalar($v)) {
            return '';
        }
        $v = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$v));
        return mb_substr($v, 0, $max);
    }

    /** @return array<string,array<string,string>> [limba => [camp => valoare]] */
    protected function translations(string $entity, int $id): array
    {
        $out = [];
        if ($id > 0) {
            foreach (App::db()->all('SELECT locale, field, `value` FROM content_translations WHERE entity = ? AND entity_id = ?', [$entity, $id]) as $r) {
                $out[$r['locale']][$r['field']] = (string)$r['value'];
            }
        }
        return $out;
    }

    /**
     * Salveaza campurile tr[limba][camp] din formular. Valoare goala = sterge traducerea.
     * @param array<string,int> $fields camp => lungime maxima
     */
    protected function saveTranslations(string $entity, int $id, array $fields): void
    {
        $in = $_POST['tr'] ?? null;
        if (!is_array($in)) {
            return;
        }
        $db = App::db();
        foreach (array_keys($this->trLocales()) as $locale) {
            if (!isset($in[$locale]) || !is_array($in[$locale])) {
                continue;
            }
            foreach ($fields as $field => $max) {
                if (!array_key_exists($field, $in[$locale])) {
                    continue;
                }
                $value = $this->clean($in[$locale][$field], $max);
                if ($value === '') {
                    $db->delete('content_translations', 'entity = ? AND entity_id = ? AND locale = ? AND field = ?', [$entity, $id, $locale, $field]);
                } else {
                    $db->run(
                        'INSERT INTO content_translations (entity, entity_id, locale, field, `value`) VALUES (?,?,?,?,?)
                         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                        [$entity, $id, $locale, $field, $value]
                    );
                }
            }
        }
        I18n::flush();
    }

    protected function deleteTranslations(string $entity, int $id): void
    {
        App::db()->delete('content_translations', 'entity = ? AND entity_id = ?', [$entity, $id]);
        I18n::flush();
    }

    /**
     * Suma in lei scrisa de utilizator ("175" / "41,50") -> bani.
     * Intoarce null pentru camp gol si false pentru o valoare scrisa gresit.
     */
    protected function cents(string $raw): int|false|null
    {
        $s = str_replace([' ', "\u{00A0}"], '', trim($raw));
        if ($s === '') {
            return null;
        }
        if (!preg_match('/^\d{1,7}([.,]\d{1,2})?$/', $s)) {
            return false;
        }
        return to_cents($s);
    }

    /**
     * Numar zecimal scris de utilizator ("0,5" / "2.25"), cu cel mult $decimals zecimale.
     * Intoarce null pentru camp gol si false pentru o valoare scrisa gresit.
     */
    protected function decimal(string $raw, int $decimals = 3): float|false|null
    {
        $s = str_replace([' ', "\u{00A0}"], '', trim($raw));
        if ($s === '') {
            return null;
        }
        if (!preg_match('/^\d{1,7}([.,]\d{1,' . $decimals . '})?$/', $s)) {
            return false;
        }
        return (float)str_replace(',', '.', $s);
    }

    /**
     * Numar intreg optional intr-un interval. Intoarce null pentru camp gol si false daca nu este valid.
     */
    protected function intIn(string $raw, int $min, int $max): int|false|null
    {
        $s = trim($raw);
        if ($s === '') {
            return null;
        }
        if (!preg_match('/^-?\d{1,9}$/', $s)) {
            return false;
        }
        $n = (int)$s;
        return $n >= $min && $n <= $max ? $n : false;
    }

    /** Data si ora dintr-un camp datetime-local. Intoarce false daca valoarea nu poate fi citita. */
    protected function dtInput(string $raw): string|false|null
    {
        if (trim($raw) === '') {
            return null;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/', trim($raw))) {
            return false;
        }
        return $this->dt($raw) ?? false;
    }

    /** Data dintr-un camp de tip date. Intoarce false daca valoarea nu poate fi citita. */
    protected function dateInput(string $raw): string|false|null
    {
        if (trim($raw) === '') {
            return null;
        }
        return $this->date($raw) ?? false;
    }

    /** Caile imaginilor din biblioteca media, in ordinea folosita in listele de alegere. @return string[] */
    protected function mediaPaths(): array
    {
        return array_map('strval', App::db()->col('SELECT path FROM media ORDER BY folder, path'));
    }

    /** Marimea maxima a unui fisier incarcat, asa cum o permite serverul (ex. "2 MB"). */
    protected function uploadLimit(): string
    {
        $raw = trim((string)ini_get('upload_max_filesize'));
        $n = (float)$raw;
        $bytes = match (strtoupper(substr($raw, -1))) {
            'G' => $n * 1024 ** 3,
            'M' => $n * 1024 ** 2,
            'K' => $n * 1024,
            default => $n,
        };
        $bytes = $bytes > 0 ? min($bytes, \Fumuri\Services\Media::MAX_BYTES) : \Fumuri\Services\Media::MAX_BYTES;
        return qty_fmt(round($bytes / 1048576, 1)) . ' MB';
    }

    /** Lista de ID-uri intregi, unice, dintr-un camp POST de tip array, pastrand doar valorile permise. */
    protected function idList(mixed $in, array $allowed): array
    {
        if (!is_array($in)) {
            return [];
        }
        $allowed = array_map('intval', $allowed);
        $out = [];
        foreach ($in as $v) {
            if (is_scalar($v) && ctype_digit((string)$v) && in_array((int)$v, $allowed, true)) {
                $out[(int)$v] = (int)$v;
            }
        }
        return array_values($out);
    }
}
