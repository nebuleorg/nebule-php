<?php
declare(strict_types=1);

/*
 * Repro manuel : découverte IID/OID de la bibliothèque sur une installation
 * fraîche (premier affichage). Rejoue lib_init() + firstDisplay5/6 sans
 * synchronisation réseau, sur une copie de l'instance à inspecter.
 *
 * Usage :
 *   cp -a ~/test.nebule.org /tmp/ntrepro_instance
 *   php tests/900_bootstrap/_repro_firstdisplay.php /tmp/ntrepro_instance
 */

if ($argc < 2) {
    fwrite(STDERR, "usage: php _repro_firstdisplay.php <instance-dir>\n");
    exit(2);
}
$instanceDir = $argv[1];
if (!is_dir($instanceDir . '/l') || !is_dir($instanceDir . '/o')) {
    fwrite(STDERR, "invalid instance dir\n");
    exit(2);
}

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

// Extraction du bootstrap : constantes + fonctions, sans main().
$bootstrap = file_get_contents(dirname(__DIR__, 2) . '/bootstrap.php');
preg_match_all('/^const [A-Z0-9_]+ = .*?;$/m', $bootstrap, $m);
eval('namespace Nebule\\Bootstrap;' . "\n" . implode("\n", $m[0]));
$fnStart = strpos($bootstrap, 'function log_init(');
$fnEnd = strpos($bootstrap, '// OK, now play...');
eval('namespace Nebule\\Bootstrap;' . "\n" . substr($bootstrap, $fnStart, $fnEnd - $fnStart));












chdir($instanceDir);

// Globales minimales du bootstrap.
$GLOBALS['metrologyStartTime'] = microtime(true);
$GLOBALS['codeBranchName'] = '';
$GLOBALS['codeBranchNameRID'] = '';
$GLOBALS['codeBranchRID'] = '';
$GLOBALS['codeBranchNID'] = '';
$GLOBALS['lastReferenceSID'] = '';
$GLOBALS['nebuleLocalAuthorities'] = array();
$GLOBALS['nebuleSecurityAuthorities'] = array();
$GLOBALS['nebuleCodeAuthorities'] = array();
$GLOBALS['nebuleTimeAuthorities'] = array();
$GLOBALS['nebuleDirectoryAuthorities'] = array();
$GLOBALS['nebuleServerEntity'] = '';
$GLOBALS['nebuleDefaultEntity'] = '';
$GLOBALS['nebuleGhostPublicEntity'] = '';
$GLOBALS['nebuleCacheReadObjTypeMime'] = array();
$GLOBALS['nebuleCacheIsPublicKey'] = array();
$GLOBALS['nebuleCacheIsPrivateKey'] = array();
$GLOBALS['nebuleCacheReadBlocLinks'] = array();
$GLOBALS['nebuleCacheReadBlocLinksSize'] = 0;
$GLOBALS['nebuleCacheVerifyBlocLink'] = array();
$GLOBALS['bootstrapBreak'] = array();
$GLOBALS['needFirstSynchronization'] = true;
$optionCache = array();
$optionCache['permitWrite'] = 'false';
$optionCache['permitWriteLink'] = 'false';
$optionCache['permitSynchronizeLink'] = 'false';
$optionCache['permitSynchronizeObject'] = 'false';
$optionCache['permitBufferIO'] = 'false';
$optionCache['permitListInvalidLinks'] = 'false';
$GLOBALS['optionCache'] = &$optionCache;

echo "io_open: " . var_export(Nebule\Bootstrap\io_open(), true) . "\n";

$puppetmaster = Nebule\Bootstrap\lib_getOptionAsString('puppetmaster');
echo "puppetmaster(option): $puppetmaster\n";
echo "codeBranch(option): " . Nebule\Bootstrap\lib_getOptionAsString('codeBranch') . "\n";
echo "checkPuppetmaster: " . var_export(Nebule\Bootstrap\ent_checkPuppetmaster($puppetmaster), true) . "\n";

// Scénario A : premier affichage avant correction - seul le puppetmaster est
// autorité locale (lib_init s'est interrompu au break '82').
$GLOBALS['nebuleLocalAuthorities'] = array($puppetmaster);
$GLOBALS['codeBranchNID'] = '';
$branchNID = Nebule\Bootstrap\app_getCurrentBranch();
$libIID = Nebule\Bootstrap\app_getByRef(Nebule\Bootstrap\LIB_RID_INTERFACE_LIBRARY);
$libOID = Nebule\Bootstrap\app_getCode($libIID);
echo "A (puppetmaster seul)   branchNID=$branchNID IID=$libIID OID=$libOID\n";

// Scénario B : premier affichage corrigé - firstDisplay5 ajoute les autorités
// security et code trouvées, comme lib_init().
$sec = Nebule\Bootstrap\ent_getSecurityAuthorities(false);
$cod = Nebule\Bootstrap\ent_getCodeAuthorities(false);
echo "security authorities: " . implode(',', $sec) . "\n";
echo "code authorities: " . implode(',', $cod) . "\n";
foreach ($sec as $a) {
    $GLOBALS['nebuleLocalAuthorities'][] = $a;
}
foreach ($cod as $a) {
    $GLOBALS['nebuleLocalAuthorities'][] = $a;
}
$GLOBALS['codeBranchNID'] = '';
$branchNID = Nebule\Bootstrap\app_getCurrentBranch();
$libIID = Nebule\Bootstrap\app_getByRef(Nebule\Bootstrap\LIB_RID_INTERFACE_LIBRARY);
$libOID = Nebule\Bootstrap\app_getCode($libIID);
echo "B (avec autorités code) branchNID=$branchNID IID=$libIID OID=$libOID\n";

// Scénario C : énumération des applications, de leurs OID de code et de leurs
// objets de nom/surnom, comme firstDisplay6 après synchronisation.
$appIIDs = Nebule\Bootstrap\app_getList(Nebule\Bootstrap\LIB_RID_INTERFACE_APPLICATIONS, false, true);
echo "C applications (" . count($appIIDs) . ")\n";
foreach ($appIIDs as $appIID) {
    $names = array();
    foreach (array('nebule/objet/nom', 'nebule/objet/surnom') as $nameType) {
        $nameNID = Nebule\Bootstrap\obj_getNID($nameType, Nebule\Bootstrap\LIB_REF_CODE_ALGO);
        $nameLinks = array();
        $filterName = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid1' => $appIID,
            'bl/rl/nid3' => $nameNID,
            'bl/rl/nid4' => '',
        );
        Nebule\Bootstrap\lnk_getList($appIID, $nameLinks, $filterName, false);
        foreach ($nameLinks as $nameLink) {
            $oid = $nameLink['bl/rl/nid2'];
            $present = Nebule\Bootstrap\io_checkNodeHaveContent($oid) ? 'local' : 'absent';
            $names[] = "$nameType=$oid($present)";
        }
    }
    $appOIDs = array();
    $codeLinks = array();
    $filterCode = array(
        'bl/rl/req' => 'f',
        'bl/rl/nid1' => $appIID,
        'bl/rl/nid3' => $branchNID,
        'bl/rl/nid4' => '',
    );
    Nebule\Bootstrap\lnk_getList($appIID, $codeLinks, $filterCode, false);
    foreach ($codeLinks as $codeLink) {
        $oid = $codeLink['bl/rl/nid2'];
        $present = Nebule\Bootstrap\io_checkNodeHaveContent($oid) ? 'local' : 'absent';
        $appOIDs[] = "$oid($present)";
    }
    echo "C app " . substr($appIID, 0, 8) . " code=" . implode(' ', $appOIDs) . " " . implode(' ', $names) . "\n";
}
exit(0);
