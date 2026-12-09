<?php
declare(strict_types=1);

/*
 * Tests asymétriques RSA du backend OpenSSL - lib_nebule/202_crypto_openssl.php
 *
 * CryptoOpenssl s'appuie sur l'extension openssl native : génération et
 * vérification sont rapides, contrairement à l'implémentation logicielle.
 *
 * Points d'API constatés :
 *   - newAsymmetricKeys accepte l'algo completé ('rsa.1024') comme l'algo et
 *     la taille séparés ('rsa', 1024) ;
 *   - les clés sont au format PEM (privée en PEM chiffré, même sans mot de
 *     passe) ;
 *   - sign() utilise SHA-256 en dur : verify() ne valide qu'avec l'algo de
 *     hash 'sha2.256' (documenté en T5) ;
 *   - les clés privées sont chiffrées par mot de passe quand il est fourni.
 *
 * Exécution : php tests/202_crypto_openssl/test_asymmetric.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Crypto;
use Nebule\Library\CryptoOpenssl;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();
/** @var CryptoOpenssl $openssl */
$openssl = new CryptoOpenssl($nebuleInstance);
$openssl->setEnvironmentLibrary($nebuleInstance);

// -------------------------------------------------------------------------------------------

// T1 - La liste d'algorithmes asymétriques annoncés ne change pas en silence.
$list = $openssl->getAlgorithmList(Crypto::TYPE_ASYMMETRIC);
sort($list);
nt_check('T1 - algos asymétriques openssl annoncés',
    $list === array('dsa.2048', 'ec.256', 'ec.384', 'ec.521', 'rsa.1024', 'rsa.2048', 'rsa.4096'));

// T2 - Génération d'une paire RSA 2048 au format PEM.
$keys = $openssl->newAsymmetricKeys('', 'rsa', 2048);
nt_check('T2 - newAsymmetricKeys rend public et private',
    isset($keys['public']) && isset($keys['private']));
nt_check('T2 - clé privée au format PEM',
    str_starts_with(trim($keys['private']), '-----BEGIN'));
nt_check('T2 - clé publique au format PEM',
    str_contains($keys['public'], 'BEGIN PUBLIC KEY'));

// T3 - Aller-retour signature / vérification.
$signature = $openssl->sign('message a signer', $keys['private'], '');
nt_check('T3 - sign rend une signature hexadécimale RSA 2048 (512 cars)',
    strlen($signature) === 512 && ctype_xdigit($signature));
nt_check('T3 - verify accepte le message signé (sha2.256)',
    $openssl->verify('message a signer', $signature, $keys['public'], 'sha2.256') === true);
nt_check('T3 - verify rejette un message modifié',
    $openssl->verify('message modifie', $signature, $keys['public'], 'sha2.256') === false);
nt_check('T3 - verify rejette une signature tronquée',
    $openssl->verify('message a signer', substr($signature, 0, 510), $keys['public'], 'sha2.256') === false);
nt_check('T3 - verify rejette une clé publique invalide sans fatale',
    $openssl->verify('message a signer', $signature, 'INVALID', 'sha2.256') === false);

// T4 - Paire protégée par mot de passe.
$protected = $openssl->newAsymmetricKeys('mot de passe test', 'rsa', 2048);
$signatureProtected = $openssl->sign('data secrete', $protected['private'], 'mot de passe test');
nt_check('T4 - sign fonctionne avec le mot de passe correct',
    $signatureProtected !== '');
nt_check('T4 - verify fonctionne sur la paire protégée',
    $openssl->verify('data secrete', $signatureProtected, $protected['public'], 'sha2.256') === true);
nt_check('T4 - sign rend "" avec un mot de passe faux',
    $openssl->sign('data secrete', $protected['private'], 'faux mot de passe') === '');

// T5 - L'algo completé ('rsa.1024') est accepté : la taille est extraite de
// l'identifiant (correctif du piège 'rsa.1024.2048').
$keys1024 = $openssl->newAsymmetricKeys('', 'rsa.1024');
$signature1024 = $openssl->sign('message court', $keys1024['private'], '');
nt_check('T5 - newAsymmetricKeys accepte l\'algo completé rsa.1024',
    isset($keys1024['public']) && isset($keys1024['private']));
nt_check('T5 - aller-retour complet sur la paire rsa.1024',
    $openssl->verify('message court', $signature1024, $keys1024['public'], 'sha2.256') === true);

// T6 - Comportement figé : sign() hashe en SHA-256 en dur, donc verify()
// n'accepte que l'algo de hash 'sha2.256'. Les autres algos rendent faux.
// Si sign() devient paramétrable, cette section est à revoir.
nt_check('T6 - verify rend faux avec algo de hash sha2.512 (état figé)',
    $openssl->verify('message a signer', $signature, $keys['public'], 'sha2.512') === false);
nt_check('T6 - verify rend faux avec un algo de clé au lieu de hash (état figé)',
    $openssl->verify('message a signer', $signature, $keys['public'], 'rsa.2048') === false);

nt_finish();
