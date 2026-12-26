<?php
declare(strict_types=1);

/*
 * Repro manuel : listes d'autorités calculées par la librairie POO
 * (Nebule\Library\Authorities) sur l'instance de test, pour comparer
 * avec ce qu'affiche la page de break du bootstrap (section #4).
 *
 * Usage :
 *   php tests/900_bootstrap/_repro_break_authorities.php
 */

require_once __DIR__ . '/../harness.php';
nt_init();

$nebuleInstance = nt_new_nebule();
$authorities = $nebuleInstance->getAuthoritiesInstance();

echo 'puppetmaster   : ' . $authorities->getPuppetmasterEID() . "\n";

$security = $authorities->getSecurityAuthoritiesEID();
echo 'security (' . count($security) . ") :\n";
foreach ($security as $eid) {
    echo '  ' . $eid . "\n";
}

$code = $authorities->getCodeAuthoritiesEID();
echo 'code (' . count($code) . ") :\n";
foreach ($code as $eid) {
    echo '  ' . $eid . "\n";
}

$directory = $authorities->getDirectoryAuthoritiesEID();
echo 'directory (' . count($directory) . ") :\n";
foreach ($directory as $eid) {
    echo '  ' . $eid . "\n";
}

$time = $authorities->getTimeAuthoritiesEID();
echo 'time (' . count($time) . ") :\n";
foreach ($time as $eid) {
    echo '  ' . $eid . "\n";
}
