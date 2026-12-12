<?php
declare(strict_types=1);

/*
 * Test du dispatch asymétrique par type de clé - lib_nebule/201_crypto.php.
 *
 * Sémantique du champ RS des liens : il porte l'algorithme de hash utilisé à
 * la signature. L'algorithme asymétrique, lui, est déduit du type de la clé
 * présentée : les clés PEM relèvent d'openssl (RSA, EC), les clés
 * hexadécimales de sodium (ed25519 pour signer, x25519 pour chiffrer).
 *
 * Vérifie aussi l'isolement de la vérification historique de 202 derrière
 * l'option permitLegacySignVerify.
 *
 * Exécution : php tests/201_crypto/test_key_dispatch.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Crypto;
use Nebule\Library\CryptoSoftware;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();
/** @var Crypto $crypto */
$crypto = $nebuleInstance->getCryptoInstance();

// -------------------------------------------------------------------------------------------

// T1 - Clé PEM RSA : sign/verify via la façade, avec l'algo de hash du champ RS.
$rsaKeys = $crypto->newAsymmetricKeys('motdepasse', 'rsa', 2048);
nt_check('T1 - paire RSA PEM générée',
    isset($rsaKeys['public']) && str_starts_with($rsaKeys['public'], '-----BEGIN'));
$rsaHash = $crypto->hash('message a signer', 'sha2.256');
$rsaSign = $crypto->sign($rsaHash, $rsaKeys['private'], 'motdepasse', 'sha2.256');
nt_check('T1 - sign PEM avec sha2.256 rend une signature', $rsaSign !== '' && ctype_xdigit($rsaSign));
nt_check('T1 - verify PEM avec le même algo de hash',
    $crypto->verify($rsaHash, $rsaSign, $rsaKeys['public'], 'sha2.256') === true);
nt_check('T1 - verify PEM avec un autre algo de hash échoue',
    $crypto->verify($rsaHash, $rsaSign, $rsaKeys['public'], 'sha2.512') === false);
nt_check('T1 - sign sans algo explicite utilise celui de la configuration',
    $crypto->verify($rsaHash, $crypto->sign($rsaHash, $rsaKeys['private'], 'motdepasse'), $rsaKeys['public'], 'sha2.256') === true);

// T2 - Clé ed25519 encapsulée 'sod1.ed25519.256.pub.<hex>' : le routage
// suit sodium, sign et verify appariés.
$edKeys = $crypto->newAsymmetricKeys('', 'ed25519', 256);
nt_check('T2 - paire ed25519 encapsulée générée',
    isset($edKeys['public']) && str_starts_with($edKeys['public'], 'sod1.ed25519.256.pub.'));
$edSign = $crypto->sign('message ed25519', $edKeys['private'], '', 'sha2.256');
nt_check('T2 - sign ed25519 via la façade rend 64 octets en hexa',
    strlen($edSign) === 128 && ctype_xdigit($edSign));
nt_check('T2 - verify ed25519 via la façade',
    $crypto->verify('message ed25519', $edSign, $edKeys['public'], 'sha2.256') === true);
nt_check('T2 - verify ed25519 refuse un message modifié',
    $crypto->verify('message ed25519 modifie', $edSign, $edKeys['public'], 'sha2.256') === false);

// T3 - Interopérabilité inter-libs : le backend software (secours) valide une
// signature ed25519 du backend sodium, format canonique RFC 8032. Le calcul
// de courbe en pur PHP est très lent : derrière NEBULE_TEST_SLOW, comme les
// tests lents de tests/203_crypto_software/test_ed25519.php.
if (getenv('NEBULE_TEST_SLOW') === '1') {
    $software = new CryptoSoftware($nebuleInstance);
    $software->setEnvironmentLibrary($nebuleInstance);
    // Le backend secours travaille sur le matériau canonique (hexa nu) :
    // l'encapsulation 'sod1.' est le format du backend sodium.
    $edPublicHex = substr($edKeys['public'], strlen('sod1.ed25519.256.pub.'));
    nt_check('T3 - CryptoSoftware valide la signature ed25519 de sodium',
        $software->verify('message ed25519', $edSign, $edPublicHex, 'sha2.256') === true);} else {
    echo "SKIP : T3 - tests lents ED25519Software non exécutés (NEBULE_TEST_SLOW=1 pour activer, durée en dizaines de minutes).\n";
}

// T4 - Chiffrement vers une clé : PEM vers openssl, hexadécimal vers sodium.
$xKeys = $crypto->newAsymmetricKeys('', 'x25519.256', 0);
nt_check('T4 - paire x25519 encapsulée générée',
    isset($xKeys['public']) && str_starts_with($xKeys['public'], 'sod1.x25519.256.pub.'));
$xCode = $crypto->encryptTo('cle de session', $xKeys['public']);
nt_check('T4 - encryptTo vers clé x25519 non vide', $xCode !== '');
nt_check('T4 - decryptTo avec clé x25519',
    $crypto->decryptTo($xCode, $xKeys['private'], '') === 'cle de session');

$rsaCode = $crypto->encryptTo('cle de session', $rsaKeys['public']);
nt_check('T4 - encryptTo vers clé RSA PEM non vide', $rsaCode !== '');
nt_check('T4 - decryptTo avec clé RSA PEM',
    $crypto->decryptTo($rsaCode, $rsaKeys['private'], 'motdepasse') === 'cle de session');

// T5 - Mots de passe de clés : le routage suit le type de clé.
nt_check('T5 - checkPrivateKeyPassword accepte le mot de passe PEM',
    $crypto->checkPrivateKeyPassword($rsaKeys['private'], 'motdepasse') === true);
nt_check('T5 - checkPrivateKeyPassword refuse un mauvais mot de passe PEM',
    $crypto->checkPrivateKeyPassword($rsaKeys['private'], 'mauvais') === false);
$wrappedEd = $crypto->newAsymmetricKeys('secret', 'ed25519', 256);
nt_check('T5 - checkPrivateKeyPassword accepte le mot de passe sodium',
    $crypto->checkPrivateKeyPassword($wrappedEd['private'], 'secret') === true);
nt_check('T5 - checkPrivateKeyPassword refuse un mauvais mot de passe sodium',
    $crypto->checkPrivateKeyPassword($wrappedEd['private'], 'mauvais') === false);

// T6 - Vérification historique isolée derrière permitLegacySignVerify.
// Une signature historique est faite par openssl_private_encrypt des données,
// avec une clé privée PEM non protégée comme l'ancien code le faisait.
$legacyKeys = $crypto->newAsymmetricKeys('', 'rsa', 2048);
$legacyData = 'donnees historiques';
openssl_private_encrypt($legacyData, $legacySignBin, $legacyKeys['private']);
$legacySign = bin2hex($legacySignBin);
nt_check('T6 - signature historique générée', $legacySign !== '');
nt_check('T6 - verify accepte la signature historique par défaut (option active)',
    $crypto->verify($legacyData, $legacySign, $legacyKeys['public'], 'sha2.256') === true);

$nebuleInstance->getConfigurationInstance()->setOptionCache('permitLegacySignVerify', 'false');
nt_check('T6 - verify refuse la signature historique quand l\'option est coupée',
    $crypto->verify($legacyData, $legacySign, $legacyKeys['public'], 'sha2.256') === false);
nt_check('T6 - verify standard fonctionne toujours option coupée',
    $crypto->verify($rsaHash, $rsaSign, $rsaKeys['public'], 'sha2.256') === true);

nt_finish();
