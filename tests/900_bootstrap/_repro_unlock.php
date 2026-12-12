<?php
declare(strict_types=1);

/*
 * Reproduction manuelle du cycle de pages avec vraie session PHP.
 * Vérifie que l'état JSON de session conserve le déverrouillage d'une
 * entité à travers les rechargements de page.
 *
 * Usage :
 *   php tests/900_bootstrap/_repro_unlock.php reset   # réinitialise le bac à sable
 *   php tests/900_bootstrap/_repro_unlock.php page1    # création + login + sauvegarde
 *   php tests/900_bootstrap/_repro_unlock.php page2    # premier rechargement
 *   php tests/900_bootstrap/_repro_unlock.php page3    # rechargement suivant
 *
 * Attendu : page2 et page3 affichent « unlocked : OUI » pour le fantôme et
 * l'entité connectée.
 */

$mode = $argv[1] ?? 'reset';
$base = sys_get_temp_dir() . '/nebule-repro-unlock';
$instDir = $base . '/instance';

if ($mode === 'reset') {
    system('rm -rf ' . escapeshellarg($base));
    mkdir($instDir, 0777, true);
    $src = dirname(__DIR__, 2) . '/test_instance';
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $item) {
        $target = $instDir . '/' . $it->getSubPathname();
        if ($item->isDir()) mkdir($target, 0777, true);
        else copy($item->getPathname(), $target);
    }
    echo "instance réinitialisée dans $instDir\n";
    exit(0);
}

// Environnement identique au harnais.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
// Le web réel bufferise la sortie : sans ça, tout echo fait échouer les
// session_start() suivants (« headers already sent ») en CLI.
ob_start();
$GLOBALS['metrologyStartTime'] = microtime(true);
$GLOBALS['codeBranchNID'] = 'test';
$GLOBALS['bootstrapLibraryIID'] = '';
$GLOBALS['bootstrapLibraryOID'] = '';
$GLOBALS['bootstrapLibrarySID'] = '';
chdir($instDir);

$files = glob(dirname(__DIR__, 2) . '/lib_nebule/*.php');
usort($files, function ($a, $b): int { return (int)basename($a) <=> (int)basename($b); });
$preload = preg_grep('/802_app_preload/', $files);
$files = array_merge(array_diff($files, $preload), array_values($preload));
foreach ($files as $file) require_once $file;

ini_set('session.save_path', $base);
session_id('nebule-repro-unlock');
session_start();

use Nebule\Library\Entity;
use Nebule\Library\nebule;

/** Sauvegarde de fin de page, comme router() -> _saveLibrarySession(). */
function repro_save_state(nebule $nebuleInstance): void {
    $state = array(
        'v' => nebule::NEBULE_FUNCTION_VERSION,
        'iid' => 'x', 'oid' => 'x', 'sid' => 'x',
        'state' => $nebuleInstance->getSessionState(),
    );
    session_start();
    unset($_SESSION['bootstrapLibraryIID'], $_SESSION['bootstrapLibraryOID'],
        $_SESSION['bootstrapLibrarySID'], $_SESSION['bootstrapLibraryInstances']);
    $encoded = json_encode($state);
    if (is_string($encoded)) {
        $_SESSION['bootstrapLibraryState'] = $encoded;
    }
    session_write_close();
}

if ($mode === 'page1') {
    $nebule = new nebule();
    $entities = $nebule->getEntitiesInstance();
    $cache = $nebule->getCacheInstance();

    // Création de l'entité.
    $created = new Entity($nebule, 'new');
    $created->createNewEntity('rsa.1024');
    $eid = $created->getID();
    $created->setCreateWrite();
    $created->setNewPrivateKeyPassword('testpass');

    // Sélection comme entité fantôme (équivalent dm switch), puis login.
    $ghost = $cache->newEntity($eid);
    $entities->setGhostEntity($ghost);
    $entities->setGhostEntityPassword('testpass');

    echo "PAGE1 eid=" . substr($eid, 0, 8) . "...\n";
    echo "PAGE1 ghost unlocked : " . ($entities->getGhostEntityInstance()->getIsUnlocked() ? 'OUI' : 'NON') . "\n";
    echo "PAGE1 connected unlocked : " . ($entities->getConnectedEntityIsUnlocked() ? 'OUI' : 'NON') . "\n";

    repro_save_state($nebule);
    ob_end_flush();
    exit(0);
}

if ($mode === 'page2' || $mode === 'page3') {
    $saved = $_SESSION['bootstrapLibraryState'] ?? '';
    $state = json_decode((string)$saved, true);
    echo "$mode état présent : " . (is_array($state) ? 'OUI' : 'NON') . "\n";
    if (!is_array($state)) {
        ob_end_flush();
        exit(1);
    }
    $ents = $state['state']['entities'] ?? array();
    $unlocked = array();
    foreach ($ents as $k => $v) if ($v['unlocked'] ?? false) $unlocked[] = substr((string)$k, 0, 8);
    echo "$mode entities déverrouillées dans l'état : " . (count($unlocked) ? implode(',', $unlocked) : '(aucune)') . "\n";

    $nebule = new nebule(is_array($state['state'] ?? null) ? $state['state'] : array());
    $entities = $nebule->getEntitiesInstance();

    echo "$mode ghost eid : " . substr($entities->getGhostEntityEID(), 0, 8) . "...\n";
    echo "$mode ghost unlocked : " . ($entities->getGhostEntityInstance()->getIsUnlocked() ? 'OUI' : 'NON') . "\n";
    echo "$mode connected unlocked : " . ($entities->getConnectedEntityIsUnlocked() ? 'OUI' : 'NON') . "\n";

    repro_save_state($nebule);
    ob_end_flush();
    exit(0);
}

ob_end_flush();
exit(2);
