<?php
declare(strict_types=1);

/*
 * Repro manuel : synchronisation d'un objet nécessaire (fond d'écran) par le
 * mécanisme AppPreload::_syncObjectFromCodeMaster(), rejoué pas à pas sur une
 * copie de l'instance à inspecter. Ne modifie jamais l'instance source.
 *
 * Usage :
 *   cp -a ~/test.nebule.org /tmp/ntrepro_bg
 *   php tests/900_bootstrap/_repro_preload_bg.php /tmp/ntrepro_bg [oid]
 *
 * Par défaut l'objet testé est le fond d'écran des applications entity/klicty.
 */

if ($argc < 2) {
    fwrite(STDERR, "usage: php _repro_preload_bg.php <instance-dir> [oid]\n");
    exit(2);
}
$instanceDir = $argv[1];
$bgOID = $argv[2] ?? 'f6bc46330958c60be02d3d43613790427523c49bd4477db8ff9ca3a5f392b499.sha2.256';
if (!is_dir($instanceDir . '/l') || !is_dir($instanceDir . '/o')) {
    fwrite(STDERR, "invalid instance dir\n");
    exit(2);
}

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../harness.php';
nt_init();

use Nebule\Library\References;
use Nebule\Library\Node;

chdir($instanceDir);

// Globales minimales du runtime applicatif.
$GLOBALS['metrologyStartTime'] = microtime(true);
$GLOBALS['needFirstSynchronization'] = false;
$GLOBALS['nebuleLocalAuthorities'] = array();
$GLOBALS['nebuleCacheIsPublicKey'] = array();
$GLOBALS['nebuleCacheIsPrivateKey'] = array();

$nebuleInstance = nt_new_nebule();
$configuration = $nebuleInstance->getConfigurationInstance();
$io = $nebuleInstance->getIoInstance();
$cache = $nebuleInstance->getCacheInstance();

echo "instance   : " . getcwd() . "\n";
echo "oid        : $bgOID\n";
echo "objet présent avant : " . var_export($io->checkObjectPresent($bgOID), true) . "\n";
echo "permits    : permitWrite=" . var_export($configuration->getOptionAsBoolean('permitWrite'), true)
    . " permitWriteLink=" . var_export($configuration->getOptionAsBoolean('permitWriteLink'), true)
    . " permitWriteObject=" . var_export($configuration->getOptionAsBoolean('permitWriteObject'), true)
    . " permitSynchronizeLink=" . var_export($configuration->getOptionAsBoolean('permitSynchronizeLink'), true)
    . " permitSynchronizeObject=" . var_export($configuration->getOptionAsBoolean('permitSynchronizeObject'), true) . "\n";

// Étape 1 : lecture du bloc de liens distants.
$location = References::CODE_MASTER_URL;
echo "location   : $location\n";
$distantBlocs = $io->getBlockLinks($bgOID, $location);
echo "blocs distants lus : " . count($distantBlocs) . "\n";

// Étape 2 : écriture locale des blocs valides et signés.
$localisationNID = $nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_ENTITE_LOCALISATION);
echo "nid localisation : $localisationNID\n";
$urls = array();
foreach ($distantBlocs as $distantBloc) {
    $blocLink = $cache->newBlockLink($distantBloc);
    echo "  bloc valid=" . var_export($blocLink->getValid(), true)
        . " signed=" . var_export($blocLink->getSigned(), true)
        . " validStructure=" . var_export($blocLink->getValidStructure(), true) . "\n";
    $okWrite = $blocLink->write();
    echo "  write=" . var_export($okWrite, true) . "\n";
    if (!$okWrite) {
        continue;
    }
    foreach ($blocLink->getLinks() as $link) {
        $parsed = $link->getParsed();
        echo "    lien req=" . ($parsed['bl/rl/req'] ?? '?')
            . " nid3=" . ($parsed['bl/rl/nid3'] ?? '?') . "\n";
        if (($parsed['bl/rl/req'] ?? '') === 'l'
            && ($parsed['bl/rl/nid3'] ?? '') === $localisationNID
        ) {
            $urls[] = $parsed['bl/rl/nid2'];
        }
    }
}
echo "liens locaux après : " . var_export(file_exists('l/' . $bgOID), true) . "\n";

// Étape 3 : rapatriement des objets texte d'URL.
foreach (array_unique($urls) as $urlID) {
    echo "objet URL : $urlID présent=" . var_export($io->checkObjectPresent($urlID), true) . "\n";
    if (!$io->checkObjectPresent($urlID)) {
        $data = $io->getObject($urlID, 0, $location);
        echo "  getObject distant : " . var_export($data !== false && $data !== '', true) . " len=" . strlen((string)$data) . "\n";
        if ($data !== false && $data !== '') {
            $urlInstance = new Node($nebuleInstance, '0');
            $urlInstance->setEnvironmentLibrary($nebuleInstance);
            $okContent = $urlInstance->setContent($data);
            $okWrite = $urlInstance->write();
            echo "  setContent=" . var_export($okContent, true) . " write=" . var_export($okWrite, true)
                . " id=" . $urlInstance->getID() . "\n";
        }
    }
}

// Étape 4 : syncObject standard.
$instance = $cache->newNodeByType($bgOID);
$okSync = $instance->syncObject(false);
echo "syncObject : " . var_export($okSync, true) . "\n";
echo "objet présent après : " . var_export($io->checkObjectPresent($bgOID), true) . "\n";
