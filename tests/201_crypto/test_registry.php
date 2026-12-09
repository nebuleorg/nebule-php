<?php
declare(strict_types=1);

/*
 * Test du registre d'algorithmes de la façade Crypto - lib_nebule/201_crypto.php.
 *
 * Le registre est construit au chargement de la façade à partir des capacités
 * déclarées par les backends (202 openssl, 203 software, 204 sodium) et
 * d'auto-tests peu coûteux (hash, symétrique). Chaque algorithme y est associé
 * à la lib retenue pour le routage :
 *   - priorités statiques : sodium > openssl > software ;
 *   - software est une lib de secours, choisie seulement si aucune autre lib
 *     ne supporte l'algorithme ;
 *   - hash et symétrique échouant leur auto-test sont écartés si une autre
 *     lib les réussit.
 *
 * L'option de configuration cryptoLibrary n'existe plus : le routage est
 * entièrement automatique.
 *
 * Exécution : php tests/201_crypto/test_registry.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Crypto;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();
/** @var Crypto $crypto */
$crypto = $nebuleInstance->getCryptoInstance();

$registry = $crypto->getAlgorithmRegistry();

// -------------------------------------------------------------------------------------------

// T1 - Le registre contient les algorithmes des trois backends.
nt_check('T1 - registre non vide', $registry !== array());
foreach (array('sha1.128', 'sha2.256', 'sha3.256', 'blake2b.256', 'aes.256.ctr',
               'xsalsa20.poly1305', 'xor.simple', 'rsa.2048', 'ed25519') as $algo) {
    nt_check("T1 - registre contient $algo", isset($registry[$algo]));
}

// T2 - Routage par priorité : sodium en tête quand il supporte l'algo.
nt_check('T2 - sha2.256 routé vers sodium', $registry['sha2.256']['impl'] === 'sodium');
nt_check('T2 - sha3.256 routé vers sodium', $registry['sha3.256']['impl'] === 'sodium');
nt_check('T2 - xsalsa20.poly1305 routé vers sodium', $registry['xsalsa20.poly1305']['impl'] === 'sodium');
nt_check('T2 - ed25519 routé vers sodium', $registry['ed25519']['impl'] === 'sodium');

// T3 - Routage vers openssl pour les algos que sodium ne supporte pas.
nt_check('T3 - sha1.128 routé vers openssl', $registry['sha1.128']['impl'] === 'openssl');
nt_check('T3 - aes.256.ctr routé vers openssl', $registry['aes.256.ctr']['impl'] === 'openssl');
nt_check('T3 - rsa.2048 routé vers openssl', $registry['rsa.2048']['impl'] === 'openssl');

// T4 - La lib de secours software n'est choisie que sans alternative.
nt_check('T4 - xor.simple routé vers software (seule lib)', $registry['xor.simple']['impl'] === 'software');
nt_check('T4 - rsa.2048 ne passe pas par le secours software',
    $registry['rsa.2048']['impl'] !== 'software');

// T5 - Les types d'algorithmes sont connus du registre.
nt_check('T5 - sha2.256 est de type hash', $registry['sha2.256']['type'] === Crypto::TYPE_HASH);
nt_check('T5 - aes.256.ctr est de type symétrique', $registry['aes.256.ctr']['type'] === Crypto::TYPE_SYMMETRIC);
nt_check('T5 - rsa.2048 est de type asymétrique', $registry['rsa.2048']['type'] === Crypto::TYPE_ASYMMETRIC);

// T6 - checkValidAlgorithm agrège toutes les libs, avec contrôle de type.
nt_check('T6 - checkValidAlgorithm sha3.256 en hash', $crypto->checkValidAlgorithm('sha3.256', Crypto::TYPE_HASH));
nt_check('T6 - checkValidAlgorithm blake2b.256 en hash', $crypto->checkValidAlgorithm('blake2b.256', Crypto::TYPE_HASH));
nt_check('T6 - checkValidAlgorithm xsalsa20.poly1305 en symétrique',
    $crypto->checkValidAlgorithm('xsalsa20.poly1305', Crypto::TYPE_SYMMETRIC));
nt_check('T6 - checkValidAlgorithm refuse un type erroné',
    $crypto->checkValidAlgorithm('rsa.2048', Crypto::TYPE_HASH) === false);
nt_check('T6 - checkValidAlgorithm refuse un algo inconnu',
    $crypto->checkValidAlgorithm('algo.inconnu', Crypto::TYPE_HASH) === false);

// T7 - getAlgorithmList agrège l'union des libs.
$hashList = $crypto->getAlgorithmList(Crypto::TYPE_HASH);
foreach (array('sha1.128', 'sha2.256', 'sha2.512', 'sha3.256', 'blake2b.256') as $algo) {
    nt_check("T7 - union des hashs contient $algo", in_array($algo, $hashList, true));
}
nt_check('T7 - union des hashs ne contient pas les symétriques',
    in_array('aes.256.ctr', $hashList, true) === false);

// T8 - checkFunction utilise les auto-tests des libs.
nt_check('T8 - checkFunction sha2.256 en hash', $crypto->checkFunction('sha2.256', Crypto::TYPE_HASH));
nt_check('T8 - checkFunction aes.128.cbc en symétrique (clé à la bonne taille)',
    $crypto->checkFunction('aes.128.cbc', Crypto::TYPE_SYMMETRIC));
nt_check('T8 - checkFunction sha3.256 en hash (vecteurs réparés)',
    $crypto->checkFunction('sha3.256', Crypto::TYPE_HASH));
nt_check('T8 - checkFunction refuse un algo inconnu',
    $crypto->checkFunction('algo.inconnu', Crypto::TYPE_HASH) === false);

// T9 - Le dispatch rend les mêmes résultats que les backends de référence.
$testData = 'Bienvenue dans le projet nebule.';
nt_check('T9 - hash façade sha2.256',
    $crypto->hash($testData, 'sha2.256') === '0b8dc4408e7ab1c81716ae978abe1f75d4bd3ea9a7b882b8da6afacdafc0e32b');
nt_check('T9 - hash façade sans algo utilise l\'algo par défaut',
    $crypto->hash($testData) === '0b8dc4408e7ab1c81716ae978abe1f75d4bd3ea9a7b882b8da6afacdafc0e32b');
nt_check('T9 - hash façade des données vides',
    $crypto->hash('', 'sha2.256') === hash('sha256', ''));
nt_check('T9 - hash façade sha3.256',
    $crypto->hash($testData, 'sha3.256') === '4378ee77991c59a56f483190c8d7bb09b2b6b954c2ccb8e91485ecb498595383');
nt_check('T9 - hash façade d\'un algo inconnu rend vide',
    $crypto->hash($testData, 'algo.inconnu') === '');

// T10 - Aller-retour chiffrement symétrique via la façade.
$hexKey256 = str_repeat('0123456789abcdef', 4);
$code = $crypto->encrypt($testData, 'aes.256.ctr', $hexKey256, str_repeat('ab', 16));
nt_check('T10 - encrypt aes.256.ctr via façade non vide', $code !== '');
nt_check('T10 - decrypt aes.256.ctr via façade',
    $crypto->decrypt($code, 'aes.256.ctr', $hexKey256, str_repeat('ab', 16)) === $testData);

$sodiumKey = str_repeat('fedcba9876543210', 4);
$sodiumCode = $crypto->encrypt($testData, 'xsalsa20.poly1305', $sodiumKey);
nt_check('T10 - encrypt xsalsa20.poly1305 via façade non vide', $sodiumCode !== '');
nt_check('T10 - decrypt xsalsa20.poly1305 via façade',
    $crypto->decrypt($sodiumCode, 'xsalsa20.poly1305', $sodiumKey) === $testData);

// T11 - Génération et usage de clés asymétriques via la façade.
$keys = $crypto->newAsymmetricKeys('motdepasse', 'rsa', 2048);
nt_check('T11 - newAsymmetricKeys rsa.2048 rend une paire PEM',
    isset($keys['public']) && str_starts_with($keys['public'], '-----BEGIN'));
$hash = $crypto->hash($testData, 'sha2.256');
$sign = $crypto->sign($hash, $keys['private'], 'motdepasse');
nt_check('T11 - sign rend une signature hexadécimale', $sign !== '' && ctype_xdigit($sign));
nt_check('T11 - verify valide la signature',
    $crypto->verify($hash, $sign, $keys['public'], 'sha2.256') === true);
nt_check('T11 - verify refuse un message modifié',
    $crypto->verify($hash . 'x', $sign, $keys['public'], 'sha2.256') === false);

// T12 - Génération ed25519 routée vers sodium (priorité sur le secours software).
$edKeys = $crypto->newAsymmetricKeys('', 'ed25519', 256);
nt_check('T12 - newAsymmetricKeys ed25519 rend une clé publique hexadécimale de 32 octets',
    isset($edKeys['public']) && strlen($edKeys['public']) === 64 && ctype_xdigit($edKeys['public']));

// T13 - Aléa : le pseudo passe par software, le fort par les libs principales.
$pseudo = $crypto->getRandom(32, Crypto::RANDOM_PSEUDO);
$strong = $crypto->getRandom(32, Crypto::RANDOM_STRONG);
nt_check('T13 - getRandom pseudo rend 32 octets', strlen($pseudo) === 32);
nt_check('T13 - getRandom strong rend 32 octets', strlen($strong) === 32);
nt_check('T13 - getRandom refuse une taille nulle', $crypto->getRandom(0, Crypto::RANDOM_STRONG) === '');

nt_finish();
