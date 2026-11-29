<?php
declare(strict_types=1);

/*
 * Test de la fonction Functions::getYoungestLink() - lib_nebule/003_functions.php
 *
 * Portage de test_getyoungestlink.php sur le harnais tests/harness.php.
 *
 * Vérifie que la fonction retourne le lien le plus récent (jeune) d'une liste de
 * liens, en s'appuyant sur la date du bloc de liens (bl/rc/mod et bl/rc/chr).
 *
 * Le bug recherché : LinkRegister::getParsed() ne contient que les clefs bl/rl/*,
 * les clefs bl/rc/* n'existent que dans BlocLink::getParsed(). L'accès direct
 * depuis un LinkRegister génère un avertissement "Undefined array key" et fait
 * retourner à dateCompare() toujours 0 : la fonction rend alors le premier lien
 * de la liste, quelles que soient les dates.
 *
 * Exécution : php tests/003_functions/test_getyoungestlink.php
 * ou         : tests/run-tests.sh getyoungestlink
 * Code retour : 0 si tous les tests passent, 1 sinon.
 */

require_once __DIR__ . '/../harness.php';

use Nebule\Library\Functions;
use Nebule\Library\nebule;

nt_init();

$nebuleInstance = nt_new_nebule();
/** @var Functions $functions */
$functions = nt_new_functions($nebuleInstance);

// Dates de test au format chr : 15 chiffres, commence par '0'.
$chrOld = '020240101000000';
$chrMid = '020250101000000';
$chrNew = '020261231235959';

$linkOld = nt_build_link($nebuleInstance, $chrOld);
$linkMid = nt_build_link($nebuleInstance, $chrMid);
$linkNew = nt_build_link($nebuleInstance, $chrNew);

// -------------------------------------------------------------------------------------------

// T0 - dateCompare() : comparaison directe de dates au format bl/rc (mod>chr).
nt_check('T0 - dateCompare(old, new) -> -1',
    $functions->dateCompare('0', $chrOld, '0', $chrNew) === -1);
nt_check('T0 - dateCompare(new, old) -> 1',
    $functions->dateCompare('0', $chrNew, '0', $chrOld) === 1);
nt_check('T0 - dateCompare(mid, mid) -> 0',
    $functions->dateCompare('0', $chrMid, '0', $chrMid) === 0);

// T1 - Origine du bug : les clefs bl/rc/* sont dans le bloc, pas dans le lien.
nt_check('T1 - LinkRegister::getParsed() sans clef bl/rc/mod',
    !array_key_exists('bl/rc/mod', $linkOld->getParsed()));
nt_check('T1 - LinkRegister::getParsed() sans clef bl/rc/chr',
    !array_key_exists('bl/rc/chr', $linkOld->getParsed()));
nt_check('T1 - BlocLink::getParsed() avec clefs bl/rc/mod et bl/rc/chr',
    array_key_exists('bl/rc/mod', $linkOld->getBlocLink()->getParsed())
    && array_key_exists('bl/rc/chr', $linkOld->getBlocLink()->getParsed()));

// T2 - Liste en ordre chronologique : doit rendre le lien le plus récent.
$result = $functions->getYoungestLink(array($linkOld, $linkMid, $linkNew));
nt_check('T2 - ordre chrono [old,mid,new] -> lien new',
    $result === $linkNew);

// T3 - Liste en ordre inverse : même attendu.
$result = $functions->getYoungestLink(array($linkNew, $linkMid, $linkOld));
nt_check('T3 - ordre inverse [new,mid,old] -> lien new',
    $result === $linkNew);

// T4 - Liste à index non contigus (comme après unset() dans _filterLinksByX).
$result = $functions->getYoungestLink(array(1 => $linkOld, 3 => $linkNew));
nt_check('T4 - index non contigus {1:old, 3:new} -> lien new',
    $result === $linkNew);

// T5 - Liste vide : rendu null attendu, sans avertissement.
nt_capture_warnings_start();
$result = $functions->getYoungestLink(array());
nt_check('T5 - liste vide -> null', $result === null);
$warnings = nt_capture_warnings_stop();
nt_check('T5 - liste vide sans avertissement', count($warnings) === 0);

// T6 - Liste à un seul élément.
$result = $functions->getYoungestLink(array($linkMid));
nt_check('T6 - singleton -> lien mid', $result === $linkMid);

// T7 - Symptôme : l'appel ne doit générer aucun avertissement "Undefined array key".
nt_capture_warnings_start();
$functions->getYoungestLink(array($linkOld, $linkNew));
$warnings = nt_capture_warnings_stop();
nt_check('T7 - appel sans avertissement', count($warnings) === 0);

// -------------------------------------------------------------------------------------------

nt_finish();
