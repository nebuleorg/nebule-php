<?php
declare(strict_types=1);

/*
 * Tests des instances de noeuds - lib_nebule/401_node.php, 010_cache.php,
 * 403_entity.php (partie lecture).
 *
 * Couverture :
 *   T1 - constructeur de Node : normalisation (minuscules, trim), NID
 *        invalide retombe sur l'ID '0', __toString, getPrimaryColor ;
 *   T2 - présence : checkPresent (objet dans /o) et checkObjectHaveLinks
 *        (fichier de liens dans /l) sur l'entité fantôme de l'instance de
 *        test et sur un NID absent ;
 *   T3 - fabriques du Cache (010_cache.php) : newNode, newNodeByType,
 *        newEntity, newVirtualNode, réutilisation des instances ;
 *   T4 - Entity (403_entity.php) : getIsEntity sur la fantôme (objet et
 *        liens présents) et sur un NID sans objet ;
 *   T5 - getLinksOnFields (401_node.php) et getListLinksByType
 *        (001_nebule.php) : la classe sociale demandée est utilisée pendant
 *        l'extraction des liens, pas seulement après.
 *
 * Exécution : php tests/401_node/test_node.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\nebule;
use Nebule\Library\Node;
use Nebule\Library\Entity;
use Nebule\Library\Group;
use Nebule\Library\Cache;

$nebuleInstance = nt_new_nebule();

$nidValid = str_repeat('9f', 32) . '.sha2.256';
$ghost = $nebuleInstance->getEntitiesInstance()->getGhostEntityEID();

// ---------------------------------------------------------------------------
// T1 - Constructeur et accèsseurs
// ---------------------------------------------------------------------------

$nodeNorm = new Node($nebuleInstance, ' ' . strtoupper($nidValid) . ' ');
nt_check_same('T1 - le constructeur normalise le NID (trim + minuscules)',
    $nidValid, $nodeNorm->getID());
nt_check_same('T1 - __toString rend l\'ID', $nidValid, '' . $nodeNorm);
nt_check_same('T1 - getPrimaryColor prend les 6 premiers caractères',
    '9f9f9f', $nodeNorm->getPrimaryColor());

$nodeBad = new Node($nebuleInstance, 'zz');
nt_check_same('T1 - NID invalide : l\'instance retombe sur l\'ID \'0\'',
    '0', $nodeBad->getID());
nt_check_same('T1 - getPrimaryColor sur l\'ID \'0\' rend noir',
    '000000', $nodeBad->getPrimaryColor());

// ---------------------------------------------------------------------------
// T2 - Présence sur disque
// ---------------------------------------------------------------------------

$nodeGhost = new Node($nebuleInstance, $ghost);
nt_check('T2 - l\'objet de l\'entité fantôme est présent dans /o',
    $nodeGhost->checkPresent());
nt_check('T2 - l\'entité fantôme a des liens dans /l',
    $nodeGhost->checkObjectHaveLinks());
nt_check('T2 - un NID sans objet n\'est pas présent',
    !(new Node($nebuleInstance, $nidValid))->checkPresent());
nt_check('T2 - un NID sans fichier de liens n\'en a pas',
    !(new Node($nebuleInstance, $nidValid))->checkObjectHaveLinks());
nt_check('T2 - l\'ID \'0\' n\'est jamais présent',
    !(new Node($nebuleInstance, 'zz'))->checkPresent());

// ---------------------------------------------------------------------------
// T3 - Fabriques du Cache
// ---------------------------------------------------------------------------

/** @var Cache $cache */
$cache = $nebuleInstance->getCacheInstance();

nt_check('T3 - NID absent du cache avant création',
    !$cache->getIsOnCache($nidValid, Cache::TYPE_NODE));
$nodeA = $cache->newNode($nidValid);
nt_check('T3 - newNode rend une instance de Node', $nodeA instanceof Node);
nt_check_same('T3 - le NID est conservé', $nidValid, $nodeA->getID());
nt_check('T3 - NID présent dans le cache après création',
    $cache->getIsOnCache($nidValid, Cache::TYPE_NODE));
$nodeB = $cache->newNode($nidValid);
nt_check('T3 - le cache réutilise la même instance (identité)',
    $nodeA === $nodeB);

$nodeByType = $cache->newNodeByType($nidValid, Cache::TYPE_ENTITY);
nt_check('T3 - newNodeByType rend une instance de Entity',
    $nodeByType instanceof Entity);
$groupByType = $cache->newNodeByType($nidValid, Cache::TYPE_GROUP);
nt_check('T3 - newNodeByType rend une instance de Group',
    $groupByType instanceof Group);

$entity = $cache->newEntity($ghost);
nt_check('T3 - newEntity rend une instance de Entity', $entity instanceof Entity);
nt_check_same('T3 - newEntity conserve l\'EID', $ghost, $entity->getID());
nt_check('T3 - getIsOnCache sans type parcourt tous les types',
    $cache->getIsOnCache($ghost));
nt_check('T3 - getIsOnCache ignore toujours l\'ID \'0\'',
    !$cache->getIsOnCache('0', Cache::TYPE_NODE));

$virtual = $cache->newVirtualNode();
$virtualNid = $virtual->getID();
nt_check('T3 - newVirtualNode rend un NID virtuel de 81 caractères',
    strlen($virtualNid) === 81 && Node::checkVirtualNID($virtualNid));
nt_check('T3 - le NID virtuel est unique à deux appels',
    $cache->newVirtualNode()->getID() != $virtualNid);

// ---------------------------------------------------------------------------
// T4 - Entity : lecture
// ---------------------------------------------------------------------------

nt_check('T4 - l\'entité fantôme est reconnue comme entité',
    $cache->newEntity($ghost)->getIsEntity());
nt_check('T4 - un NID sans objet n\'est pas une entité',
    !(new Entity($nebuleInstance, $nidValid))->getIsEntity());
nt_check_same('T4 - une Entity sur NID invalide retombe sur l\'ID \'0\'',
    '0', (new Entity($nebuleInstance, 'zz'))->getID());

// ---------------------------------------------------------------------------
// T5 - getLinksOnFields : propagation de la classe sociale
// ---------------------------------------------------------------------------

// Noeud type de l'instance de test : porte des liens de type signés par
// l'autorité de code. Le maître de code n'étant plus autorité locale (point
// 38), ces liens portent la classe sociale 'code' et non plus 'authority'.
// Sert à vérifier que la classe sociale demandée est bien utilisée pendant
// l'extraction des liens, et pas seulement après.
$typeNID = 'a9e420daf12bc21278317e180fd51460fa786f275a2923d7a7b0cb0ac9c1ee2f.sha2.256';
$nodeType = $cache->newNode($typeNID);
$linksDefault = $nodeType->getLinksOnFields('', '', 'l', '', $typeNID,
    \Nebule\Library\References::RID_OBJECT_TYPE, '');
nt_check('T5 - getLinksOnFields sans classe (authority) ignore les liens du maître de code',
    count($linksDefault) === 0);

$linksCode = $nodeType->getLinksOnFields('', '', 'l', '', $typeNID,
    \Nebule\Library\References::RID_OBJECT_TYPE, '', 'code');
nt_check('T5 - getLinksOnFields avec classe \'code\' trouve des liens de type',
    count($linksCode) > 0);

$linksNone = $nodeType->getLinksOnFields('', '', 'l', '', $typeNID,
    \Nebule\Library\References::RID_OBJECT_TYPE, '', 'none');
nt_check('T5 - getLinksOnFields avec classe \'none\' ne rend aucun lien',
    count($linksNone) === 0);

$linksAll = $nodeType->getLinksOnFields('', '', 'l', '', $typeNID,
    \Nebule\Library\References::RID_OBJECT_TYPE, '', 'all');
nt_check_same('T5 - getLinksOnFields avec classe \'all\' rend tous les liens',
    count($linksCode), count($linksAll));

// Le routeur nebule propage aussi la classe : 'none' doit vider le résultat.
nt_check('T5 - getListLinksByType avec classe \'code\' trouve des liens',
    count($nebuleInstance->getListLinksByType($typeNID, '', 'code')) > 0);
nt_check('T5 - getListLinksByType avec classe \'none\' ne rend aucun lien',
    count($nebuleInstance->getListLinksByType($typeNID, '', 'none')) === 0);

nt_finish();
