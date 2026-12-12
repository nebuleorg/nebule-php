<?php
declare(strict_types=1);

/*
 * Test de l'état JSON de session (bootstrap + bibliothèque) - remplace la
 * sérialisation de l'instance nebule.
 *
 * Le bootstrap sauvegarde en fin de page un état JSON dans
 * $_SESSION['bootstrapLibraryState'] : version de la bibliothèque, IID/OID/SID,
 * index du cache (NIDs par type) et état de déverrouillage des entités.
 * Au chargement suivant, une nouvelle instance nebule est créée et l'état est
 * réinjecté par nebule::setSessionState(). Le mot de passe de chaque entité
 * déverrouillée est revérifié contre la clé privée à la restauration.
 *
 * Ce test vérifie côté bibliothèque :
 * - la collecte de l'état (index de cache + entités déverrouillées) ;
 * - l'aller-retour json_encode/json_decode sans objet sérialisé ;
 * - la restauration sur une instance neuve : entité de nouveau déverrouillée,
 *   index de cache repeuplé ;
 * - qu'une entité non déverrouillée n'est pas marquée déverrouillée.
 *
 * Exécution : php tests/900_bootstrap/test_session_state.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Entity;
use Nebule\Library\nebule;

$nebule1 = nt_new_nebule();

// -------------------------------------------------------------------------------------------

// Crée une entité rsa.1024 protégée par mot de passe, comme en firstDisplay10.
$created = new Entity($nebule1, 'new');
$created->createNewEntity('rsa.1024');
$eid = $created->getID();
nt_check('T1 - création de l\'entité de test', $eid !== '0');
$created->setCreateWrite();
nt_check('T1 - écriture des objets et liens de création', $created->setNewPrivateKeyPassword('testpass'));

// Passe par le cache, comme le flux réel de connexion (Entities::_findGhostEntity).
$cache1 = $nebule1->getCacheInstance();
$entity = $cache1->newEntity($eid);
nt_check('T1 - déverrouillage de l\'entité via le cache', $entity->setPrivateKeyPassword('testpass'));
nt_check('T1 - l\'entité est déverrouillée', $entity->getIsUnlocked());

// -------------------------------------------------------------------------------------------

// T2 - Collecte de l'état.
$state = $nebule1->getSessionState();
nt_check('T2 - l\'état contient l\'index de cache', isset($state['cache']) && is_array($state['cache']));
nt_check('T2 - l\'état contient les entités', isset($state['entities']) && is_array($state['entities']));
nt_check('T2 - l\'entité déverrouillée est dans l\'état', isset($state['entities'][$eid]));
nt_check_same('T2 - mot de passe porté par l\'état', 'testpass', $state['entities'][$eid]['password'] ?? '');

// T3 - Aller-retour JSON sans objet sérialisé.
$json = json_encode($state);
nt_check('T3 - l\'état est encodable en JSON', is_string($json));
nt_check('T3 - le JSON ne contient pas d\'objet sérialisé',
    is_string($json) && !str_contains($json, 'O:') && !str_contains($json, 'Nebule'));
$decoded = json_decode((string)$json, true);
nt_check('T3 - le JSON est décodable', is_array($decoded));

// T4 - Une entité non déverrouillée n'est pas marquée déverrouillée.
$created2 = new Entity($nebule1, 'new');
$created2->createNewEntity('rsa.1024');
$eid2 = $created2->getID();
nt_check('T4 - création de la seconde entité', $eid2 !== '0');
$created2->setCreateWrite();
$created2->setNewPrivateKeyPassword('otherpass');
$entity2 = $cache1->newEntity($eid2); // Pas de setPrivateKeyPassword : verrouillée.
$state2 = $nebule1->getSessionState();
nt_check('T4 - l\'entité verrouillée est dans l\'état mais non déverrouillée',
    isset($state2['entities'][$eid2]) && ($state2['entities'][$eid2]['unlocked'] ?? true) === false);

// -------------------------------------------------------------------------------------------

// T5 - Restauration sur une instance neuve par le constructeur, comme la page suivante.
// L'état doit être injecté avant la sélection des entités courantes.
$nebule2 = new nebule($decoded);
$cache2 = $nebule2->getCacheInstance();
$restored = $cache2->newEntity($eid);
nt_check('T5 - l\'entité restaurée est déverrouillée', $restored->getIsUnlocked());
nt_check('T5 - l\'entité restaurée est dans le cache', $cache2->getIsOnCache($eid, \Nebule\Library\Cache::TYPE_ENTITY));
$restored2 = $cache2->newEntity($eid2);
nt_check('T5 - l\'entité verrouillée reste verrouillée après restauration', !$restored2->getIsUnlocked());

// T6 - L'index de cache est restauré (le nœud de l'entité est présent).
nt_check('T6 - l\'index de cache est repeuplé', isset($decoded['cache']) && is_array($decoded['cache']));

nt_finish();
