<?php
declare(strict_types=1);

/*
 * Test de la séparation des interfaces crypto - lib_nebule/200_crypto_interface.php.
 *
 * La façade Crypto (201) implémente CryptoInterface, qui étend
 * CryptoBackendInterface. Les backends (202 openssl, 203 software, 204 sodium)
 * n'implémentent que CryptoBackendInterface : ce sont des briques internes,
 * sans les méthodes de façade (getCryptoInstance, getCryptoInstanceName,
 * getReady). Le scan de la façade cherche donc des CryptoBackendInterface.
 *
 * Exécution : php tests/201_crypto/test_interfaces.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Crypto;
use Nebule\Library\CryptoBackendInterface;
use Nebule\Library\CryptoInterface;
use Nebule\Library\CryptoOpenssl;
use Nebule\Library\CryptoPqc;
use Nebule\Library\CryptoSoftware;
use Nebule\Library\CryptoSodium;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();
/** @var Crypto $crypto */
$crypto = $nebuleInstance->getCryptoInstance();

// -------------------------------------------------------------------------------------------

// T1 - L'interface de façade étend l'interface de backend.
nt_check('T1 - CryptoInterface étend CryptoBackendInterface',
    is_subclass_of(CryptoInterface::class, CryptoBackendInterface::class));

// T2 - La façade implémente l'interface de façade complète.
nt_check('T2 - Crypto implémente CryptoInterface',
    in_array(CryptoInterface::class, class_implements(Crypto::class), true));

// T3 - Les backends implémentent l'interface de backend.
// Pqc n'est pas instancié sans capacité PQC sur l'hôte, mais la classe
// reste déclarée et son contrat vérifiable.
foreach (array(CryptoOpenssl::class, CryptoSoftware::class, CryptoSodium::class, CryptoPqc::class) as $class) {
    nt_check("T3 - $class implémente CryptoBackendInterface",
        in_array(CryptoBackendInterface::class, class_implements($class), true));
}

// T4 - Les backends ne sont pas des façades : pas de CryptoInterface.
foreach (array(CryptoOpenssl::class, CryptoSoftware::class, CryptoSodium::class, CryptoPqc::class) as $class) {
    nt_check("T4 - $class n'implémente pas CryptoInterface",
        in_array(CryptoInterface::class, class_implements($class), true) === false);
}

// T5 - Les backends n'exposent plus les méthodes de façade.
foreach (array(CryptoOpenssl::class, CryptoSoftware::class, CryptoSodium::class, CryptoPqc::class) as $class) {
    nt_check("T5 - $class n'a pas getCryptoInstance",
        method_exists($class, 'getCryptoInstance') === false);
    nt_check("T5 - $class n'a pas getCryptoInstanceName",
        method_exists($class, 'getCryptoInstanceName') === false);
}

// T6 - Les backends exposent bien le contrat de backend.
foreach (array(CryptoOpenssl::class, CryptoSoftware::class, CryptoSodium::class, CryptoPqc::class) as $class) {
    foreach (array('checkFunction', 'checkValidAlgorithm', 'getAlgorithmList',
                   'getRandom', 'getEntropy', 'hash', 'encrypt', 'decrypt',
                   'sign', 'verify', 'encryptTo', 'decryptTo',
                   'newAsymmetricKeys', 'checkPrivateKeyPassword',
                   'changePrivateKeyPassword') as $method) {
        nt_check("T6 - $class a $method", method_exists($class, $method));
    }
}

// T7 - Le scan de la façade a bien enregistré les trois backends.
$registry = $crypto->getAlgorithmRegistry();
$impls = array();
foreach ($registry as $algo) {
    $impls[$algo['impl']] = true;
}
foreach (array('openssl', 'sodium', 'software') as $impl) {
    nt_check("T7 - registre construit avec le backend $impl", isset($impls[$impl]));
}

nt_finish();
