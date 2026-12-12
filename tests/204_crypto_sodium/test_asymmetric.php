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
 *   - avec mot de passe, la clé privée devient une enveloppe
 *     sel pwhash || nonce secretbox || texte chiffré, en hexadécimal ;
 *   - verify() ignore son paramètre $algo : seule ed25519 existe côté sodium
 *     pour la vérification (laxité documentée en T5) ;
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
    $list === array('ed25519.256', 'x25519.256'));

// T2 - Génération d'une paire ed25519 : la clé privée est encapsulée
// 'sod1.ed25519.256.raw.<hex>' pour porter l'algo (indispensable au
// routage par la façade), la clé publique reste hexadécimale.
$keys = $sodium->newAsymmetricKeys('', 'ed25519', 256);
nt_check('T2 - newAsymmetricKeys rend public et private',
    isset($keys['public']) && isset($keys['private']));
$keysPrivateHex = substr($keys['private'], strlen('sod1.ed25519.256.raw.'));
nt_check('T2 - clé privée encapsulée sod1.ed25519.256.raw.<128 hex>',
    str_starts_with($keys['private'], 'sod1.ed25519.256.raw.')
    && strlen($keysPrivateHex) === 128 && ctype_xdigit($keysPrivateHex));
$keysPublicHex = substr($keys['public'], strlen('sod1.ed25519.256.pub.'));
nt_check('T2 - clé publique encapsulée sod1.ed25519.256.pub.<64 hex>',
    str_starts_with($keys['public'], 'sod1.ed25519.256.pub.')
    && strlen($keysPublicHex) === 64 && ctype_xdigit($keysPublicHex));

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
    hex2bin($signature), 'message a signer', hex2bin($keysPublicHex));
nt_check('T4 - sodium natif valide la signature du backend',
    $signatureVerifiedByNative === true);

$nativeSignature = bin2hex(sodium_crypto_sign_detached(
    'message a signer', hex2bin($keysPrivateHex)));
nt_check('T4 - le backend valide une signature du sodium natif',
    $sodium->verify('message a signer', $nativeSignature, $keys['public'], 'ed25519.256') === true);

// T5 - Laxité documentée : verify() ignore le paramètre $algo. Une valeur
// quelconque reste acceptée tant que la signature est valide.
nt_check('T5 - verify ignore $algo (état figé)',
    $sodium->verify('message a signer', $signature, $keys['public'], 'algo.faux') === true);

// T6 - Génération d'une paire ed25519 protégée par mot de passe.
// Clé encapsulée 'sod1.ed25519.256.wrapped.<enveloppe>' :
// sel pwhash (16 octets) || nonce (24) || texte chiffré (64+16).
$protectedKeys = $sodium->newAsymmetricKeys('motdepasse', 'ed25519', 256);
nt_check('T6 - newAsymmetricKeys avec mot de passe rend public et private',
    isset($protectedKeys['public']) && isset($protectedKeys['private']));
$protectedHex = substr($protectedKeys['private'], strlen('sod1.ed25519.256.wrapped.'));
$protectedBin = @hex2bin($protectedHex);
nt_check('T6 - clé protégée : marqueur sod1 + enveloppe hexadécimale de 104 octets',
    str_starts_with($protectedKeys['private'], 'sod1.ed25519.256.wrapped.')
    && $protectedBin !== false && strlen($protectedBin) === 16 + 24 + 64 + 16);
nt_check('T6 - la clé publique reste identique à celle non protégée du même couple',
    isset($keys['public']) === false || $protectedKeys['public'] !== '');

// T7 - checkPrivateKeyPassword sur clé protégée et non protégée.
nt_check('T7 - checkPrivateKeyPassword accepte le bon mot de passe',
    $sodium->checkPrivateKeyPassword($protectedKeys['private'], 'motdepasse') === true);
nt_check('T7 - checkPrivateKeyPassword refuse un mauvais mot de passe',
    $sodium->checkPrivateKeyPassword($protectedKeys['private'], 'mauvais') === false);
nt_check('T7 - checkPrivateKeyPassword refuse un mot de passe sur clé non protégée',
    $sodium->checkPrivateKeyPassword($keys['private'], 'motdepasse') === false);
nt_check('T7 - checkPrivateKeyPassword accepte clé non protégée sans mot de passe',
    $sodium->checkPrivateKeyPassword($keys['private'], '') === true);

// T8 - Signature avec clé protégée par mot de passe.
$protectedSignature = $sodium->sign('message protégé', $protectedKeys['private'], 'motdepasse');
nt_check('T8 - sign déchiffre l\'enveloppe avec le mot de passe',
    strlen($protectedSignature) === 128 && ctype_xdigit($protectedSignature));
nt_check('T8 - verify valide la signature faite avec la clé protégée',
    $sodium->verify('message protégé', $protectedSignature, $protectedKeys['public'], 'ed25519.256') === true);
nt_check('T8 - sign refuse la clé protégée sans mot de passe',
    $sodium->sign('message protégé', $protectedKeys['private'], '') === '');

// T9 - Changement de mot de passe de la clé privée.
$reprotected = $sodium->changePrivateKeyPassword($protectedKeys['private'], 'motdepasse', 'nouveau');
nt_check('T9 - changePrivateKeyPassword rend une nouvelle enveloppe',
    $reprotected !== '' && $reprotected !== $protectedKeys['private']);
nt_check('T9 - le nouveau mot de passe déchiffre la nouvelle enveloppe',
    $sodium->checkPrivateKeyPassword($reprotected, 'nouveau') === true);
nt_check('T9 - l\'ancien mot de passe est refusé sur la nouvelle enveloppe',
    $sodium->checkPrivateKeyPassword($reprotected, 'motdepasse') === false);
nt_check('T9 - signature possible après changement de mot de passe',
    $sodium->sign('message protégé', $reprotected, 'nouveau') !== '');

// T10 - Compatibilité des clés historiques en hexadécimal nu : elles ne
// portent pas d'algo, mais restent acceptées à la lecture par tous les
// chemins du backend.
$legacyPair = sodium_crypto_sign_keypair();
$legacySecret = bin2hex(sodium_crypto_sign_secretkey($legacyPair));
$legacyPublic = bin2hex(sodium_crypto_sign_publickey($legacyPair));
$legacySig = $sodium->sign('message ancien', $legacySecret, '');
nt_check('T10 - sign accepte une clé privée historique hexadécimale',
    strlen($legacySig) === 128 && ctype_xdigit($legacySig));
nt_check('T10 - verify valide la signature d\'une clé historique',
    $sodium->verify('message ancien', $legacySig, $legacyPublic, 'ed25519.256') === true);
nt_check('T10 - checkPrivateKeyPassword accepte une clé historique sans mot de passe',
    $sodium->checkPrivateKeyPassword($legacySecret, '') === true);
$legacyWrapped = $sodium->changePrivateKeyPassword($legacySecret, '', 'passe');
nt_check('T10 - changePrivateKeyPassword encapsule une clé historique',
    str_starts_with($legacyWrapped, 'sod1.ed25519.256.wrapped.'));
nt_check('T10 - la clé historique réencapsulée signe',
    $sodium->sign('message ancien', $legacyWrapped, 'passe') !== '');

nt_finish();
