<?php
declare(strict_types=1);

/*
 * Tests des fonctions crypto sodium du bootstrap.php.
 *
 * Le bootstrap ne peut pas être inclus tel quel dans un test : il exécute
 * main() et suppose un environnement serveur complet. Les fonctions crypto
 * sodium sont donc extraites de bootstrap.php par bornage de texte et évaluées
 * ici, avec les constantes LIB_CRYPTO_* et un log_add factice.
 *
 * L'interopérabilité avec la bibliothèque est contre-validée via
 * CryptoSodium : les clés sont générées par la bibliothèque, le bootstrap
 * doit savoir les dérouiller et signer/vérifier (format sod1 et enveloppe
 * wrapped identiques), et inversement pour les signatures.
 *
 * Couverture :
 *   T1 - crypto_detectLibrary rend une bibliothèque présente ;
 *   T2 - génération ed25519 par la bibliothèque (le bootstrap ne génère
 *        plus de clés), avec et sans mot de passe ;
 *   T3 - signature et vérification côté bootstrap, rejet des altérations ;
 *   T4 - la bibliothèque valide le mot de passe de sa propre enveloppe ;
 *   T5 - la bibliothèque signe avec la clé du bootstrap, le bootstrap vérifie ;
 *   T6 - le bootstrap signe, la bibliothèque vérifie ;
 *   T7 - les constantes de plafonds PQC sont alignées sur la bibliothèque.
 *
 * Exécution : php tests/900_bootstrap/test_bootstrap_crypto.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\blocLink;
use Nebule\Library\CryptoSodium;

// ---------------------------------------------------------------------------
// Extraction des fonctions crypto du bootstrap, sans exécuter main().
// ---------------------------------------------------------------------------

$bootstrap = file_get_contents(nt_repo_dir() . '/bootstrap.php');

$constStart = strpos($bootstrap, 'const LIB_NID_MIN_HASH_SIZE');
$constEnd = strpos($bootstrap, 'const LIB_FIRST_GENERATED_NAME_SIZE');
if ($constStart === false || $constEnd === false || $constEnd <= $constStart) {
    nt_abort('constantes crypto introuvables dans bootstrap.php');
}
eval(substr($bootstrap, $constStart, $constEnd - $constStart));

$fnStart = strpos($bootstrap, 'function crypto_detectLibrary');
$fnEnd = strpos($bootstrap, 'function crypto_asymmetricEncrypt');
if ($fnStart === false || $fnEnd === false || $fnEnd <= $fnStart) {
    nt_abort('fonctions crypto sodium introuvables dans bootstrap.php');
}
if (!function_exists('log_add')) {
    function log_add(string $message, string $level = '', string $function = '', string $id = ''): void
    {
    }
}
eval(substr($bootstrap, $fnStart, $fnEnd - $fnStart));

// L'instance nebule est créée avant toute sortie (session_start).
$nebuleInstance = nt_new_nebule();
$sodium = new CryptoSodium($nebuleInstance);
$sodium->setEnvironmentLibrary($nebuleInstance);

// ---------------------------------------------------------------------------
// T1 - Détection
// ---------------------------------------------------------------------------

$detected = crypto_detectLibrary();
nt_check('T1 - crypto_detectLibrary rend openssl ou sodium',
    in_array($detected, array(LIB_CRYPTO_LIBRARY_OPENSSL, LIB_CRYPTO_LIBRARY_SODIUM), true));
echo "      bibliothèque détectée : $detected\n";

// ---------------------------------------------------------------------------
// T2 - Génération ed25519 par la bibliothèque
// Le bootstrap ne génère plus de clés : la génération est déléguée à la
// bibliothèque. Les clés produites servent aux tests sign/verify du bootstrap.
// ---------------------------------------------------------------------------

$keys = $sodium->newAsymmetricKeys('motdepasse', 'ed25519', 256);
$publicKey = $keys['public'] ?? '';
$privateKey = $keys['private'] ?? '';
nt_check('T2 - la bibliothèque génère une paire ed25519 encapsulée',
    $publicKey !== '' && $privateKey !== '');
nt_check('T2 - clé publique encapsulée sod1.ed25519.256.pub.<64 hex>',
    str_starts_with($publicKey, 'sod1.ed25519.256.pub.')
    && strlen($publicKey) === strlen('sod1.ed25519.256.pub.') + 64
    && ctype_xdigit(substr($publicKey, -64)));
nt_check('T2 - clé privée encapsulée sod1.ed25519.256.wrapped.<hex>',
    str_starts_with($privateKey, 'sod1.ed25519.256.wrapped.')
    && strlen($privateKey) > strlen('sod1.ed25519.256.wrapped.'));

$keysRaw = $sodium->newAsymmetricKeys('', 'ed25519', 256);
$publicKeyRaw = $keysRaw['public'] ?? '';
$privateKeyRaw = $keysRaw['private'] ?? '';
nt_check('T2 - génération sans mot de passe en mode raw',
    $publicKeyRaw !== ''
    && str_starts_with($privateKeyRaw, 'sod1.ed25519.256.raw.'));

// ---------------------------------------------------------------------------
// T3 - Signature et vérification côté bootstrap
// ---------------------------------------------------------------------------

$data = 'donnees du lien a signer';
$signature = crypto_sodium_sign($data, $privateKey, 'motdepasse');
nt_check('T3 - signature ed25519 en 128 hex',
    strlen($signature) === 128 && ctype_xdigit($signature));
nt_check('T3 - vérification correcte',
    crypto_sodium_verify($signature, $data, $publicKey) === true);
nt_check('T3 - rejet d une donnée altérée',
    crypto_sodium_verify($signature, $data . 'x', $publicKey) === false);
nt_check('T3 - rejet d une signature altérée',
    crypto_sodium_verify('0' . substr($signature, 1), $data, $publicKey) === false);
nt_check('T3 - rejet d un mot de passe de débrouillage faux',
    crypto_sodium_sign($data, $privateKey, 'mauvais mot de passe') === '');
nt_check('T3 - rejet d une clé publique non sodium',
    crypto_sodium_verify($signature, $data, '-----BEGIN PUBLIC KEY-----') === false);

$signatureRaw = crypto_sodium_sign($data, $privateKeyRaw, '');
nt_check('T3 - signature en mode raw sans mot de passe',
    strlen($signatureRaw) === 128
    && crypto_sodium_verify($signatureRaw, $data, $publicKeyRaw) === true);

// ---------------------------------------------------------------------------
// T4 - La bibliothèque lit l enveloppe wrapped du bootstrap
// ---------------------------------------------------------------------------

nt_check('T4 - la bibliothèque valide le mot de passe de l enveloppe',
    $sodium->checkPrivateKeyPassword($privateKey, 'motdepasse') === true);
nt_check('T4 - la bibliothèque rejette un mauvais mot de passe',
    $sodium->checkPrivateKeyPassword($privateKey, 'mauvais mot de passe') === false);

// ---------------------------------------------------------------------------
// T5 - La bibliothèque signe avec la clé du bootstrap
// ---------------------------------------------------------------------------

$signatureLib = $sodium->sign($data, $privateKey, 'motdepasse');
nt_check('T5 - la bibliothèque signe avec la clé du bootstrap',
    is_string($signatureLib) && $signatureLib !== '');
nt_check('T5 - le bootstrap vérifie la signature de la bibliothèque',
    crypto_sodium_verify($signatureLib, $data, $publicKey) === true);

// ---------------------------------------------------------------------------
// T6 - Le bootstrap signe, la bibliothèque vérifie
// ---------------------------------------------------------------------------

nt_check('T6 - la bibliothèque vérifie la signature du bootstrap',
    $sodium->verify($data, $signature, $publicKey, 'sha2.256') === true);

// ---------------------------------------------------------------------------
// T7 - Plafonds PQC alignés sur la bibliothèque
// ---------------------------------------------------------------------------

nt_check('T7 - LIB_NID_MAX_SIG_SIZE aligné sur blocLink',
    defined('LIB_NID_MAX_SIG_SIZE')
    && LIB_NID_MAX_SIG_SIZE === blocLink::NID_MAX_SIG_SIZE);
nt_check('T7 - LIB_LINK_MAX_BS_SIZE aligné sur blocLink',
    defined('LIB_LINK_MAX_BS_SIZE')
    && LIB_LINK_MAX_BS_SIZE === blocLink::LINK_MAX_BS_SIZE);
nt_check('T7 - LIB_LINK_MAX_RS_SIZE aligné sur blocLink',
    defined('LIB_LINK_MAX_RS_SIZE')
    && LIB_LINK_MAX_RS_SIZE === blocLink::LINK_MAX_RS_SIZE);
nt_check('T7 - LIB_LINK_MAX_BL_SIZE aligné sur blocLink',
    defined('LIB_LINK_MAX_BL_SIZE')
    && LIB_LINK_MAX_BL_SIZE === blocLink::LINK_MAX_BL_SIZE);

nt_finish();
