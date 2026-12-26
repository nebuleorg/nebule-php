<?php
declare(strict_types=1);

/*
 * Repro manuel : lecture des localisations de l'entité de subordination via
 * Entity::getLocations() avec plusieurs classes sociales, rejouée sur une
 * copie de l'instance à inspecter. Ne modifie jamais l'instance source.
 *
 * Usage :
 *   cp -a ~/code.master.nebule.org /tmp/ntloc
 *   php tests/900_bootstrap/_repro_locations.php
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../harness.php';
nt_init();

use Nebule\Library\References;

chdir('/tmp/ntloc');

// Globales minimales du runtime applicatif.
$GLOBALS['metrologyStartTime'] = microtime(true);
$GLOBALS['needFirstSynchronization'] = false;
$GLOBALS['nebuleLocalAuthorities'] = array();
$GLOBALS['nebuleCacheIsPublicKey'] = array();
$GLOBALS['nebuleCacheIsPrivateKey'] = array();

$nebuleInstance = nt_new_nebule();
echo "cwd: " . getcwd() . "\n";

$sub = $nebuleInstance->getSubordinationEntity();
echo "subordination entity: " . ($sub ? $sub->getID() : '(null)') . "\n";

$locRef = References::REFERENCE_NEBULE_OBJET_LOCALISATION;
echo "location ref NID: " . $nebuleInstance->getFromDataNID($locRef) . "\n";

$all = $sub->getLocations('all');
echo "getLocations('all')    count=" . count($all) . " -> [" . implode('|', $all) . "]\n";

$myself = $sub->getLocations('myself');
echo "getLocations('myself') count=" . count($myself) . " -> [" . implode('|', $myself) . "]\n";

$self = $sub->getLocations('self');
echo "getLocations('self')   count=" . count($self) . " -> [" . implode('|', $self) . "]\n";

$links = $sub->getPropertiesLinks($locRef, 'all');
echo "getPropertiesLinks(loc, 'all') count=" . count($links) . "\n";
foreach ($links as $l) {
    echo "  link  : " . $l->getRaw() . "\n";
    echo "  signer: " . implode(',', $l->getSignersEID()) . "\n";
}

$entities = $nebuleInstance->getEntitiesInstance();
echo "ghost EID : " . $entities->getGhostEntityEID() . "\n";
echo "server EID: " . $entities->getServerEntityEID() . "\n";

// Contre-épreuve : getProperties avec la référence déjà convertie en NID.
$locNID = $nebuleInstance->getFromDataNID($locRef);
$direct = $sub->getProperties($locNID, 'all');
echo "getProperties(NID, 'all') count=" . count($direct) . " -> [" . implode('|', $direct) . "]\n";

$raw = $sub->getProperties($locRef, 'all');
echo "getProperties(raw, 'all') count=" . count($raw) . " -> [" . implode('|', $raw) . "]\n";
