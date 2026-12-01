<?php
/**
 * Genereaza perechea de chei Ed25519 pentru semnarea pachetelor de actualizare.
 *   php tools/make-signing-key.php /cale/sigura/fumuri-signing.key
 * Cheia PRIVATA se pastreaza doar la dezvoltator (NU in repository, NU pe serverul clientului).
 * Cheia PUBLICA se scrie in src/app/update_key.php si este livrata cu aplicatia.
 */
declare(strict_types=1);
$out = $argv[1] ?? '';
if ($out === '' || file_exists($out)) {
    fwrite(STDERR, "Indica o cale noua pentru cheia privata (fisierul nu trebuie sa existe).\n");
    exit(1);
}
$kp = sodium_crypto_sign_keypair();
file_put_contents($out, base64_encode(sodium_crypto_sign_secretkey($kp)) . "\n");
chmod($out, 0600);
$pub = base64_encode(sodium_crypto_sign_publickey($kp));
file_put_contents(dirname(__DIR__) . '/src/app/update_key.php', "<?php\n// Cheia publica Ed25519 cu care se verifica pachetele de actualizare FUMURI.\nreturn '" . $pub . "';\n");
echo "Cheie privata: $out\nCheie publica: $pub (scrisa in src/app/update_key.php)\n";
