<?php
declare(strict_types=1);

/*
 * Tests asymétriques ed25519 du backend sodium - lib_nebule/204_crypto_sodium.php
 *
 * CryptoSodium s'appuie sur l'extension sodium native : conforme RFC 8032,
 * rapide, contrairement à l'implémentation logicielle ED25519Software.
 *
 * La conformité RFC 8032 est contre-validée à l'exécution par les fonctions
 * sodium natives (sodium_crypto_sign_detached et _verify_detached), qui
 * servent de référence indépendante du backend.
 *
 * Points d'API constatés :
 *   - newAsymmetricKeys($password, $algo, $size) : ('', 'ed25519', 256) ;
 *   - clés au format hexadécimal : privée 64 octets (graine||publique),
 *     publique 32 octets ;
 *   - verify() ignore son paramètre $algo : seule ed25519 existe côté sodium
 *     (laxité documentée en T5) ;
 *   - sign() refuse le message vide (rend '').
 *
 * Exécution : php tests/204_crypto_sodium/test_asymmetric.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Crypto;
use Nebule\Library\CryptoSodium;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();
/** @var CryptoSodium $sodium */
$sodium = new CryptoSodium($nebuleInstance);
$sodium->setEnvironmentLibrary($nebuleInstance);

// -------------------------------------------------------------------------------------------

// T1 - La liste d'algorithmes asymétriques annoncés ne change pas en silence.
$list = $sodium->getAlgorithmList(Crypto::TYPE_ASYMMETRIC);
sort($list);
nt_check('T1 - algos asymétriques sodium annoncés',
    $list === array('ed25519.256', 'rsa.2048', 'rsa.4096', 'x25519.256'));

// T2 - Génération d'une paire ed25519 au format hexadécimal sodium.
$keys = $sodium->newAsymmetricKeys('', 'ed25519', 256);
nt_check('T2 - newAsymmetricKeys rend public et private',
    isset($keys['public']) && isset($keys['private']));
nt_check('T2 - clé privée hexadécimale de 64 octets (graine||publique)',
    strlen($keys['private']) === 128 && ctype_xdigit($keys['private']));
nt_check('T2 - clé publique hexadécimale de 32 octets',
    strlen($keys['public']) === 64 && ctype_xdigit($keys['public']));

// T3 - Aller-retour signature / vérification.
$signature = $sodium->sign('message a signer', $keys['private'], '');
nt_check('T3 - sign rend une signature hexadécimale de 64 octets',
    strlen($signature) === 128 && ctype_xdigit($signature));
nt_check('T3 - verify accepte le message signé',
    $sodium->verify('message a signer', $signature, $keys['public'], 'ed25519.256') === true);
nt_check('T3 - verify rejette un message modifié',
    $sodium->verify('message modifie', $signature, $keys['public'], 'ed25519.256') === false);

// Rejet d'une autre clé publique que celle liée à la clé privée.
$otherKeys = $sodium->newAsymmetricKeys('', 'ed25519', 256);
nt_check('T3 - verify rejette une clé publique étrangère',
    $sodium->verify('message a signer', $signature, $otherKeys['public'], 'ed25519.256') === false);

nt_check('T3 - sign rend "" sur message vide',
    $sodium->sign('', $keys['private'], '') === '');

// T4 - Interopérabilité RFC 8032 avec le sodium natif (référence indépendante).
$signatureVerifiedByNative = sodium_crypto_sign_verify_detached(
    hex2bin($signature), 'message a signer', hex2bin($keys['public']));
nt_check('T4 - sodium natif valide la signature du backend',
    $signatureVerifiedByNative === true);

$nativeSignature = bin2hex(sodium_crypto_sign_detached(
    'message a signer', hex2bin($keys['private'])));
nt_check('T4 - le backend valide une signature du sodium natif',
    $sodium->verify('message a signer', $nativeSignature, $keys['public'], 'ed25519.256') === true);

// T5 - Laxité documentée : verify() ignore le paramètre $algo. Une valeur
// quelconque reste acceptée tant que la signature est valide.
nt_check('T5 - verify ignore $algo (état figé)',
    $sodium->verify('message a signer', $signature, $keys['public'], 'algo.faux') === true);

nt_finish();
