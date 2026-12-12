<?php
declare(strict_types=1);

/*
 * Test de l'éviction du cache par occupation mémoire - lib_nebule/010_cache.php.
 *
 * L'option cacheMemoryLimit (en mégaoctets) déclenche une éviction à chaque
 * ajout au cache lorsque l'occupation mémoire la dépasse. Le plafond est
 * borné à 75% de la limite mémoire de PHP. Les entités déverrouillées sont
 * préservées : leur état ne peut pas être reconstruit depuis le disque.
 *
 * Ici l'entité est créée et déverrouillée sans pression mémoire, puis le
 * plafond est abaissé à 1 Mo (très en dessous de l'occupation de la
 * bibliothèque déjà chargée) : toute insertion suivante déclenche l'éviction.
 *
 * Exécution : php tests/010_cache/test_cache_eviction_memory.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Cache;
use Nebule\Library\Entity;

$nebule = nt_new_nebule();
$cache = $nebule->getCacheInstance();
$configuration = $nebule->getConfigurationInstance();

// -------------------------------------------------------------------------------------------

// T1 - Création et déverrouillage d'une entité, sans pression mémoire.
$created = new Entity($nebule, 'new');
$created->createNewEntity('rsa.1024');
$eid = $created->getID();
nt_check('T1 - création de l\'entité', $eid !== '0');
$created->setCreateWrite();
$created->setNewPrivateKeyPassword('testpass');
$entity = $cache->newEntity($eid);
nt_check('T1 - déverrouillage de l\'entité', $entity->setPrivateKeyPassword('testpass'));
nt_check('T1 - l\'entité est dans le cache', $cache->getIsOnCache($eid, Cache::TYPE_ENTITY));

// T2 - Abaisse le plafond mémoire à 1 Mo : toute insertion déclenche l'éviction.
nt_check('T2 - option cacheMemoryLimit modifiable', $configuration->setOptionCache('cacheMemoryLimit', '1'));
$nodes = array();
for ($i = 0; $i < 50; $i++) {
    $nid = hash('sha256', 'test-eviction-mem-' . $i) . '.sha2.256';
    $nodes[$i] = $nid;
    $cache->newNode($nid);
}
nt_check('T2 - les nœuds ajoutés sont évincés', !$cache->getIsOnCache($nodes[49], Cache::TYPE_NODE));
nt_check('T2 - aucun nœud ne survit au plafond', !$cache->getIsOnCache($nodes[0], Cache::TYPE_NODE));

// T3 - L'entité déverrouillée est préservée par l'éviction mémoire.
$entities = $cache->getEntitiesOnCache();
nt_check('T3 - l\'entité déverrouillée est préservée', isset($entities[$eid]));
nt_check('T3 - l\'entité préservée reste déverrouillée', $entities[$eid]->getIsUnlocked());

// T4 - Un nœud évincé est ré-instanciable à la demande.
$instance = $cache->newNode($nodes[49]);
nt_check('T4 - le nœud est ré-instanciable après éviction', $instance->getID() === $nodes[49]);

nt_finish();
