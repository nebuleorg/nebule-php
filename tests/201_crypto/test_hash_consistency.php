<?php
declare(strict_types=1);

/*
 * Test de cohérence des fonctions de hash entre backends - lib_nebule/201+202+204.
 *
 * Portage de la partie hash de test_liboo_crypto_software.php.
 *
 * Vérifie que les trois implémentations de CryptoInterface (CryptoOpenssl,
 * CryptoSoftware, CryptoSodium) rendent des hashs identiques et conformes aux
 * valeurs attendues pour les algorithmes qu'elles annoncent.
 *
 * Exécution : php tests/201_crypto/test_hash_consistency.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Crypto;
use Nebule\Library\CryptoOpenssl;
use Nebule\Library\CryptoSodium;
use Nebule\Library\CryptoSoftware;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();

/** @var CryptoOpenssl $openssl */
$openssl = new CryptoOpenssl($nebuleInstance);
/** @var CryptoSoftware $software */
$software = new CryptoSoftware($nebuleInstance);
/** @var CryptoSodium $sodium */
$sodium = new CryptoSodium($nebuleInstance);

$backends = array(
    'openssl' => $openssl,
    'software' => $software,
    'sodium' => $sodium,
);

// -------------------------------------------------------------------------------------------

// Données et valeurs attendues : calculées une fois avec le hash natif de PHP.
$testData = 'Bienvenue dans le projet nebule.';
$expected = array(
    'sha1.128' => 'd689bc73bbf35e6547e6de4b0ea79a5fd3b83ffa',
    'sha2.224' => '8ee809ef3ec56e4e31273e2ee232697683d260db72d543ce6db4ab64',
    'sha2.256' => '0b8dc4408e7ab1c81716ae978abe1f75d4bd3ea9a7b882b8da6afacdafc0e32b',
    'sha2.384' => 'fef7e57afdbf243a756eae37fa7c556bc71050f555209d78b29d2e8feef56e62ed92da5e291669b6262170cd4f0dd0ba',
    'sha2.512' => 'b9d7b17462c0e2657171975ee0bd37e8dc0cab5d6ebc6496864af2e261f16d35c16642898ba0af5174ad80bada202032c641595be0fc56e4d35599add72f8079',
    // Algorithmes propres à sodium, valeurs du natif sha3-256 et sha3-512.
    'sha3.256' => '4378ee77991c59a56f483190c8d7bb09b2b6b954c2ccb8e91485ecb498595383',
    'sha3.512' => 'cdd57932fe42974537a02de6b9710ec45dd3ef3df0e6366fbb190c6034062068b04b3df5dcb350db26ba3146cf9ddfd3036e6987d61f6019beb5eed4a4ee01e2',
    // blake2b : valeurs de sodium_crypto_generichash (32 et 64 octets).
    'blake2b.256' => '8e8c84a91b21824fa7c6b78c5f3330a10d22bd6def42fd2701a6d403a27c65f5',
    'blake2b.512' => '2c637f4c01e44b87b39c7fdb4cc711de891a8228b60058a39d855bf517fcd9a99b3bec4fbd0903a57400049d3eb516d294ea1579270a339885f2f5f14f204306',
);

// Quels backends annoncent quels algorithmes (garde sur getAlgorithmList).
$announced = array(
    'openssl' => array('sha1.128', 'sha2.224', 'sha2.256', 'sha2.384', 'sha2.512'),
    'software' => array('sha1.128', 'sha2.224', 'sha2.256', 'sha2.384', 'sha2.512'),
    'sodium' => array('sha2.256', 'sha2.512', 'sha3.256', 'sha3.512', 'blake2b.256', 'blake2b.512'),
);

// -------------------------------------------------------------------------------------------

// T1 - Les listes d'algorithmes annoncées ne changent pas silencieusement.
foreach ($backends as $name => $backend) {
    $list = $backend->getAlgorithmList(Crypto::TYPE_HASH);
    sort($list);
    $wanted = $announced[$name];
    sort($wanted);
    nt_check("T1 - $name annonce les algorithmes attendus", $list === $wanted);
}

// T2 - Chaque backend rend la valeur attendue pour chaque algo qu'il annonce.
foreach ($announced as $name => $algos) {
    foreach ($algos as $algo) {
        if (!isset($expected[$algo]))
            continue; // blake2b : fatale connu, couvert en T3.
        nt_check("T2 - $name $algo = valeur attendue",
            $backends[$name]->hash($testData, $algo) === $expected[$algo]);
    }
}

// T3 - Robustesse sur algo non supporté : tous les backends rendent ''
// proprement (les fatales "addLog() on null" ont été corrigées en posant
// la métrologie dans Functions::__construct).
nt_check('T3 - software rend "" sur algo inconnu',
    $software->hash('abc', 'sha3.999') === '');
nt_check('T3 - openssl rend "" sur algo inconnu',
    $openssl->hash('abc', 'sha3.999') === '');
nt_check('T3 - sodium rend "" sur algo inconnu',
    $sodium->hash('abc', 'sha1.128') === '');

// blake2b.256/512 annoncés par sodium sont désormais réellement calculés :
// couverts par T2 via les valeurs attendues.

// T4 - Données vides : tous les backends hachent '' de la même façon quand
// l'algo est explicite. Le garde "données vides interdites" de software a été
// retiré pour aligner les trois backends (openssl hachait déjà les données vides).
$emptyHash256 = hash('sha256', '');
$emptyHash512 = hash('sha512', '');
nt_check('T4 - software hache les données vides',
    $software->hash('', 'sha2.256') === $emptyHash256);
nt_check('T4 - software hache les données vides avec algo',
    $software->hash('', 'sha2.512') === $emptyHash512);
nt_check('T4 - sodium hache les données vides',
    $sodium->hash('', 'sha2.256') === $emptyHash256);
nt_check('T4 - openssl hache les données vides',
    $openssl->hash('', 'sha2.256') === $emptyHash256);
nt_check('T4 - software rend sha2.256 par défaut',
    $software->hash('abc') === $software->hash('abc', 'sha2.256'));
nt_check('T4 - openssl rend "" sans algo (pas d\'algo par défaut local)',
    $openssl->hash('abc') === '');

nt_finish();
