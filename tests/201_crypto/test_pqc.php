<?php
declare(strict_types=1);

/*
 * Test du backend PQC (ML-DSA, SLH-DSA) - lib_nebule/206_crypto_pqc.php.
 *
 * Le backend PQC sonde deux drivers :
 *   - 'func' : fonctions PHP au style de l'API sodium (table
 *     PROBE_ALGORITHMS, sonde function_exists) ;
 *   - 'cli' : binaire openssl >= 3.5 (table CLI_ALGORITHMS, sonde
 *     'openssl version' puis 'openssl list -signature-algorithms').
 * Le driver func est préféré, le driver cli ne complète que les manques.
 * Sur un hôte sans capacité PQC, l'initialisation lève une exception : la
 * façade la journalise et le registre reste inchangé. Le test s'adapte à
 * l'hôte : les tests de bout en bout ne s'exécutent que si l'algo est
 * disponible.
 *
 * Le format des clés privées 'pqc1.<algo>.<mode>.<matériau>' est vérifié
 * par réflexion : c'est lui qui porte l'algo asymétrique, indispensable au
 * routage des clés PQC par la façade. Les modes pem/pemenc (driver cli)
 * portent un PEM en base64, les modes raw/wrapped (driver func) de
 * l'hexadécimal. Les clés publiques sont encapsulées en mode 'pub' :
 * base64 d'un PEM (driver cli) ou hexa de la clé brute (driver func).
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

/**
 * Calcule la disponibilité PQC attendue de l'hôte, indépendamment de la
 * classe : algo => 'func' ou 'cli', selon le même sondage que la classe.
 */
function nt_expected_pqc_algorithms(): array
{
    $expected = array();
    foreach (CryptoPqc::PROBE_ALGORITHMS as $algo => $functions) {
        $present = true;
        foreach ($functions as $function) {
            if (!function_exists($function)) {
                $present = false;
                break;
            }
        }
        if ($present) {
            $expected[$algo] = 'func';
        }
    }
    $cliVersion = '';
    $cliList = '';
    if (function_exists('proc_open')) {
        $versionOutput = (string)@shell_exec('openssl version 2>/dev/null');
        if (preg_match('/(\d+\.\d+\.\d+)/', $versionOutput, $m) === 1) {
            $cliVersion = $m[1];
        }
        if ($cliVersion !== '' && version_compare($cliVersion, CryptoPqc::CLI_MIN_VERSION) >= 0) {
            $cliList = (string)@shell_exec('openssl list -signature-algorithms 2>/dev/null');
        }
    }
    if ($cliList !== '') {
        foreach (CryptoPqc::CLI_ALGORITHMS as $algo => $cliName) {
            if (!isset($expected[$algo]) && str_contains($cliList, $cliName)) {
                $expected[$algo] = 'cli';
            }
        }
    }
    return $expected;
}

// -------------------------------------------------------------------------------------------

// T1 - Le backend PQC est déclaré et n'est pas une façade.
nt_check('T1 - CryptoPqc implémente CryptoBackendInterface',
    in_array(CryptoBackendInterface::class, class_implements(CryptoPqc::class), true));
nt_check('T1 - CryptoPqc n\'implémente pas CryptoInterface',
    in_array(CryptoInterface::class, class_implements(CryptoPqc::class), true) === false);

// T2 - Les noms canoniques PQC sont compatibles des contraintes NID :
// chaque segment (séparé par des points) est alphanumérique, de 2 à 12
// caractères, comme les segments d'algo des NID de liens.
$pqcNames = array_merge(array_keys(CryptoPqc::PROBE_ALGORITHMS), array_keys(CryptoPqc::CLI_ALGORITHMS));
foreach (array_unique($pqcNames) as $algo) {
    nt_check("T2 - $algo est un nom canonique", preg_match('/^[a-z0-9]+(\.[a-z0-9]+)+$/', $algo) === 1);
    foreach (explode('.', $algo) as $segment) {
        nt_check("T2 - segment '$segment' de $algo est alnum",
            ctype_alnum($segment));
        nt_check("T2 - segment '$segment' de $algo a une taille NID valide",
            strlen($segment) >= 2 && strlen($segment) <= 12);
    }
}

// T3 - Le sondage reflète la réalité de l'hôte : les algorithmes déclarés
// au backend sont exactement ceux qu'un driver peut servir.
$expected = nt_expected_pqc_algorithms();
$instance = new CryptoPqc($nebuleInstance);
$init = new ReflectionMethod(CryptoPqc::class, '_initialisation');
$init->setAccessible(true);
$probed = array();
try {
    $init->invoke($instance);
    $probeProperty = new ReflectionProperty(CryptoPqc::class, '_probeAlgorithms');
    $probeProperty->setAccessible(true);
    foreach ($probeProperty->getValue($instance) as $algo => $probe) {
        $probed[$algo] = $probe['driver'];
    }
} catch (\RuntimeException $e) {
    // Aucune capacité PQC sur cet hôte.
}
nt_check('T3 - algos sondés = algos attendus', $probed === $expected);
if ($expected === array()) {
    nt_check('T3 - sans capacité PQC, l\'initialisation lève une exception', $probed === array());
}

// T4 - La façade intègre les algorithmes PQC disponibles et reste
// fonctionnelle dans tous les cas.
$registry = $crypto->getAlgorithmRegistry();
nt_check('T4 - la façade reste prête', $crypto->getReady());
nt_check('T4 - hash façade toujours fonctionnel',
    $crypto->hash('Bienvenue dans le projet nebule.', 'sha2.256')
        === '0b8dc4408e7ab1c81716ae978abe1f75d4bd3ea9a7b882b8da6afacdafc0e32b');
foreach ($expected as $algo => $driver) {
    nt_check("T4 - $algo présent au registre", isset($registry[$algo]));
    nt_check("T4 - $algo routé vers pqc", ($registry[$algo]['impl'] ?? '') === 'pqc');
    nt_check("T4 - $algo est de type asymétrique",
        ($registry[$algo]['type'] ?? '') === Crypto::TYPE_ASYMMETRIC);
    nt_check("T4 - checkValidAlgorithm $algo en asymétrique",
        $crypto->checkValidAlgorithm($algo, Crypto::TYPE_ASYMMETRIC));
}
nt_check('T4 - checkValidAlgorithm refuse mldsa.65 en hash',
    $crypto->checkValidAlgorithm('mldsa.65', Crypto::TYPE_HASH) === false);

// T5 - Le format des clés privées PQC porte l'algo asymétrique et le mode :
// 'pqc1.<algo>.<mode>.<matériau>'. Testé par réflexion, sans dépendre des
// capacités de l'hôte.
$probes = new ReflectionProperty(CryptoPqc::class, '_probeAlgorithms');
$probes->setAccessible(true);
$probes->setValue($instance, array(
    'mldsa.65' => array('driver' => 'func'),
    'slhdsa.sha2.128s' => array('driver' => 'cli'),
));
$parse = new ReflectionMethod(CryptoPqc::class, '_parsePrivateKey');
$parse->setAccessible(true);

// Modes pem et pemenc : matériau en base64 d'un PEM.
$pem = "-----BEGIN PRIVATE KEY-----\nMIIB\n-----END PRIVATE KEY-----\n";
$parsed = $parse->invoke($instance, 'pqc1.mldsa.65.pem.' . base64_encode($pem));
nt_check('T5 - clé privée pqc1.mldsa.65.pem analysée', $parsed !== false);
nt_check('T5 - l\'algo est porté par la clé', $parsed['algo'] === 'mldsa.65');
nt_check('T5 - le mode pem est porté par la clé', $parsed['mode'] === CryptoPqc::KEY_MODE_PEM);
nt_check('T5 - le matériau PEM est décodé', $parsed['material'] === $pem);

$parsed = $parse->invoke($instance, 'pqc1.mldsa.65.pemenc.' . base64_encode($pem));
nt_check('T5 - clé privée pqc1.mldsa.65.pemenc analysée',
    $parsed !== false && $parsed['mode'] === CryptoPqc::KEY_MODE_PEMENC);

// Modes raw et wrapped : matériau en hexadécimal.
$parsed = $parse->invoke($instance, 'pqc1.mldsa.65.raw.' . str_repeat('ab', 64));
nt_check('T5 - clé privée pqc1.mldsa.65.raw analysée',
    $parsed !== false && $parsed['mode'] === CryptoPqc::KEY_MODE_RAW);
nt_check('T5 - le secret est décodé en binaire', $parsed['material'] === hex2bin(str_repeat('ab', 64)));

$parsed = $parse->invoke($instance, 'pqc1.mldsa.65.wrapped.' . str_repeat('cd', 64));
nt_check('T5 - clé privée pqc1.mldsa.65.wrapped analysée',
    $parsed !== false && $parsed['mode'] === CryptoPqc::KEY_MODE_WRAPPED);

// Algo à plusieurs points : le matériau et le mode se prennent depuis la fin.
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
nt_check('T5 - clé avec PEM non base64 rejetée',
    $parse->invoke($instance, 'pqc1.mldsa.65.pem.!!not-base64!!') === false);
nt_check('T5 - clé tronquée rejetée', $parse->invoke($instance, 'pqc1.mldsa.65') === false);

// Clés publiques 'pqc1.<algo>.pub.<matériau>' : base64 d'un PEM (driver cli)
// ou hexa de la clé brute (driver func). Le mode 'pub' distingue publique
// et privée dans le marqueur 'pqc1.'.
$parsePub = new ReflectionMethod(CryptoPqc::class, '_parsePublicKey');
$parsePub->setAccessible(true);

$pubPem = "-----BEGIN PUBLIC KEY-----\nMIIB\n-----END PUBLIC KEY-----\n";
$parsed = $parsePub->invoke($instance, 'pqc1.mldsa.65.pub.' . base64_encode($pubPem));
nt_check('T5 - clé publique pqc1.mldsa.65.pub analysée', $parsed !== false);
nt_check('T5 - l\'algo est porté par la clé publique', $parsed['algo'] === 'mldsa.65');
nt_check('T5 - le PEM public est décodé', $parsed['material'] === $pubPem);

$parsed = $parsePub->invoke($instance, 'pqc1.slhdsa.sha2.128s.pub.' . str_repeat('ab', 48));
nt_check('T5 - clé publique pqc1.slhdsa.sha2.128s.pub en hexa analysée',
    $parsed !== false
    && $parsed['algo'] === 'slhdsa.sha2.128s'
    && $parsed['material'] === hex2bin(str_repeat('ab', 48)));

nt_check('T5 - clé publique sans préfixe rejetée', $parsePub->invoke($instance, $pubPem) === false);
nt_check('T5 - clé publique avec mode privé rejetée',
    $parsePub->invoke($instance, 'pqc1.mldsa.65.raw.' . str_repeat('ab', 64)) === false);
nt_check('T5 - clé publique avec algo inconnu rejetée',
    $parsePub->invoke($instance, 'pqc1.mldsa.87.pub.' . base64_encode($pubPem)) === false);
nt_check('T5 - clé publique avec matériau non décodable rejetée',
    $parsePub->invoke($instance, 'pqc1.mldsa.65.pub.!!not-base64!!') === false);
nt_check('T5 - clé publique avec base64 sans PEM rejetée',
    $parsePub->invoke($instance, 'pqc1.mldsa.65.pub.' . base64_encode('pas un pem')) === false);

// T6 - Bout en bout via la façade, seulement si l'hôte peut servir l'algo.
if (isset($expected['mldsa.65'])) {
    $keys = $crypto->newAsymmetricKeys('motdepasse-test-0001', 'mldsa.65');
    nt_check('T6 - génération mldsa.65 retourne une paire de clés',
        isset($keys['private']) && isset($keys['public']) && $keys['private'] !== '' && $keys['public'] !== '');
    if (isset($keys['private'])) {
        nt_check('T6 - clé privée au format pqc1.mldsa.65.<mode>.<matériau>',
            str_starts_with($keys['private'], 'pqc1.mldsa.65.'));
        nt_check('T6 - clé publique au format pqc1.mldsa.65.pub.<base64 PEM>',
            str_starts_with($keys['public'], 'pqc1.mldsa.65.pub.')
            && str_starts_with(base64_decode(substr($keys['public'], strlen('pqc1.mldsa.65.pub.')), true),
                '-----BEGIN PUBLIC KEY-----'));

        $sign = $crypto->sign('donnee a signer', $keys['private'], 'motdepasse-test-0001', 'sha2.256');
        nt_check('T6 - signature mldsa.65 produite', $sign !== '' && $sign !== '0' && ctype_xdigit($sign));
        nt_check('T6 - signature mldsa.65 vérifiée',
            $crypto->verify('donnee a signer', $sign, $keys['public'], 'sha2.256'));
        nt_check('T6 - signature mldsa.65 rejetée sur message modifié',
            $crypto->verify('donnee modifiee', $sign, $keys['public'], 'sha2.256') === false);

        nt_check('T6 - mot de passe de clé privée correct accepté',
            $crypto->checkPrivateKeyPassword($keys['private'], 'motdepasse-test-0001'));
        nt_check('T6 - mot de passe de clé privée erroné refusé',
            $crypto->checkPrivateKeyPassword($keys['private'], 'mauvais-mot-de-passe') === false);

        // Changement de mot de passe : chiffré -> clair -> re-chiffré.
        $clear = $crypto->changePrivateKeyPassword($keys['private'], 'motdepasse-test-0001', '');
        nt_check('T6 - déchiffrement de la clé privée (mode clair)',
            $clear !== '' && $clear !== '0' && str_starts_with($clear, 'pqc1.mldsa.65.pem.'));
        if ($clear !== '' && $clear !== '0') {
            $signClear = $crypto->sign('donnee a signer', $clear, '', 'sha2.256');
            nt_check('T6 - signature avec clé en clair vérifiée',
                $crypto->verify('donnee a signer', $signClear, $keys['public'], 'sha2.256'));
            $reenc = $crypto->changePrivateKeyPassword($clear, '', 'motdepasse-test-0002');
            nt_check('T6 - re-chiffrement de la clé privée', $reenc !== '' && $reenc !== '0');
            if ($reenc !== '' && $reenc !== '0') {
                nt_check('T6 - nouveau mot de passe accepté',
                    $crypto->checkPrivateKeyPassword($reenc, 'motdepasse-test-0002'));
                $signReenc = $crypto->sign('donnee a signer', $reenc, 'motdepasse-test-0002', 'sha2.256');
                nt_check('T6 - signature avec clé re-chiffrée vérifiée',
                    $crypto->verify('donnee a signer', $signReenc, $keys['public'], 'sha2.256'));
            }
        }
    }
} else {
    nt_check('T6 - mldsa.65 absent de cet hôte : tests E2E sautés', true);
}

// T7 - Bout en bout SLH-DSA, seulement si l'hôte peut servir l'algo.
if (isset($expected['slhdsa.sha2.128s'])) {
    $keys = $crypto->newAsymmetricKeys('motdepasse-slh-0001', 'slhdsa.sha2.128s');
    nt_check('T7 - génération slhdsa.sha2.128s retourne une paire de clés',
        isset($keys['private']) && $keys['private'] !== '' && $keys['public'] !== '');
    if (isset($keys['private']) && $keys['private'] !== '') {
        nt_check('T7 - clé privée au format pqc1.slhdsa.sha2.128s.<mode>.<matériau>',
            str_starts_with($keys['private'], 'pqc1.slhdsa.sha2.128s.'));
        nt_check('T7 - clé publique au format pqc1.slhdsa.sha2.128s.pub.<base64 PEM>',
            str_starts_with($keys['public'], 'pqc1.slhdsa.sha2.128s.pub.'));
        $sign = $crypto->sign('donnee a signer', $keys['private'], 'motdepasse-slh-0001', 'sha2.256');
        nt_check('T7 - signature slhdsa.sha2.128s vérifiée',
            $crypto->verify('donnee a signer', $sign, $keys['public'], 'sha2.256'));
    }
} else {
    nt_check('T7 - slhdsa.sha2.128s absent de cet hôte : tests E2E sautés', true);
}

// T8 - Bout en bout SLH-DSA-SHA2-192s, l'algo cible de vérification
// puppetmaster : signature de 16224 octets (32448 hexa), sous les plafonds
// des liens.
if (isset($expected['slhdsa.sha2.192s'])) {
    $keys = $crypto->newAsymmetricKeys('motdepasse-slh-192s', 'slhdsa.sha2.192s');
    nt_check('T8 - génération slhdsa.sha2.192s retourne une paire de clés',
        isset($keys['private']) && $keys['private'] !== '' && $keys['public'] !== '');
    if (isset($keys['private']) && $keys['private'] !== '') {
        nt_check('T8 - clé publique au format pqc1.slhdsa.sha2.192s.pub.<base64 PEM>',
            str_starts_with($keys['public'], 'pqc1.slhdsa.sha2.192s.pub.'));
        $sign = $crypto->sign('donnee a signer', $keys['private'], 'motdepasse-slh-192s', 'sha2.256');
        nt_check('T8 - signature slhdsa.sha2.192s en 32448 hexa',
            strlen($sign) === 32448 && ctype_xdigit($sign));
        nt_check('T8 - signature sous le plafond des liens',
            strlen($sign) <= \Nebule\Library\blocLink::LINK_MAX_RS_SIZE);
        nt_check('T8 - signature slhdsa.sha2.192s vérifiée',
            $crypto->verify('donnee a signer', $sign, $keys['public'], 'sha2.256'));
        nt_check('T8 - signature rejetée sur donnée modifiée',
            $crypto->verify('donnee modifiee', $sign, $keys['public'], 'sha2.256') === false);
    }
} else {
    nt_check('T8 - slhdsa.sha2.192s absent de cet hôte : tests E2E sautés', true);
}

nt_finish();
