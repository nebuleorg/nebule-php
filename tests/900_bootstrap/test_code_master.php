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
 *        signés par le puppetmaster (ent_getCodeAuthorities), conformes au
 *        contenu brut des fichiers de liens ;
 *   T2 - lib_getCodeSigners() rend les autorités de code ET les autorités
 *        locales ;
 *   T3 - les liens de branche, signés par la seule autorité de code, ne sont
 *        pas visibles avec le filtre des autorités locales seules ;
 *   T4 - app_getCurrentBranch() résout la branche courante dont toute la
 *        chaîne de liens est signée par une autorité de code.
 *
 * Le bootstrap ne peut pas être inclus tel quel : il exécute main(). Les
 * constantes et fonctions sont extraites de bootstrap.php et évaluées dans
 * le namespace Nebule\Bootstrap, comme l'assemblage réel.
 *
 * Les valeurs attendues sont dérivées du contenu brut de l'instance de test
 * (liens désignation, ancre de branche, nom de branche), l'instance étant
 * régénérée par firstboot et ses empreintes changeant à chaque fois.
 *
 * Exécution : php tests/900_bootstrap/test_code_master.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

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

// ---------------------------------------------------------------------------
// Valeurs attendues, dérivées du contenu brut de l'instance de test.
// ---------------------------------------------------------------------------

// Reproduit la phase de lib_init : seul le puppetmaster est autorité locale
// au moment de la résolution.
$puppetmaster = \Nebule\Bootstrap\lib_getOptionAsString('puppetmaster');
$GLOBALS['nebuleLocalAuthorities'] = array($puppetmaster);

// Autorités de code attendues : liens de désignation l>rid>eid>rid signés du
// puppetmaster sur la référence du rôle.
$expectedCodeAuthorities = array();
$lines = array();
\Nebule\Bootstrap\io_blockLinksRead(\Nebule\Bootstrap\LIB_RID_CODE_AUTHORITY, $lines);
foreach ($lines as $line) {
    $link = \Nebule\Bootstrap\blk_parse($line);
    if ($link['bl/rl/req'] === 'l'
        && $link['bl/rl/nid1'] === \Nebule\Bootstrap\LIB_RID_CODE_AUTHORITY
        && $link['bl/rl/nid3'] === \Nebule\Bootstrap\LIB_RID_CODE_AUTHORITY
        && $link['bl/rl/nid4'] === ''
        && $link['bs/rs1/eid'] === $puppetmaster
    ) {
        $expectedCodeAuthorities[$link['bl/rl/nid2']] = true;
    }
}

// Branche de code attendue : le lien d'ancre l>rid>nid>rid le plus récent
// dont le nid porte un lien de nom de la branche courante.
$branchName = \Nebule\Bootstrap\lib_getOptionAsString('codeBranch');
if ($branchName === '') {
    $branchName = \Nebule\Bootstrap\LIB_CONFIGURATIONS_DEFAULT['codeBranch'];
}
$branchNameRID = \Nebule\Bootstrap\obj_getNID($branchName, \Nebule\Bootstrap\LIB_REF_CODE_ALGO);
$nameRID = \Nebule\Bootstrap\obj_getNID('nebule/objet/nom', \Nebule\Bootstrap\LIB_REF_CODE_ALGO);
$branchRID = \Nebule\Bootstrap\LIB_RID_CODE_BRANCH;

$validBranchNIDs = array();
$lines = array();
\Nebule\Bootstrap\io_blockLinksRead($branchNameRID, $lines);
foreach ($lines as $line) {
    $link = \Nebule\Bootstrap\blk_parse($line);
    if ($link['bl/rl/req'] === 'l'
        && $link['bl/rl/nid2'] === $branchNameRID
        && $link['bl/rl/nid3'] === $nameRID
        && $link['bl/rl/nid4'] === ''
    ) {
        $validBranchNIDs[$link['bl/rl/nid1']] = $link['bs/rs1/eid'];
    }
}

$expectedBranchNID = '';
$mostRecentMod = '0';
$mostRecentChr = '0';
$lines = array();
\Nebule\Bootstrap\io_blockLinksRead($branchRID, $lines);
foreach ($lines as $line) {
    $link = \Nebule\Bootstrap\blk_parse($line);
    if ($link['bl/rl/req'] !== 'l'
        || $link['bl/rl/nid1'] !== $branchRID
        || $link['bl/rl/nid3'] !== $branchRID
        || $link['bl/rl/nid4'] !== ''
        || !isset($validBranchNIDs[$link['bl/rl/nid2']])
    ) {
        continue;
    }
    if (\Nebule\Bootstrap\lnk_dateCompare($mostRecentMod, $mostRecentChr, $link['bl/rc/mod'], $link['bl/rc/chr']) < 0) {
        $mostRecentMod = $link['bl/rc/mod'];
        $mostRecentChr = $link['bl/rc/chr'];
        $expectedBranchNID = $link['bl/rl/nid2'];
    }
}

// ---------------------------------------------------------------------------
// T1 - Résolution des autorités de code depuis le puppetmaster.
// ---------------------------------------------------------------------------

nt_check('T1 - le puppetmaster est lu depuis la configuration de l\'instance',
    $puppetmaster !== '');
nt_check('T1 - le puppetmaster est une clé publique présente',
    \Nebule\Bootstrap\ent_checkPuppetmaster($puppetmaster));
nt_check('T1 - des autorités de code sont désignées par le puppetmaster',
    count($expectedCodeAuthorities) > 0);

$codeAuthorities = \Nebule\Bootstrap\ent_getCodeAuthorities(false);
nt_check('T1 - toutes les autorités de code désignées sont résolues',
    count($codeAuthorities) === count($expectedCodeAuthorities));
$allResolved = true;
foreach (array_keys($expectedCodeAuthorities) as $eid) {
    if (!in_array($eid, $codeAuthorities, true)) {
        $allResolved = false;
    }
}
nt_check('T1 - les autorités de code résolues sont celles des désignations', $allResolved);
nt_check('T1 - les autorités de code sont des clés publiques vérifiables',
    \Nebule\Bootstrap\ent_checkCodeAuthorities($codeAuthorities));

// ---------------------------------------------------------------------------
// T2 - Signataires de code : autorités de code + autorités locales.
// ---------------------------------------------------------------------------

$codeSigners = \Nebule\Bootstrap\lib_getCodeSigners();
$allCodeAuthoritiesInSigners = true;
foreach (array_keys($expectedCodeAuthorities) as $eid) {
    if (!in_array($eid, $codeSigners, true)) {
        $allCodeAuthoritiesInSigners = false;
    }
}
nt_check('T2 - lib_getCodeSigners rend les autorités de code', $allCodeAuthoritiesInSigners);
nt_check('T2 - lib_getCodeSigners rend les autorités locales (puppetmaster)',
    in_array($puppetmaster, $codeSigners, true));

// ---------------------------------------------------------------------------
// T3 - Les liens de branche signés par l'autorité de code ne sont pas
//      visibles avec le seul filtre des autorités locales.
// ---------------------------------------------------------------------------

$linksFromLocal = \Nebule\Bootstrap\app_getCodeBranchLinks(
    $branchRID, $GLOBALS['nebuleLocalAuthorities']);
nt_check('T3 - aucun lien de branche visible avec les autorités locales seules',
    count($linksFromLocal) === 0);

$linksFromCode = \Nebule\Bootstrap\app_getCodeBranchLinks($branchRID, $codeSigners);
nt_check('T3 - le lien d\'ancre de branche est visible avec les signataires de code',
    count($linksFromCode) > 0);

// ---------------------------------------------------------------------------
// T4 - Résolution de la branche courante via les signataires de code.
// ---------------------------------------------------------------------------

$branchNID = \Nebule\Bootstrap\app_getCurrentBranch();
nt_check('T4 - la branche courante attendue existe dans l\'instance',
    $expectedBranchNID !== '');
nt_check('T4 - app_getCurrentBranch résout la branche courante',
    $branchNID !== '' && $branchNID === $expectedBranchNID);

// La chaîne complète de la branche (ancre + nom) est signée par une autorité
// de code, non locale : la résolution passe bien par lib_getCodeSigners().
nt_check('T4 - le lien de nom de la branche est signé par une autorité de code',
    isset($validBranchNIDs[$branchNID])
    && isset($expectedCodeAuthorities[$validBranchNIDs[$branchNID]]));

nt_finish();
