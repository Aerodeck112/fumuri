<?php
declare(strict_types=1);

namespace Fumuri\Core;

final class Request
{
    public string $method;
    /** Calea fara subfolder si fara prefix de limba, incepe cu "/". */
    public string $path;
    public string $rawPath;
    public array $params = [];
    /** URL-ul cerut se termina cu "/" (folosit pentru canonicalizare). */
    public bool $trailingSlash = false;
    private ?array $json = null;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = rawurldecode($uri);
        $base = App::basePath();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $this->trailingSlash = strlen($uri) > 1 && str_ends_with($uri, '/');
        $uri = '/' . trim($uri, '/');
        $this->rawPath = $uri;
        $this->path = $uri;
    }

    /**
     * Parametru din adresa. Intoarce doar valori simple: un parametru trimis ca tablou (?q[]=1)
     * este tratat ca absent, ca sa nu ajunga in conversii la text sau in interogari.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $v = $_GET[$key] ?? $default;
        return is_array($v) ? $default : $v;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    /** Text trimis prin formular, nemodificat (parole, coduri): un camp trimis ca tablou este tratat ca gol. */
    public function postStr(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $default;
        return is_scalar($v) ? (string)$v : $default;
    }

    /** Valoare text curatata (trim, fara caractere de control), din POST sau JSON. */
    public function str(string $key, int $max = 1000, string $default = ''): string
    {
        $v = $_POST[$key] ?? ($this->json()[$key] ?? $default);
        if (!is_scalar($v)) {
            return $default;
        }
        $v = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$v));
        return mb_substr($v, 0, $max);
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $_POST[$key] ?? ($this->json()[$key] ?? ($_GET[$key] ?? $default));
        // Numerele uriase (peste ce incape exact intr-un intreg) sunt tratate ca absente.
        return is_numeric($v) && abs((float)$v) < 9.0e15 ? (int)$v : $default;
    }

    public function bool(string $key): bool
    {
        $v = $_POST[$key] ?? ($this->json()[$key] ?? null);
        return in_array($v, [1, '1', 'on', 'true', true, 'yes'], true);
    }

    public function json(): array
    {
        if ($this->json === null) {
            $this->json = [];
            if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
                $raw = (string)file_get_contents('php://input', false, null, 0, 262144);
                $d = json_decode($raw, true);
                $this->json = is_array($d) ? $d : [];
            }
        }
        return $this->json;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    }

    public function ip(): string
    {
        // REMOTE_ADDR este singura sursa de incredere pe hosting partajat.
        return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function header(string $name): string
    {
        return (string)($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? '');
    }

    /** Verifica faptul ca cererea provine de pe acelasi site (aparare CSRF pentru API). */
    public function sameOrigin(): bool
    {
        $site = $this->header('Sec-Fetch-Site');
        if ($site !== '' && !in_array($site, ['same-origin', 'none'], true)) {
            return false;
        }
        $origin = $this->header('Origin') ?: $this->header('Referer');
        if ($origin === '') {
            return $site === 'same-origin';
        }
        if (preg_match('/[\s,]/', $origin)) {
            return false; // mai multe valori / antet malformat
        }
        $h = parse_url($origin, PHP_URL_HOST);
        $p = parse_url($origin, PHP_URL_PORT);
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        return $h !== null && strtolower($h . ($p ? ':' . $p : '')) === $host;
    }
}
