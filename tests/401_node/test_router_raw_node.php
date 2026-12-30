<?php
declare(strict_types=1);

/*
 * Tests du service du contenu brut d'objet via l'argument o du routeur -
 * lib_nebule/014_router.php::_displayRawNode().
 *
 * En web, l'URL ?o=OID sert le contenu brut d'un objet en lisant le
 * dossier o/. Pour un objet protégé, l'objet clair est supprimé de l'IO :
 * le routeur doit alors servir le contenu déchiffré via Node::getContent(),
 * à condition que l'entité fantôme soit déverrouillée et ait une délégation
 * d'accès. Une entité verrouillée ne doit rien recevoir.
 *
 * Couverture :
 *   R1 - objet non protégé servi en brut, sans changement ;
 *   R2 - protection posée, objet clair supprimé du dossier o/ ;
 *   R3 - objet protégé : ?o=OID sert le contenu déchiffré ;
 *   R4 - entité verrouillée : rien servi, pas de fuite ;
 *   R5 - NID inexistant : sortie vide, pas d'erreur.
 *
 * En CLI, filter_input ne lit pas un $_GET posé à la main : la lecture de
 * l'argument o est simulée par une surcharge de getFilterInput().
 *
 * Exécution : php tests/401_node/test_router_raw_node.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

// Constante de bootstrap absente du harnais, utilisée dans le log du routeur.
define('Nebule\\Bootstrap\\LIB_LOCAL_ENTITY_FILE', 'e');

use Nebule\Library\Entity;
use Nebule\Library\Node;
use Nebule\Library\References;
use Nebule\Library\Router;
use Nebule\Library\nebule;

class TestRouter extends Router
{
    public string $nidArg = '';

    public function getFilterInput(string $name, int $flag = 0, bool $logContent = true, bool $noTrim = false): string
    {
        if ($name === References::OBJECTS_FOLDER) {
            return $this->nidArg;
        }
        return parent::getFilterInput($name, $flag, $logContent, $noTrim);
    }
}

$nebuleInstance = nt_new_nebule();

$entity = new Entity($nebuleInstance, 'new');
$entity->createNewEntity('rsa.2048');
$entity->setCreateWrite();
$entity->setNewPrivateKeyPassword('motdepasse-router');
nt_check('entite creee et deverrouillee', $entity->getID() !== '0' && $entity->getIsUnlocked());
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entity);
$nebuleInstance->setCurrentEntityInstance($entity);

$secret = 'Contenu secret servi par le routeur. ' . str_repeat('nebule ', 40);
$node = new Node($nebuleInstance, '0');
nt_check('objet cree', $node->setContent($secret) && $node->write());
$oid = $node->getID();

$router = new TestRouter($nebuleInstance);
$router->setEnvironmentLibrary($nebuleInstance);

$run = function (string $nid) use ($router): string {
    $router->nidArg = $nid;
    $method = new \ReflectionMethod(Router::class, '_displayRawNode');
    $method->setAccessible(true);
    ob_start();
    $method->invoke($router);
    return (string)ob_get_clean();
};

nt_check('R1 - objet clair servi en brut', $run($oid) === $secret);

$node = new Node($nebuleInstance, $oid);
nt_check('R2 - protection posee', $node->setProtected() === true);
nt_check('R2 - objet clair absent du dossier o', file_exists(References::OBJECTS_FOLDER . '/' . $oid) === false);

nt_check('R3 - contenu dechiffre servi via ?o= pour objet protege', $run($oid) === $secret);

// Entité verrouillée : le contenu protégé ne doit pas fuiter.
$prop = new \ReflectionProperty(Entity::class, '_isSetPrivateKeyPassword');
$prop->setAccessible(true);
$prop->setValue($entity, false);
nt_check('R4 - entite verrouillee', $entity->getIsUnlocked() === false);
nt_check('R4 - rien servi si entite verrouillee', $run($oid) === '');

// NID inexistant : rien servi, pas d'erreur.
nt_check('R5 - nid inexistant, sortie vide', $run(str_repeat('ab', 32)) === '');

nt_finish();
