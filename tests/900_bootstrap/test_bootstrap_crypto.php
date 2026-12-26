<?php
declare(strict_types=1);

/*
 * Tests des fonctions crypto du bootstrap.php.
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
 * Les fonctions crypto PQC (vérification seule, puppetmaster) sont extraites
 * par le même bornage : format 'pqc1.<algo>.<mode>.<matériau>' partagé avec
 * CryptoPqc, sondage du chemin de vérification (natif PHP ou CLI openssl)
 * par vecteur de test embarqué, puis contre-validation avec une clé et une
 * signature produites par la bibliothèque.
 *
 * Couverture :
 *   T1 - crypto_detectLibrary rend une bibliothèque présente ;
 *   T2 - génération ed25519 par la bibliothèque (le bootstrap ne génère
 *        plus de clés), avec et sans mot de passe ;
 *   T3 - signature et vérification côté bootstrap, rejet des altérations ;
 *   T4 - la bibliothèque valide le mot de passe de sa propre enveloppe ;
 *   T5 - la bibliothèque signe avec la clé du bootstrap, le bootstrap vérifie ;
 *   T6 - le bootstrap signe, la bibliothèque vérifie ;
 *   T7 - les constantes de plafonds PQC sont alignées sur la bibliothèque ;
 *   T8 - crypto_pqc_parseKey décode 'pqc1.<algo>.<mode>.<matériau>' ;
 *   T9 - crypto_pqc_detectVerifyPath sonde un chemin parmi
 *        'native', 'cli' ou '' ;
 *   T10 - le bootstrap vérifie une signature SLH-DSA-SHA2-192s produite par
 *        la bibliothèque avec la clé encapsulée 'pqc1.<algo>.pub.<...>'.
 *
 * Exécution : php tests/900_bootstrap/test_bootstrap_crypto.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\blocLink;
use Nebule\Library\CryptoPqc;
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
if (!function_exists('lib_incrementMetrology')) {
    function lib_incrementMetrology(string $counter): void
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
// Altère la signature en garantissant un changement : le premier
// caractère hexa est remplacé par un autre (le test historique mettait
// '0' et échouait une fois sur 16 quand la signature commençait déjà
// par '0').
$tampered = $signature;
$tampered[0] = ($tampered[0] === '0') ? '1' : '0';
nt_check('T3 - rejet d une signature altérée',
    crypto_sodium_verify($tampered, $data, $publicKey) === false);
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

// ---------------------------------------------------------------------------
// T8 - Parsing des clés PQC 'pqc1.<algo>.<mode>.<matériau>'
// ---------------------------------------------------------------------------

nt_check('T8 - préfixe et modes alignés sur la bibliothèque',
    LIB_CRYPTO_PQC_KEY_PREFIX === CryptoPqc::KEY_PREFIX
    && LIB_CRYPTO_PQC_KEY_MODE_PUB === CryptoPqc::KEY_MODE_PUB);
$parsedKey = crypto_pqc_parseKey('pqc1.slhdsa.sha2.192s.pub.' . base64_encode('un pem'));
nt_check('T8 - clé pqc1.slhdsa.sha2.192s.pub analysée',
    $parsedKey !== false
    && $parsedKey['algo'] === 'slhdsa.sha2.192s'
    && $parsedKey['mode'] === LIB_CRYPTO_PQC_KEY_MODE_PUB
    && $parsedKey['material'] === base64_encode('un pem'));
nt_check('T8 - clé sans préfixe rejetée',
    crypto_pqc_parseKey('sod1.ed25519.256.pub.abcd') === false);
nt_check('T8 - clé tronquée rejetée', crypto_pqc_parseKey('pqc1.mldsa.65') === false);
nt_check('T8 - clé au matériau vide rejetée',
    crypto_pqc_parseKey('pqc1.mldsa.65.pub.') === false);
nt_check('T8 - clé à 4 segments décalés rejetée au niveau du mode',
    crypto_pqc_parseKey('pqc1.mldsa.65.pub') !== false
    && crypto_pqc_parseKey('pqc1.mldsa.65.pub')['mode'] !== LIB_CRYPTO_PQC_KEY_MODE_PUB);

// ---------------------------------------------------------------------------
// T9 - Sondage du chemin de vérification PQC
// ---------------------------------------------------------------------------

nt_check('T9 - le vecteur de sonde est une clé publique SLH-DSA-SHA2-192s',
    str_starts_with(LIB_CRYPTO_PQC_PROBE_PUBLIC_KEY, '-----BEGIN PUBLIC KEY-----')
    && ctype_xdigit(LIB_CRYPTO_PQC_PROBE_SIGNATURE)
    && strlen(LIB_CRYPTO_PQC_PROBE_SIGNATURE) === 32448);
$path = crypto_pqc_detectVerifyPath();
nt_check('T9 - chemin de vérification PQC parmi native/cli/rien',
    in_array($path, array('native', 'cli', ''), true));
echo "      chemin PQC détecté : $path\n";

// ---------------------------------------------------------------------------
// T10 - Le bootstrap vérifie une signature SLH-DSA-SHA2-192s de la
// bibliothèque, avec la clé publique encapsulée pqc1.<algo>.pub.<...>.
// ---------------------------------------------------------------------------

/** @var \Nebule\Library\Crypto $cryptoLib */
$cryptoLib = $nebuleInstance->getCryptoInstance();
$registry = $cryptoLib->getAlgorithmRegistry();
if (isset($registry['slhdsa.sha2.192s']) && $registry['slhdsa.sha2.192s']['impl'] === 'pqc') {
    $keys = $cryptoLib->newAsymmetricKeys('motdepasse-pqc-192s', 'slhdsa.sha2.192s');
    nt_check('T10 - la bibliothèque génère une paire PQC encapsulée',
        isset($keys['private']) && isset($keys['public'])
        && str_starts_with($keys['public'], 'pqc1.slhdsa.sha2.192s.pub.'));
    if (isset($keys['private'])) {
        $dataPqc = 'donnees du lien a signer';
        $signPqc = $cryptoLib->sign($dataPqc, $keys['private'], 'motdepasse-pqc-192s', 'sha2.256');
        nt_check('T10 - signature SLH-DSA-SHA2-192s produite',
            ctype_xdigit($signPqc) && strlen($signPqc) === 32448);
        nt_check('T10 - le bootstrap vérifie la signature PQC de la bibliothèque',
            crypto_pqc_verify($signPqc, $dataPqc, $keys['public']) === true);
        nt_check('T10 - rejet d une donnée altérée',
            crypto_pqc_verify($signPqc, $dataPqc . 'x', $keys['public']) === false);
        nt_check('T10 - rejet d une clé publique en mode privé',
            crypto_pqc_verify($signPqc, $dataPqc, $keys['private']) === false);
        nt_check('T10 - rejet d un matériau public sans PEM',
            crypto_pqc_verify($signPqc, $dataPqc,
                'pqc1.slhdsa.sha2.192s.pub.' . base64_encode('pas un pem')) === false);
        if ($path !== '') {
            // Alteration garantie différente de l'original : le caractère de
            // tête remplacé n'est jamais identique (cf correctif T3).
            $signPqcAltered = ($signPqc[0] === '0' ? '1' : '0') . substr($signPqc, 1);
            nt_check('T10 - rejet d une signature altérée',
                crypto_pqc_verify($signPqcAltered, $dataPqc, $keys['public']) === false);
        } else {
            nt_check('T10 - sans chemin PQC, la signature est refusée',
                crypto_pqc_verify($signPqc, $dataPqc, $keys['public']) === false);
        }
    }
} else {
    nt_check('T10 - slhdsa.sha2.192s absent de cet hôte : tests E2E sautés', true);
}

nt_finish();
