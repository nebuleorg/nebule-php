<?php
declare(strict_types=1);

/*
 * Test du cycle de session de la façade Crypto - lib_nebule/201_crypto.php.
 *
 * La façade est sérialisée en session via SESSION_SAVED_VARS. Au réveil,
 * _initialisationSet reprend sa valeur par défaut (false) : _initialisation()
 * rejoue et reconstruit les instances et le registre d'algorithmes. C'est le
 * flux réel : nebule::__wakeup() repositionne l'environnement avant que
 * _initAllInstances() ne rappelle initialisation().
 *
 * Exécution : php tests/201_crypto/test_session_cycle.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Crypto;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();
/** @var Crypto $crypto */
$crypto = $nebuleInstance->getCryptoInstance();

// -------------------------------------------------------------------------------------------

// T1 - La façade sérialise sans erreur et se réveille.
$packed = serialize($crypto);
nt_check('T1 - sérialisation de la façade non vide', $packed !== '');
/** @var Crypto $restored */
$restored = unserialize($packed, array('allowed_classes' => true));
nt_check('T1 - réveil de la façade', $restored instanceof Crypto);

// T2 - Après réveil, l'environnement est reposé puis le registre reconstruit.
$restored->setEnvironmentLibrary($nebuleInstance);
$registry = $restored->getAlgorithmRegistry();
nt_check('T2 - registre reconstruit après réveil', count($registry) > 0);
nt_check('T2 - routage conservé sha2.256 -> sodium', $registry['sha2.256']['impl'] === 'sodium');
nt_check('T2 - routage conservé aes.256.ctr -> openssl', $registry['aes.256.ctr']['impl'] === 'openssl');

// T3 - Les opérations redonnent les mêmes résultats après le cycle.
$before = $crypto->hash('test de session', 'sha2.256');
$after = $restored->hash('test de session', 'sha2.256');
nt_check('T3 - hash identique avant/après cycle de session', $before !== '' && $before === $after);

$code = $restored->encrypt('donnee', 'aes.256.ctr', str_repeat('01', 32), str_repeat('ab', 16));
nt_check('T3 - encrypt via façade réveillée',
    $restored->decrypt($code, 'aes.256.ctr', str_repeat('01', 32), str_repeat('ab', 16)) === 'donnee');

$random = $restored->getRandom(16, Crypto::RANDOM_STRONG);
nt_check('T3 - aléa fort via façade réveillée', strlen($random) === 16);

nt_finish();
