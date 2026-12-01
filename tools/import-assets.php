<?php
/**
 * Importa fotografiile originale FUMURI (folderul primit de la client) in
 * src/uploads/, optimizate + variante WebP. Rulare:
 *   php tools/import-assets.php /cale/catre/FUMURI
 * Rezultatul (src/uploads + src/app/seed/media.json) este inclus in pachetul de instalare.
 */
declare(strict_types=1);

define('FUMURI_ROOT', dirname(__DIR__) . '/src');
require FUMURI_ROOT . '/vendor/autoload.php';

use Fumuri\Core\App;
use Fumuri\Services\Media;

App::boot(['installed' => false]);
$src = rtrim($argv[1] ?? '', '/');
if (!is_dir($src)) {
    fwrite(STDERR, "Folder sursa inexistent.\n");
    exit(1);
}
$wa = $src . '/WhatsApp Unknown 2026-12-01 at 15.17.27/WhatsApp Image 2026-12-01 at ';

// [folder, nume-fisier-nou, sursa, text alternativ]
$map = [
    // --- Produse (numele fisierelor originale corespund denumirilor din meniu) ---
    ['catalog', 'southern-combo', 'southern combo.jpg', 'Platou Southern Combo FUMURI pentru două persoane'],
    ['catalog', 'kentucky-combo', 'kentuky combo.jpg', 'Kentucky Combo cu aripioare și pulpă crocantă de pui'],
    ['catalog', 'smoked-bbq-ribs-memphis', 'SMOKED BBQ RIBS(MEMPHIS).jpg', 'Coaste de porc afumate Memphis cu cartofi prăjiți'],
    ['catalog', 'buffalo-chicken-wings', 'BUFFALLO CHICKEN WINGS (2).jpg', 'Aripioare de pui Buffalo'],
    ['catalog', 'quesabirria', 'Birria Tacos.jpg', 'Quesabirria cu consommé de vită'],
    ['catalog', 'mac-buffalo-chicken', 'Buffalo Chicken.jpg', 'Mac and cheese Buffalo Chicken'],
    ['catalog', 'buffalo-kotkodak', 'Buffalo Kotkodac.jpg', 'Loaded fries Buffalo Kotkodak'],
    ['catalog', 'mac-clasic', 'CLASIC.jpg', 'Mac and cheese clasic'],
    ['catalog', 'csf-loaded-fries', 'CSF (Cheesy Spicy Fatty).jpg', 'Loaded fries CSF cu cheddar, bacon și jalapeño'],
    ['catalog', 'cheesy-pulled-pork', 'Cheesy Pulled Pork.jpg', 'Sandwich Cheesy Pulled Pork'],
    ['catalog', 'classic-burrito', 'Classic Burrito.jpg', 'Classic Burrito cu chili con carne'],
    ['catalog', 'mac-kentucky', 'Kentucky.jpg', 'Mac and cheese Kentucky cu pui crocant'],
    ['catalog', 'mac-mad-cow', 'MAD COW (2).jpg', 'Mac and cheese Mad Cow cu birria și jalapeño'],
    ['catalog', 'original-oklahoma-smash', 'Original Oklahoma Smash.jpg', 'Burger Original Oklahoma Smash'],
    ['catalog', 'pulled-pork-feast', 'Pulled Pork Fest.jpg', 'Loaded fries Pulled Pork Feast'],
    ['catalog', 'pulled-pork-tennessee', 'Pulled Pork Tennessee.jpg', 'Sandwich Pulled Pork Tennessee'],
    ['catalog', 'smash-and-pull', 'Smash and Pull.jpg', 'Burger Smash and Pull'],
    ['catalog', 'sweet-and-heat-pulled-pork', 'Sweet & Heat Pulled Pork.jpg', 'Sandwich Sweet & Heat Pulled Pork'],
    ['catalog', 'sweet-smoke', 'Sweet Smoke.jpg', 'Burger Sweet Smoke'],
    ['catalog', 'mac-texas-chicken', 'Texas Chicken.jpg', 'Mac and cheese Texas Chicken'],
    ['catalog', 'texas-kotkodak', 'Texas Kotkodac.jpg', 'Loaded fries Texas Kotkodak'],
    ['catalog', 'transilvanene', 'TransilvaNene.jpg', 'Loaded fries TransilvaNene'],
    ['catalog', 'truffle-shrimp-noblesse', 'Truffle Shrimp Noblesse.jpg', 'Loaded fries Truffle Shrimp Noblesse'],
    ['catalog', 'kentucky-crispy', 'kentuky crispy.jpg', 'Sandwich Kentucky Crispy'],
    ['catalog', 'brownie', 'brawnie.webp', 'Brownie cu înghețată de vanilie'],
    ['catalog', 'ciolan-afumat', 'CIOLAN.jfif', 'Ciolan afumat pe pat de fasole'],
    // --- Fotografii de atmosfera / brand ---
    ['site', 'smoker-pulpa', $wa . '15.15.49 (5).jpeg', 'Carne afumată lent în smokerul FUMURI'],
    ['site', 'smoker-coaste', $wa . '15.15.49 (10).jpeg', 'Coaste de porc pe grătarul smokerului'],
    ['site', 'pitmaster', $wa . '15.15.49 (9).jpeg', 'Pitmasterul FUMURI întoarce coastele în smoker'],
    ['site', 'afumaturi-blat', $wa . '15.15.44 (1).jpeg', 'Rasol de vită și pulpă de curcan afumate la FUMURI'],
    ['site', 'ciolan', $wa . '15.15.43.jpeg', 'Ciolan afumat FUMURI'],
    ['site', 'burger-ambient', 'DSC08904.jpg', 'Sandwich cu pulled pork în lumina caldă a restaurantului'],
    ['site', 'firma-fumuri', 'DSC08926.jpg', 'Firma luminoasă FUMURI - No smoke, no fun'],
    ['site', 'bar-interior', 'DSC08924.jpg', 'Barul restaurantului FUMURI'],
    ['site', 'masa-burgeri', 'DSC08928.jpg', 'Masă cu burgeri la FUMURI'],
    ['site', 'mac-selectie', 'DSC08901.jpg', 'Selecție de mac and cheese FUMURI'],
    ['site', 'loaded-fries-selectie', 'DSC08936.jpg', 'Selecție de loaded fries FUMURI'],
    ['site', 'burgeri-platou', 'DSC08945.jpg', 'Burgeri FUMURI pe platou de lemn'],
    ['site', 'terasa', $wa . '15.15.48 (4).jpeg', 'Terasa restaurantului FUMURI'],
    ['site', 'terasa-seara', $wa . '15.15.47 (6).jpeg', 'Terasa FUMURI seara'],
    ['site', 'catering-bufet', $wa . '15.15.45 (4).jpeg', 'Bufet de catering FUMURI'],
    ['site', 'catering-platou', $wa . '15.15.46 (4).jpeg', 'Platou de catering cu mezeluri și brânzeturi'],
    ['site', 'catering-sandwich', $wa . '15.15.44.jpeg', 'Mini sandwich-uri FUMURI la un eveniment'],
    ['site', 'food-truck', 'rulota 1.jpg', 'FUMURI on Wheels la un festival'],
];

$only = $argv[2] ?? null;
$report = [];
foreach ($map as [$folder, $name, $file, $alt]) {
    $path = str_starts_with($file, '/') ? $file : $src . '/' . $file;
    if (!is_file($path)) {
        fwrite(STDERR, "LIPSA: $file\n");
        continue;
    }
    foreach (glob(FUMURI_ROOT . "/uploads/$folder/$name.*") ?: [] as $old) {
        unlink($old);
    }
    $rel = Media::import($path, $folder, $name, $alt, false);
    $abs = FUMURI_ROOT . '/uploads/' . $rel;
    [$w, $h] = getimagesize($abs);
    $report[] = ['path' => $rel, 'mime' => mime_content_type($abs), 'width' => $w, 'height' => $h, 'size' => filesize($abs), 'alt' => $alt, 'folder' => $folder];
    echo str_pad($rel, 48) . " {$w}x{$h} " . round(filesize($abs) / 1024) . "K\n";
}
@mkdir(FUMURI_ROOT . '/app/seed', 0755, true);
file_put_contents(FUMURI_ROOT . '/app/seed/media.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo count($report) . " imagini importate.\n";
