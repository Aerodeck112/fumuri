<?php
/**
 * Construieste pachetele de livrare FUMURI in dist/.
 *
 *   php tools/build-release.php install
 *       -> dist/FUMURI-vX.Y.Z-install.zip (se dezarhiveaza in directorul site-ului, apoi /install/)
 *
 *   php tools/build-release.php update --key=/cale/fumuri-signing.key [--from=dist/FUMURI-v1.0.0-install.zip] [--min=1.0.0] [--changelog="Text 1|Text 2"]
 *       -> dist/FUMURI-vX.Y.Z-update.zip (semnat Ed25519; se incarca in Control Center > Actualizari)
 *       Cu --from, pachetul contine doar fisierele modificate fata de versiunea indicata.
 *
 * Inainte de build: `cd frontend && npm ci && npm run build` si `cd src && composer install --no-dev -o`.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$mode = $argv[1] ?? '';
$opts = [];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z]+)=(.*)$/s', $a, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
$src = rtrim($opts['src'] ?? $root . '/src', '/');
$dist = rtrim($opts['dist'] ?? $root . '/dist', '/');
if (!in_array($mode, ['install', 'update'], true)) {
    fwrite(STDERR, "Utilizare: php tools/build-release.php install | update --key=... [--from=...]\n");
    exit(1);
}
$version = (string)(require $src . '/app/version.php');
if (!is_file($src . '/vendor/autoload.php') || !is_file($src . '/assets/app.css')) {
    fwrite(STDERR, "Lipsesc src/vendor sau src/assets. Ruleaza composer install si npm run build.\n");
    exit(1);
}
@mkdir($dist, 0755, true);

/** Fisierele aplicatiei care fac parte din livrare: cale relativa => cale absoluta. */
function collect(string $src, bool $forUpdate): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile() || $f->isLink()) {
            continue;
        }
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($src) + 1));
        if (str_ends_with($rel, '.DS_Store') || str_starts_with($rel, 'uploads/media/')) {
            continue;
        }
        // Din dependente se livreaza doar codul necesar la rulare (fara istoric git, teste, exemple, documentatie).
        if (str_starts_with($rel, 'vendor/') && preg_match('#/(\.git|\.github|tests?|docs?|examples?)/|\.(md|dist|yml|yaml)$|/(get_oauth_token\.php|phpunit[^/]*|phpcs[^/]*|\.[a-z]+ignore|\.editorconfig)$#i', '/' . $rel)) {
            continue;
        }
        if (str_starts_with($rel, 'storage/')) {
            // Din storage se livreaza doar protectia .htaccess (niciodata configuratie, jurnale, backupuri).
            if ($forUpdate || $rel !== 'storage/.htaccess') {
                continue;
            }
        }
        if (str_starts_with($rel, 'uploads/') && $forUpdate) {
            continue; // imaginile clientului nu sunt atinse de actualizari
        }
        if ($forUpdate && str_starts_with($rel, 'app/seed/')) {
            continue;
        }
        $out[$rel] = $f->getPathname();
    }
    ksort($out);
    return $out;
}

if ($mode === 'install') {
    $file = "$dist/FUMURI-v$version-install.zip";
    @unlink($file);
    $zip = new ZipArchive();
    $zip->open($file, ZipArchive::CREATE);
    $n = 0;
    foreach (collect($src, false) as $rel => $abs) {
        $zip->addFile($abs, $rel);
        // Imaginile sunt deja comprimate: le stocam fara recomprimare.
        if (preg_match('/\.(jpe?g|png|webp|woff2|ico)$/i', $rel)) {
            $zip->setCompressionName($rel, ZipArchive::CM_STORE);
        }
        $n++;
    }
    foreach (['storage/logs', 'storage/sessions', 'storage/cache', 'storage/backups', 'storage/updates', 'uploads/media'] as $d) {
        $zip->addEmptyDir($d);
        $zip->setExternalAttributesName($d . '/', ZipArchive::OPSYS_UNIX, 040755 << 16);
    }
    $zip->addFromString('CITESTE-MA.txt', implode("\r\n", [
        "FUMURI v$version - pachet de instalare",
        '',
        '1. In cPanel creeaza o baza de date MySQL si un utilizator cu toate privilegiile (MySQL Databases).',
        '2. Seteaza PHP 8.3 pentru domeniu (Select PHP Version / MultiPHP Manager).',
        '3. Incarca aceasta arhiva in directorul site-ului (de obicei public_html) cu File Manager si alege Extract.',
        '4. Deschide in browser https://domeniul-tau.ro/install/ si urmeaza pasii.',
        '5. Dupa instalare, intra in https://domeniul-tau.ro/control si parcurge lista "Inainte de lansare".',
        '',
        'Documentatia completa: docs/ (instalare cPanel, manualul administratorului, checklist de lansare).',
        '',
    ]));
    $zip->close();
    printf("OK %s (%d fisiere, %.1f MB)\nSHA-256: %s\n", basename($file), $n, filesize($file) / 1048576, hash_file('sha256', $file));
    exit(0);
}

// ------------------------------------------------------------------ update
$keyFile = $opts['key'] ?? getenv('FUMURI_SIGNING_KEY') ?: '';
if ($keyFile === '' || !is_file($keyFile)) {
    fwrite(STDERR, "Lipseste cheia privata de semnare (--key=/cale/fumuri-signing.key).\n");
    exit(1);
}
$secret = base64_decode(trim((string)file_get_contents($keyFile)), true);
if ($secret === false || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
    fwrite(STDERR, "Cheia privata este invalida.\n");
    exit(1);
}
$public = base64_encode(sodium_crypto_sign_publickey_from_secretkey($secret));
if ($public !== (string)(require $src . '/app/update_key.php')) {
    fwrite(STDERR, "Cheia privata nu corespunde cheii publice din src/app/update_key.php.\n");
    exit(1);
}
$files = collect($src, true);
$delete = [];
if (!empty($opts['from'])) {
    $old = new ZipArchive();
    if ($old->open($opts['from'], ZipArchive::RDONLY) !== true) {
        fwrite(STDERR, "Nu pot deschide arhiva --from.\n");
        exit(1);
    }
    $oldHashes = [];
    for ($i = 0; $i < $old->numFiles; $i++) {
        $name = $old->getNameIndex($i);
        if (str_ends_with($name, '/')) {
            continue;
        }
        $oldHashes[$name] = hash('sha256', (string)$old->getFromIndex($i));
    }
    $old->close();
    foreach ($files as $rel => $abs) {
        if (isset($oldHashes[$rel]) && $oldHashes[$rel] === hash_file('sha256', $abs)) {
            unset($files[$rel]);
        }
    }
    foreach (array_keys($oldHashes) as $rel) {
        $inScope = preg_match('#^(app|assets|vendor|install)/#', $rel) && !str_starts_with($rel, 'app/seed/');
        if ($inScope && !is_file($src . '/' . $rel)) {
            $delete[] = $rel;
        }
    }
}
if (!isset($files['app/version.php'])) {
    $files['app/version.php'] = $src . '/app/version.php';
}
$manifest = [
    'name' => 'fumuri',
    'version' => $version,
    'min_version' => $opts['min'] ?? '1.0.0',
    'requires_php' => '8.3.0',
    'created_at' => date('c'),
    'changelog' => array_values(array_filter(array_map('trim', explode('|', $opts['changelog'] ?? '')))),
    'files' => [],
    'delete' => $delete,
];
foreach ($files as $rel => $abs) {
    $manifest['files'][$rel] = hash_file('sha256', $abs);
}
$json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$sig = base64_encode(sodium_crypto_sign_detached($json, $secret));
$file = $opts['out'] ?? "$dist/FUMURI-v$version-update.zip";
@unlink($file);
$zip = new ZipArchive();
$zip->open($file, ZipArchive::CREATE);
$zip->addFromString('manifest.json', $json);
$zip->addFromString('manifest.sig', $sig);
foreach ($files as $rel => $abs) {
    $zip->addFile($abs, 'files/' . $rel);
}
$zip->close();
printf("OK %s (%d fisiere, %d de sters, %.1f MB)\nSHA-256: %s\n", basename($file), count($files), count($delete), filesize($file) / 1048576, hash_file('sha256', $file));
