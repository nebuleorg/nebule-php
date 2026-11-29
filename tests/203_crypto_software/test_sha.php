<?php
declare(strict_types=1);

/*
 * Tests d'algorithme des implémentations SHA pure PHP - lib_nebule/203_crypto_software.php
 *
 * Correction du 2026-11-30 (validation utilisateur) : les constructeurs de
 * style PHP 4 (function SHA256Data($str)) ont été renommés en __construct,
 * abandonnés par PHP 8. Compléments minimaux pour restaurer la fonctionnalité :
 *   - is_callable(array('SHA256', ...)) résolvait la classe en espace global
 *     alors qu'elle est dans Nebule\Library : remplacé par static::class ;
 *   - sprintf('%08x', entier négatif) rend 16 caractères sous PHP 64 bits :
 *     masquage & 0xFFFFFFFF ajouté dans hashHex() ;
 *   - le type de retour de SHA256/SHA224::hashing() était bool alors qu'il
 *     rend une chaîne hexadécimale : corrigé en string|false.
 *
 * Restent hors périmètre, figés ci-dessous comme états connus :
 *   - SHA384/SHA512::hashing() rendent false : le code indique explicitement
 *     que le fallback logiciel est "not available" et que le natif doit être
 *     utilisé ;
 *   - le mode 'bin' rend false : hashBin() est déclaré non statique et donc
 *     non appelable statiquement. Correction future : ajouter static.
 *
 * Contre-validation : la fonction native hash() de PHP (OpenSSL) fait
 * référence, plus les vecteurs publiés FIPS 180-4 en dur.
 *
 * Exécution : php tests/203_crypto_software/test_sha.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\SHA224;
use Nebule\Library\SHA256;
use Nebule\Library\SHA384;
use Nebule\Library\SHA512;

// -------------------------------------------------------------------------------------------

// Corps de test reproductible : alphabet répété, et données binaires à octets
// élevés (0x80-0xff) pour couvrir les chemins de remplissage.
$alphaBody = str_repeat('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789', 400);
$binaryBody = '';
for ($i = 0; $i < 512; $i++)
    $binaryBody .= chr(0x80 + ($i % 128));

// Longueurs de test : entrée vide, autour des frontières de blocs (55/56),
// un bloc pile, plusieurs blocs, entrée grande.
$lengths = array(0, 1, 2, 3, 31, 32, 33, 54, 55, 56, 57, 63, 64, 65,
    111, 112, 113, 127, 128, 129, 255, 256, 257, 511, 512, 1000, 10000);

// T1 - SHA256 pure PHP conforme au natif sur toutes les longueurs.
$mismatches = 0;
foreach ($lengths as $len) {
    $data = substr($alphaBody, 0, $len);
    if (SHA256::hashing($data, 'hex') !== hash('sha256', $data))
        $mismatches++;
}
foreach (array(0, 1, 55, 56, 63, 64, 111, 112, 127, 128, 500) as $len) {
    $data = substr($binaryBody, 0, $len);
    if (SHA256::hashing($data, 'hex') !== hash('sha256', $data))
        $mismatches++;
}
nt_check('T1 - SHA256 conforme au natif (' . count($lengths) . ' longueurs + 11 binaires)',
    $mismatches === 0);

// T2 - SHA224 pure PHP conforme au natif sur toutes les longueurs.
$mismatches = 0;
foreach ($lengths as $len) {
    $data = substr($alphaBody, 0, $len);
    if (SHA224::hashing($data, 'hex') !== hash('sha224', $data))
        $mismatches++;
}
foreach (array(0, 1, 55, 56, 63, 64, 111, 112, 127, 128, 500) as $len) {
    $data = substr($binaryBody, 0, $len);
    if (SHA224::hashing($data, 'hex') !== hash('sha224', $data))
        $mismatches++;
}
nt_check('T2 - SHA224 conforme au natif (' . count($lengths) . ' longueurs + 11 binaires)',
    $mismatches === 0);

// T3 - Vecteurs publiés FIPS 180-4, en dur : la référence ne dépend pas du natif.
nt_check('T3 - SHA256("abc") = vecteur FIPS 180-4',
    SHA256::hashing('abc', 'hex') === 'ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad');
nt_check('T3 - SHA224("abc") = vecteur FIPS 180-4',
    SHA224::hashing('abc', 'hex') === '23097d223405d8228642a477bda255b32aadbce4bda0b3f7e36c9da7');
nt_check('T3 - SHA256("") = vecteur FIPS 180-4 (entrée vide)',
    SHA256::hashing('', 'hex') === 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855');
nt_check('T3 - SHA224("") = vecteur FIPS 180-4 (entrée vide)',
    SHA224::hashing('', 'hex') === 'd14a028c2a3a2bc9476102bb288234c415a2b01f828ea62ac5b3e42f');

// T4 - États figés : fallbacks volontairement indisponibles.
nt_check('T4 - SHA384::hashing rend false (fallback non disponible)',
    SHA384::hashing('abc', 'hex') === false);
nt_check('T4 - SHA512::hashing rend false (fallback non disponible)',
    SHA512::hashing('abc', 'hex') === false);

// T5 - État figé : mode bin non implémenté (hashBin non statique), rend false.
nt_capture_warnings_start();
$result = SHA256::hashing('abc', 'bin');
$warnings = nt_capture_warnings_stop();
nt_check('T5 - mode bin rend false (état figé)', $result === false);

nt_finish();
