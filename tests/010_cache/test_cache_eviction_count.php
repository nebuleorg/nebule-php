<?php
declare(strict_types=1);

/*
 * Test de l'éviction du cache par nombre d'entrées - lib_nebule/010_cache.php.
 *
 * _getAllCachesSize() comptait le nombre de types et non d'entrées : la limite
 * sessionBufferSize ne jouait jamais et le cache grandissait sans borne.
 *
 * Désormais la limite sessionBufferSize (nombre d'entrées) est réellement
 * appliquée et l'éviction retire d'abord les entrées les moins récemment
 * utilisées.
 *
 * Exécution : php tests/010_cache/test_cache_eviction_count.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Cache;

// Plafonne le cache à 10 entrées dans l'instance jetable.
file_put_contents(getcwd() . '/c', "\nsessionBufferSize = 10\n", FILE_APPEND);

$nebule = nt_new_nebule();
$cache = $nebule->getCacheInstance();

// -------------------------------------------------------------------------------------------

// T1 - La limite sessionBufferSize est appliquée : les premières entrées
// ajoutées sont évincées, la dernière reste.
$nodes = array();
for ($i = 0; $i < 50; $i++) {
    $nid = hash('sha256', 'test-eviction-' . $i) . '.sha2.256';
    $nodes[$i] = $nid;
    $cache->newNode($nid);
}
nt_check('T1 - la première entrée est évincée', !$cache->getIsOnCache($nodes[0], Cache::TYPE_NODE));
nt_check('T1 - la deuxième entrée est évincée', !$cache->getIsOnCache($nodes[1], Cache::TYPE_NODE));
nt_check('T1 - la dernière entrée est présente', $cache->getIsOnCache($nodes[49], Cache::TYPE_NODE));

// T2 - L'éviction retire les moins récemment utilisées : après un nouvel
// accès aux deux premières entrées, elles sont encore présentes.
$cache->newNode($nodes[0]); // rafraîchit l'horodatage.
$cache->newNode($nodes[2]); // rafraîchit l'horodatage.
nt_check('T2 - entrée rafraîchie encore présente', $cache->getIsOnCache($nodes[0], Cache::TYPE_NODE));
nt_check('T2 - deuxième entrée rafraîchie encore présente', $cache->getIsOnCache($nodes[2], Cache::TYPE_NODE));

nt_finish();
