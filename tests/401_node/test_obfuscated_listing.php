<?php
declare(strict_types=1);

/*
 * Tests de la visibilité des liens dissimulés dans les lectures par champ -
 * lib_nebule/401_node.php (extraction, placement des marques) et
 * lib_nebule/001_nebule.php (getListLinksByType).
 *
 * La marque de dissimulation est posée sur le nid1 du registre dissimulé
 * (option permitObfuscatedLinkOnAllNids à faux par défaut) : l'extraction
 * n'a lieu que lors de la lecture des liens du node qui porte la marque.
 * Cas d'usage galeries, couverts ici :
 *   - appartenance dissimulée : la marque du registre f est sur le node du
 *     groupe parent, le destinataire voit le membre, le tiers ne voit rien ;
 *   - typage de groupe dissimulé (l > item > groupe > type) : une seconde
 *     marque est posée sur l'objet type public (nid2), le node scanné par
 *     getListLinksByType — le destinataire voit son groupe dissimulé dans
 *     les listes, le tiers n'y voit qu'une marque opaque sans registre.
 *
 * Exécution : php tests/401_node/test_obfuscated_listing.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Entity;
use Nebule\Library\Group;
use Nebule\Library\Node;
use Nebule\Library\nebule;
use Nebule\Library\References;

/**
 * Crée une entité déverrouillée, avec une clé RSA capable de chiffrer.
 */
function tol2_new_unlocked_entity(nebule $nebuleInstance, string $name): Entity
{
    $entity = new Entity($nebuleInstance, 'new');
    $entity->createNewEntity('rsa.2048');
    $entity->setCreateWrite();
    $entity->setNewPrivateKeyPassword('motdepasse-' . $name);
    if ($entity->getID() === '0' || !$entity->getIsUnlocked()) {
        nt_abort("entité $name non créée ou verrouillée");
    }
    return $entity;
}

$nebuleInstance = nt_new_nebule();

// Entité destinataire (fantôme et courante).
$e = tol2_new_unlocked_entity($nebuleInstance, 'ghost');
$nebuleInstance->getEntitiesInstance()->setGhostEntity($e);
$nebuleInstance->setCurrentEntityInstance($e);

// -------------------------------------------------------------------------------------------
// Appartenance dissimulée : la marque du registre f est sur le groupe parent.
// -------------------------------------------------------------------------------------------

$parent = new Group($nebuleInstance, '');
$gid = $parent->getID();
nt_check('groupe parent créé', $gid !== '0' && $gid !== '');

$gal = hash('sha256', 'galerie-dissimulee') . '.sha2.256';
nt_check('membre dissimulé ajouté', $parent->setAsMemberNID($gal, true));

// Lecture des membres du groupe parent par le destinataire : la marque
// porte le registre f sur le node parent, l'extraction doit le rendre.
$members = $parent->getListMembersLinks('all');
$found = false;
foreach ($members as $link) {
    if ($link->getParsed()['bl/rl/nid2'] === $gal
        && $link->getParsed()['bl/rl/req'] === 'f'
    ) {
        $found = $link->getExtracted();
    }
}
nt_check('membre dissimulé visible du destinataire via le groupe parent', $found === true);

// -------------------------------------------------------------------------------------------
// Typage de groupe dissimulé : seconde marque sur l'objet type public.
// -------------------------------------------------------------------------------------------

$gal2 = new Group($nebuleInstance, '');
$gid2 = $gal2->getID();
nt_check('galerie dissimulée créée', $gid2 !== '0' && $gid2 !== '');
nt_check('lien de groupe dissimulé écrit', $gal2->setAsGroup(true));

$typeNID = $nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_GROUPE);
nt_check('l\'objet type groupe est résolu', Node::checkNID($typeNID));

// La marque du typage est sur la galerie (nid1) et sur l'objet type (nid2) :
// les deux fichiers existent, aucun ne contient le registre en clair.
nt_check('marque sur la galerie', file_exists('l/' . $gid2));
nt_check('marque sur l\'objet type groupe', file_exists('l/' . $typeNID));
$rawTypeNode = (string)file_get_contents('l/' . $typeNID);
nt_check('le registre n\'apparaît pas en clair sur l\'objet type',
    strpos($rawTypeNode, $gid2) === false);

// Scan par type d'objet (le chemin de la liste des galeries) : le
// destinataire extrait le registre depuis la marque de l'objet type.
$linksTyped = $nebuleInstance->getListLinksByType(References::REFERENCE_NEBULE_OBJET_GROUPE, '', 'all');
$foundTyped = false;
foreach ($linksTyped as $link) {
    if ($link->getParsed()['bl/rl/nid1'] === $gid2
        && $link->getParsed()['bl/rl/req'] === 'l'
    ) {
        $foundTyped = $link->getExtracted();
    }
}
nt_check('galerie dissimulée visible du destinataire au scan par type', $foundTyped === true);

// Le tiers ne voit pas la galerie : la marque de l'objet type lui reste opaque.
$eThird = tol2_new_unlocked_entity($nebuleInstance, 'tiers');
$nebuleInstance->getEntitiesInstance()->setGhostEntity($eThird);
$nebuleInstance->setCurrentEntityInstance($eThird);
$linksTyped = $nebuleInstance->getListLinksByType(References::REFERENCE_NEBULE_OBJET_GROUPE, '', 'all');
$foundThird = false;
foreach ($linksTyped as $link) {
    if ($link->getParsed()['bl/rl/nid1'] === $gid2) {
        $foundThird = true;
    }
}
nt_check('galerie dissimulée invisible du tiers au scan par type', $foundThird === false);

nt_finish();
