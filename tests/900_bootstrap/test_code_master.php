<?php
declare(strict_types=1);

/*
 * Test du code master hors des autorités locales (résolution PP).
 *
 * Contexte : le code master n'est plus une autorité locale. Ses liens de
 * structure de code sont reconnus par son rôle propre, via la classe sociale
 * 'code' côté POO et via lib_getCodeSigners() côté PP (bootstrap). Les
 * autorités locales restent fondées à signer du code. Ce test couvre la
 * partie PP sur l'instance de test :
 *
 * Couverture :
 *   T1 - les autorités de code sont résolues depuis les liens de désignation
 *        signés par le puppetmaster (ent_getCodeAuthorities) ;
 *   T2 - lib_getCodeSigners() rend les autorités de code ET les autorités
 *        locales ;
 *   T3 - les liens de branche, signés par la seule autorité de code, ne sont
 *        pas visibles avec le filtre des autorités locales seules ;
 *   T4 - app_getCurrentBranch() résout la branche 'develop' dont toute la
 *        chaîne de liens est signée par l'autorité de code.
 *
 * Le bootstrap ne peut pas être inclus tel quel : il exécute main(). Les
 * constantes et fonctions sont extraites de bootstrap.php et évaluées dans
 * le namespace Nebule\Bootstrap, comme l'assemblage réel.
 *
 * Exécution : php tests/900_bootstrap/test_code_master.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Entity;

// ---------------------------------------------------------------------------
// Extraction du bootstrap : constantes + fonctions, sans main().
// ---------------------------------------------------------------------------

$bootstrap = file_get_contents(nt_repo_dir() . '/bootstrap.php');

preg_match_all('/^const [A-Z0-9_]+ = .*?;$/m', $bootstrap, $m);
eval('namespace Nebule\\Bootstrap;' . "\n" . implode("\n", $m[0]));

$fnStart = strpos($bootstrap, 'function log_init(');
$fnEnd = strpos($bootstrap, '// OK, now play...');
if ($fnStart === false || $fnEnd === false) {
    nt_abort('fonctions du bootstrap introuvables');
}
eval('namespace Nebule\\Bootstrap;' . "\n" . substr($bootstrap, $fnStart, $fnEnd - $fnStart));

// ---------------------------------------------------------------------------
// Environnement : instance jetable, options lues depuis le fichier 'c',
// globales de lib_init au moment de la résolution des autorités.
// ---------------------------------------------------------------------------

$optionCache = array();
$GLOBALS['optionCache'] = &$optionCache;
$GLOBALS['nebuleCacheIsPublicKey'] = array();
$GLOBALS['nebuleCacheIsPrivateKey'] = array();
$GLOBALS['metrologyStartTime'] = microtime(true);
$GLOBALS['needFirstSynchronization'] = false;
$GLOBALS['codeBranchName'] = '';
$GLOBALS['codeBranchNameRID'] = '';
$GLOBALS['codeBranchRID'] = '';
$GLOBALS['codeBranchNID'] = '';
$GLOBALS['nebuleCacheLibrary_o_vr'] = array();
$GLOBALS['nebuleSecurityAuthorities'] = array();
$GLOBALS['nebuleCodeAuthorities'] = array();
$GLOBALS['nebuleTimeAuthorities'] = array();

$nebuleInstance = nt_new_nebule();
$GLOBALS['nebuleInstance'] = $nebuleInstance;

// Valeurs attendues sur l'instance de test : le puppetmaster désigne deux
// autorités de code, et la branche 'develop' est ancrée par un lien signé
// par la première autorité de code.
$puppetmasterExpected = 'b3fdd026ac7fb30695f8656e5e2ab5f98ad20d831aa426ae7a0108330de8921d.sha2.256';
$codeAuthority1Expected = '69602d5ca7e1082c60a85b70b8963e435f41f7275014ff73bafe464c60420eba.sha2.256';
$codeAuthority2Expected = '2b29bf356e13bf695c62d8b291a05dbb74c6257c03c6fe91939a151ceb0b0615.sha2.256';
$developBranchNIDExpected = '81de9f10eb1479bbb219c166547b6d4eb690672feadf0f3841cacf58dbb21f537252b011.none.288';

// ---------------------------------------------------------------------------
// T1 - Résolution des autorités de code depuis le puppetmaster.
// ---------------------------------------------------------------------------

// Reproduit la phase de lib_init : seul le puppetmaster est autorité locale
// au moment de la résolution.
$puppetmaster = \Nebule\Bootstrap\lib_getOptionAsString('puppetmaster');
$GLOBALS['nebuleLocalAuthorities'] = array($puppetmaster);

nt_check('T1 - le puppetmaster est lu depuis la configuration de l\'instance',
    $puppetmaster === $puppetmasterExpected);
nt_check('T1 - le puppetmaster est une clé publique présente',
    \Nebule\Bootstrap\ent_checkPuppetmaster($puppetmaster));

$codeAuthorities = \Nebule\Bootstrap\ent_getCodeAuthorities(false);
nt_check('T1 - deux autorités de code désignées par le puppetmaster',
    count($codeAuthorities) === 2);
nt_check('T1 - la première autorité de code est résolue',
    in_array($codeAuthority1Expected, $codeAuthorities, true));
nt_check('T1 - la seconde autorité de code est résolue',
    in_array($codeAuthority2Expected, $codeAuthorities, true));
nt_check('T1 - les autorités de code sont des clés publiques vérifiables',
    \Nebule\Bootstrap\ent_checkCodeAuthorities($codeAuthorities));

// ---------------------------------------------------------------------------
// T2 - Signataires de code : autorités de code + autorités locales.
// ---------------------------------------------------------------------------

$codeSigners = \Nebule\Bootstrap\lib_getCodeSigners();
nt_check('T2 - lib_getCodeSigners rend les autorités de code',
    in_array($codeAuthority1Expected, $codeSigners, true)
    && in_array($codeAuthority2Expected, $codeSigners, true));
nt_check('T2 - lib_getCodeSigners rend les autorités locales (puppetmaster)',
    in_array($puppetmasterExpected, $codeSigners, true));

// ---------------------------------------------------------------------------
// T3 - Les liens de branche signés par l'autorité de code ne sont pas
//      visibles avec le seul filtre des autorités locales.
// ---------------------------------------------------------------------------

$branchRID = \Nebule\Bootstrap\LIB_RID_CODE_BRANCH;

$linksFromLocal = \Nebule\Bootstrap\app_getCodeBranchLinks(
    $branchRID, $GLOBALS['nebuleLocalAuthorities']);
nt_check('T3 - aucun lien de branche visible avec les autorités locales seules',
    count($linksFromLocal) === 0);

$linksFromCode = \Nebule\Bootstrap\app_getCodeBranchLinks($branchRID, $codeSigners);
nt_check('T3 - le lien d\'ancre de branche est visible avec les signataires de code',
    count($linksFromCode) === 1);

// ---------------------------------------------------------------------------
// T4 - Résolution de la branche courante via les signataires de code.
// ---------------------------------------------------------------------------

$branchNID = \Nebule\Bootstrap\app_getCurrentBranch();
nt_check('T4 - app_getCurrentBranch résout la branche develop',
    $branchNID === $developBranchNIDExpected);

// La chaîne complète de la branche (ancre + nom) est signée par la seule
// autorité de code, non locale : la résolution passe bien par lib_getCodeSigners.
$nameLinkFile = getcwd() . '/l/' . \Nebule\Bootstrap\obj_getNID('develop', \Nebule\Bootstrap\LIB_REF_CODE_ALGO);
$nameLink = trim((string)file_get_contents($nameLinkFile));
nt_check('T4 - le lien de nom develop est signé par l\'autorité de code',
    str_contains($nameLink, $codeAuthority1Expected));

nt_finish();
