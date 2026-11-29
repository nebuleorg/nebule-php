<?php
declare(strict_types=1);

/*
 * Tests de la classe ED25519Software - lib_nebule/203_crypto_software.php
 *
 * Constats d'analyse de code (à relire lors d'une future mise en conformité) :
 *   - la génération de clé depuis la graine suit RFC 8032 (clamp de
 *     SHA512(seed)[0:32], scalaire * point de base) : la clé publique doit
 *     correspondre à celle de sodium pour la même graine ;
 *   - la signature NE SUIT PAS RFC 8032 : le nonce est
 *     clamp(SHA512(prefix||message)[0:32]) au lieu de SHA512(prefix||message)
 *     entier mod L, et verify() hashe le message seul au lieu de R||A||M.
 *     Les signatures produites ne sont donc pas interopérables avec les
 *     implémentations conformes (sodium, libsodium, RFC 8032) ;
 *   - la clé privée non hexadécimale lève une Exception depuis la correction
 *     de robustesse du 2026-11-30 (auparavant un TypeError de substr()).
 *
 * Performance : l'arithmétique de grands nombres est faite en chaînes
 * décimales pures PHP, sans GMP ni BCMath. Une génération de clé dépasse
 * 40 minutes de calcul sur la machine de développement. Les tests
 * impliquant le calcul de courbe sont donc derrière la variable
 * d'environnement NEBULE_TEST_SLOW :
 *
 *     NEBULE_TEST_SLOW=1 tests/run-tests.sh ed25519
 *
 * Exécution rapide par défaut : php tests/203_crypto_software/test_ed25519.php
 * Les tests rapides vérifient les gardes d'entrée, sans calcul de courbe.
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\ED25519Software;

$ed = new ED25519Software();

// -------------------------------------------------------------------------------------------
// Tests rapides : gardes d'entrée, aucun calcul de courbe.

// T1 - La graine doit faire 64 caractères hexadécimaux.
$crashed = 0;
try {
    $ed->generateKeyPairFromSeed('ab');
} catch (\Exception $e) {
    $crashed++;
}
nt_check('T1 - graine trop courte rejetée', $crashed === 1);

$crashed = 0;
try {
    $ed->generateKeyPairFromSeed(str_repeat('a', 65));
} catch (\Exception $e) {
    $crashed++;
}
nt_check('T1 - graine trop longue rejetée', $crashed === 1);

$crashed = 0;
try {
    $ed->generateKeyPairFromSeed(str_repeat('z', 64));
} catch (\Exception $e) {
    $crashed++;
}
nt_check('T1 - graine non hexadécimale rejetée', $crashed === 1);

// T2 - La clé privée doit faire 128 caractères hexadécimaux.
$crashed = 0;
try {
    $ed->sign('message', 'ab', '');
} catch (\Exception $e) {
    $crashed++;
}
nt_check('T2 - clé privée trop courte rejetée', $crashed === 1);

// T2 - La clé privée doit être en hexadécimal valide.
$crashed = 0;
try {
    $ed->sign('message', str_repeat('z', 128), '');
} catch (\Exception $e) {
    $crashed++;
}
nt_check('T2 - clé privée non hexadécimale rejetée par Exception', $crashed === 1);

// T3 - Signature et clé publique doivent avoir des tailles valides.
$crashed = 0;
try {
    $ed->verify('message', 'ab', str_repeat('a', 64));
} catch (\Exception $e) {
    $crashed++;
}
nt_check('T3 - signature trop courte rejetée', $crashed === 1);

$crashed = 0;
try {
    $ed->verify('message', str_repeat('a', 128), 'ab');
} catch (\Exception $e) {
    $crashed++;
}
nt_check('T3 - clé publique trop courte rejetée', $crashed === 1);

// -------------------------------------------------------------------------------------------
// Tests lents : calculs de courbe, derrière NEBULE_TEST_SLOW=1.

if (getenv('NEBULE_TEST_SLOW') !== '1') {
    echo "SKIP : tests lents ED25519Software non exécutés"
        . " (NEBULE_TEST_SLOW=1 pour activer, durée en dizaines de minutes).\n";
    nt_finish();
}

set_time_limit(0);

// Graine du vecteur 1 de RFC 8032 (§7.1) ; sodium sert de référence conforme.
$seed = '9d61b19deffd5a60ba844af492ec2cc44449c5697b326919703bac031cae7f60';

$t0 = microtime(true);
$keys = $ed->generateKeyPairFromSeed($seed);
echo 'INFO : génération de clé : ' . round(microtime(true) - $t0) . "s\n";

// S1 - La clé publique doit être celle calculée par sodium pour la même graine.
if (function_exists('sodium_crypto_sign_seed_keypair')) {
    $pair = sodium_crypto_sign_seed_keypair(hex2bin($seed));
    nt_check('S1 - clé publique conforme à sodium (RFC 8032)',
        $keys['public'] === bin2hex(sodium_crypto_sign_publickey($pair)));
} else {
    echo "SKIP : S1 sans extension sodium.\n";
}

// S2 - Aller-retour : une signature du logiciel doit se vérifier par le logiciel.
$t0 = microtime(true);
$signature = $ed->sign('test message', $keys['private'], '');
echo 'INFO : signature : ' . round(microtime(true) - $t0) . "s\n";

$t0 = microtime(true);
nt_check('S2 - signature vérifiée par verify()',
    $ed->verify('test message', $signature, $keys['public']) === true);
echo 'INFO : vérification : ' . round(microtime(true) - $t0) . "s\n";

// S3 - Non-interopérabilité documentée : sodium refuse une signature du
// logiciel car la dérivation du nonce ne suit pas RFC 8032.
if (isset($pair)) {
    $accepted = false;
    try {
        $accepted = sodium_crypto_sign_verify_detached(
            hex2bin($signature), 'test message', sodium_crypto_sign_publickey($pair));
    } catch (\Throwable $e) {
        $accepted = false;
    }
    nt_check('S3 - sodium refuse la signature logicielle (écart documenté)',
        $accepted === false);
}

nt_finish();
