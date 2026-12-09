<?php
declare(strict_types=1);

/*
 * Test du backend PQC (scaffold) - lib_nebule/206_crypto_pqc.php.
 *
 * Le backend PQC sonde les fonctions ML-DSA et SLH-DSA au style de l'API
 * sodium. Sur un hôte sans capacité PQC, son initialisation lève une
 * exception : la façade la journalise et le registre reste inchangé. Sur un
 * hôte qui expose les fonctions, les algorithmes apparaissent au registre
 * et sont routés vers 'pqc'. Le test s'adapte à l'hôte.
 *
 * Le format des clés privées 'pqc1.<algo>.<mode>.<hex>' est vérifié par
 * réflexion : c'est lui qui porte l'algo asymétrique, indispensable au
 * futur routage des clés PQC.
 *
 * Exécution : php tests/201_crypto/test_pqc.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Crypto;
use Nebule\Library\CryptoBackendInterface;
use Nebule\Library\CryptoInterface;
use Nebule\Library\CryptoPqc;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();
/** @var Crypto $crypto */
$crypto = $nebuleInstance->getCryptoInstance();

// -------------------------------------------------------------------------------------------

// T1 - Le backend PQC est déclaré et n'est pas une façade.
nt_check('T1 - CryptoPqc implémente CryptoBackendInterface',
    in_array(CryptoBackendInterface::class, class_implements(CryptoPqc::class), true));
nt_check('T1 - CryptoPqc n\'implémente pas CryptoInterface',
    in_array(CryptoInterface::class, class_implements(CryptoPqc::class), true) === false);

// T2 - Les noms canoniques PQC sont compatibles des contraintes NID :
// chaque segment (séparé par des points) est alphanumérique, de 2 à 12
// caractères, comme les segments d'algo des NID de liens.
foreach (array_keys(CryptoPqc::PROBE_ALGORITHMS) as $algo) {
    nt_check("T2 - $algo est un nom canonique", preg_match('/^[a-z0-9]+(\.[a-z0-9]+)+$/', $algo) === 1);
    foreach (explode('.', $algo) as $segment) {
        nt_check("T2 - segment '$segment' de $algo est alnum",
            ctype_alnum($segment));
        nt_check("T2 - segment '$segment' de $algo a une taille NID valide",
            strlen($segment) >= 2 && strlen($segment) <= 12);
    }
}

// T3 - Le sondage reflète la réalité de l'hôte : un algo est déclaré au
// backend si et seulement si toutes ses fonctions existent.
$pqcAlgos = array();
foreach (CryptoPqc::PROBE_ALGORITHMS as $algo => $functions) {
    $all = true;
    foreach ($functions as $function) {
        if (!function_exists($function)) {
            $all = false;
            break;
        }
    }
    if ($all) {
        $pqcAlgos[$algo] = true;
    }
}
$registry = $crypto->getAlgorithmRegistry();
foreach (array_keys(CryptoPqc::PROBE_ALGORITHMS) as $algo) {
    $expected = isset($pqcAlgos[$algo]);
    nt_check("T3 - registre contient $algo si et seulement que sondé",
        isset($registry[$algo]) === $expected);
}

// T4 - Sans capacité PQC, l'initialisation lève une exception et la façade
// reste fonctionnelle ; avec capacité, les algos PQC sont routés vers pqc.
$instance = new CryptoPqc($nebuleInstance);
$init = new ReflectionMethod(CryptoPqc::class, '_initialisation');
$init->setAccessible(true);
try {
    $init->invoke($instance);
    $initialized = true;
} catch (\RuntimeException $e) {
    $initialized = false;
}
nt_check('T4 - initialisation PQC cohérente avec le sondage',
    $initialized === ($pqcAlgos !== array()));
nt_check('T4 - la façade reste prête', $crypto->getReady());
nt_check('T4 - hash façade toujours fonctionnel',
    $crypto->hash('Bienvenue dans le projet nebule.', 'sha2.256')
        === '0b8dc4408e7ab1c81716ae978abe1f75d4bd3ea9a7b882b8da6afacdafc0e32b');
foreach ($pqcAlgos as $algo => $unused) {
    nt_check("T4 - $algo routé vers pqc", $registry[$algo]['impl'] === 'pqc');
    nt_check("T4 - $algo est de type asymétrique",
        $registry[$algo]['type'] === Crypto::TYPE_ASYMMETRIC);
    nt_check("T4 - checkValidAlgorithm $algo en asymétrique",
        $crypto->checkValidAlgorithm($algo, Crypto::TYPE_ASYMMETRIC));
}
nt_check('T4 - checkValidAlgorithm refuse mldsa.65 en hash',
    $crypto->checkValidAlgorithm('mldsa.65', Crypto::TYPE_HASH) === false);

// T5 - Le format des clés privées PQC porte l'algo asymétrique :
// 'pqc1.<algo>.<mode>.<hex>'. Testé par réflexion, sans dépendre des
// fonctions PQC de l'hôte.
$probes = new ReflectionProperty(CryptoPqc::class, '_probeAlgorithms');
$probes->setAccessible(true);
$probes->setValue($instance, array('mldsa.65' => CryptoPqc::PROBE_ALGORITHMS['mldsa.65']));
$parse = new ReflectionMethod(CryptoPqc::class, '_parsePrivateKey');
$parse->setAccessible(true);

$validRaw = 'pqc1.mldsa.65.raw.' . str_repeat('ab', 64);
$parsed = $parse->invoke($instance, $validRaw);
nt_check('T5 - clé privée pqc1.mldsa.65.raw analysée', $parsed !== false);
nt_check('T5 - l\'algo est porté par la clé', $parsed['algo'] === 'mldsa.65');
nt_check('T5 - le mode est porté par la clé', $parsed['mode'] === CryptoPqc::KEY_MODE_RAW);
nt_check('T5 - le secret est décodé en binaire', $parsed['bin'] === hex2bin(str_repeat('ab', 64)));

$validWrapped = 'pqc1.mldsa.65.wrapped.' . str_repeat('cd', 64);
$parsed = $parse->invoke($instance, $validWrapped);
nt_check('T5 - clé privée pqc1.mldsa.65.wrapped analysée',
    $parsed !== false && $parsed['mode'] === CryptoPqc::KEY_MODE_WRAPPED);

// Algo à plusieurs points : le secret et le mode se prennent depuis la fin.
$probes->setValue($instance, array('slhdsa.sha2.128s' => CryptoPqc::PROBE_ALGORITHMS['slhdsa.sha2.128s']));
$parsed = $parse->invoke($instance, 'pqc1.slhdsa.sha2.128s.raw.' . str_repeat('ef', 64));
nt_check('T5 - clé privée pqc1.slhdsa.sha2.128s.raw analysée',
    $parsed !== false && $parsed['algo'] === 'slhdsa.sha2.128s' && $parsed['mode'] === CryptoPqc::KEY_MODE_RAW);

nt_check('T5 - clé sans préfixe rejetée', $parse->invoke($instance, str_repeat('ab', 64)) === false);
nt_check('T5 - clé avec algo inconnu rejetée',
    $parse->invoke($instance, 'pqc1.mldsa.87.raw.' . str_repeat('ab', 64)) === false);
nt_check('T5 - clé avec mode inconnu rejetée',
    $parse->invoke($instance, 'pqc1.mldsa.65.bad.' . str_repeat('ab', 64)) === false);
nt_check('T5 - clé avec secret non hexa rejetée',
    $parse->invoke($instance, 'pqc1.mldsa.65.raw.zzzz') === false);
nt_check('T5 - clé tronquée rejetée', $parse->invoke($instance, 'pqc1.mldsa.65') === false);

nt_finish();
