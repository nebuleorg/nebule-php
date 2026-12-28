<?php
declare(strict_types=1);

/*
 * Tests des marques de danger et de warning (point 38 de la todo) -
 * lib_nebule/401_node.php (getMarkDanger, getMarkWarning, setMarkDanger,
 * setMarkWarning, _getMark, _getRecognizedMarkSigners,
 * _checkDeleteContentOnMark, getContent, write).
 *
 * La marque est un lien de groupe dont l'objet est membre :
 *   l>RID(danger/warning)>node>RID(danger/warning).
 * Dans le modèle ouvert des liens, tout le monde peut écrire une marque ;
 * la sémantique est imposée à la lecture en ne reconnaissant que certains
 * signataires : les security masters, les autorités locales et l'entité
 * ghost. Le security master n'est pas une autorité locale.
 *
 * Les options permitDeleteContentOnMarkDanger et permitDeleteContentOnMarkWarning
 * suppriment le contenu d'un objet marqué, à la lecture comme à l'écriture,
 * sans générer de lien x.
 *
 * Couverture POO bout en bout (vraies signatures, liens écrits) :
 *   T1  - sans marque, ni danger ni warning ;
 *   T2  - marque danger signée du ghost : danger oui, warning non ;
 *   T3  - marque warning signée du ghost : warning oui, danger non ;
 *   T4  - marque danger signée d'une entité tierce : ignorée ;
 *   T5  - marque danger signée d'un security master : reconnue ;
 *   T6  - signataires reconnus : ghost, security masters et autorités
 *         locales, pas les entités tierces ;
 *   T7  - marque danger retirée par un lien x du signataire d'origine ;
 *   T8  - setMarkDanger écrit le lien de groupe l>rid>node>rid.
 *
 * Couverture des options de suppression de contenu :
 *   O1  - objet marqué danger, option danger active : contenu supprimé à
 *         la lecture, objet absent du stockage, sans lien x généré ;
 *   O2  - écriture du même contenu refusée (propagation bloquée) ;
 *   O3  - objet marqué warning, option warning inactive : contenu lisible ;
 *   O4  - objet marqué warning, option warning active : contenu supprimé.
 *
 * Exécution : php tests/401_node/test_marks.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\BlocLink;
use Nebule\Library\Entity;
use Nebule\Library\Node;
use Nebule\Library\References;
use Nebule\Library\nebule;

/**
 * Fabrique un NID de test : octet hexa répété.
 */
function tm_nid(string $hex): string
{
    return str_repeat($hex, 32) . '.sha2.256';
}

/**
 * Écrit une marque (lien de groupe l>rid>node>rid) signée de $signer.
 */
function tm_write_mark(nebule $nebuleInstance, Entity $signer, string $reference, string $nid, string $chr): bool
{
    $rid = $nebuleInstance->getFromDataNID($reference);
    $bloc = new BlocLink($nebuleInstance, 'new');
    if (!$bloc->addLink('l>' . $rid . '>' . $nid . '>' . $rid)) {
        nt_abort("addLink marque $reference a échoué");
    }
    return $bloc->signWrite($signer, '0>' . $chr);
}

/**
 * Écrit un lien x miroir de la marque, signé de $signer.
 */
function tm_write_unmark(nebule $nebuleInstance, Entity $signer, string $reference, string $nid, string $chr): bool
{
    $rid = $nebuleInstance->getFromDataNID($reference);
    $bloc = new BlocLink($nebuleInstance, 'new');
    if (!$bloc->addLink('x>' . $rid . '>' . $nid . '>' . $rid)) {
        nt_abort('addLink x a échoué');
    }
    return $bloc->signWrite($signer, '0>' . $chr);
}

/**
 * Crée une entité déverrouillée.
 */
function tm_new_unlocked_entity(nebule $nebuleInstance, string $name): Entity
{
    $entity = new Entity($nebuleInstance, 'new');
    $entity->createNewEntity('ed25519.256');
    $entity->setCreateWrite();
    $entity->setNewPrivateKeyPassword('motdepasse-' . $name);
    if ($entity->getID() === '0' || !$entity->getIsUnlocked()) {
        nt_abort("entité $name non créée ou verrouillée");
    }
    return $entity;
}

/**
 * Lit les marques sur une instance fraîche du nœud, pour ignorer les caches.
 *
 * @return array [danger, warning]
 */
function tm_read_marks(nebule $nebuleInstance, string $nid): array
{
    $node = new Node($nebuleInstance, $nid);
    return array($node->getMarkDanger(), $node->getMarkWarning());
}

// -------------------------------------------------------------------------------------------
// Instance 1 - marques, options de suppression inactives.
// -------------------------------------------------------------------------------------------

$nebuleInstance = nt_new_nebule();

$entityG = tm_new_unlocked_entity($nebuleInstance, 'ghost');
$eidG = $entityG->getID();
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityG);
nt_check('T* - ghost positionné sur G',
    $nebuleInstance->getEntitiesInstance()->getGhostEntityEID() === $eidG);

$entityA = tm_new_unlocked_entity($nebuleInstance, 'tierce');
$eidA = $entityA->getID();
nt_check('T* - A n\'est ni ghost, ni autorité locale, ni security master',
    $eidA !== $eidG
    && !in_array($eidA, $nebuleInstance->getAuthoritiesInstance()->getLocalAuthoritiesID(), true)
    && !in_array($eidA, $nebuleInstance->getAuthoritiesInstance()->getSecurityAuthoritiesEID(), true));

$entityS = tm_new_unlocked_entity($nebuleInstance, 'security');
$eidS = $entityS->getID();

$chrMark = '020260101000000';
$chrUnmark = '020260101010000';

// T1 - Sans marque : ni danger ni warning.
list($danger, $warning) = tm_read_marks($nebuleInstance, tm_nid('b1'));
nt_check('T1 - sans marque, pas de danger ni de warning', $danger === false && $warning === false);

// T2 - Marque danger signée du ghost : danger oui, warning non.
$nid = tm_nid('b2');
nt_check('T2 - écriture de la marque danger signée du ghost',
    tm_write_mark($nebuleInstance, $entityG, References::REFERENCE_NEBULE_DANGER, $nid, $chrMark));
list($danger, $warning) = tm_read_marks($nebuleInstance, $nid);
nt_check('T2 - danger reconnu, warning non', $danger === true && $warning === false);

// T3 - Marque warning signée du ghost : warning oui, danger non.
$nid = tm_nid('b3');
nt_check('T3 - écriture de la marque warning signée du ghost',
    tm_write_mark($nebuleInstance, $entityG, References::REFERENCE_NEBULE_WARNING, $nid, $chrMark));
list($danger, $warning) = tm_read_marks($nebuleInstance, $nid);
nt_check('T3 - warning reconnu, danger non', $danger === false && $warning === true);

// T4 - Marque danger signée d'une entité tierce : ignorée.
$nid = tm_nid('b4');
nt_check('T4 - écriture de la marque danger signée de A',
    tm_write_mark($nebuleInstance, $entityA, References::REFERENCE_NEBULE_DANGER, $nid, $chrMark));
list($danger, $warning) = tm_read_marks($nebuleInstance, $nid);
nt_check('T4 - marque d\'un tiers ignorée', $danger === false && $warning === false);

// T5 - Marque danger signée d'un security master : reconnue.
$authorities = $nebuleInstance->getAuthoritiesInstance();
$propSecurity = new ReflectionProperty($authorities, '_securityAuthoritiesID');
$propSecurity->setAccessible(true);
$securityList = $propSecurity->getValue($authorities);
$securityList[$eidS] = $eidS;
$propSecurity->setValue($authorities, $securityList);
nt_check('T5 - security master injecté',
    in_array($eidS, $nebuleInstance->getAuthoritiesInstance()->getSecurityAuthoritiesEID(), true)
    && !in_array($eidS, $nebuleInstance->getAuthoritiesInstance()->getLocalAuthoritiesID(), true));

$nid = tm_nid('b5');
nt_check('T5 - écriture de la marque danger signée du security master',
    tm_write_mark($nebuleInstance, $entityS, References::REFERENCE_NEBULE_DANGER, $nid, $chrMark));
list($danger, $warning) = tm_read_marks($nebuleInstance, $nid);
nt_check('T5 - marque du security master reconnue', $danger === true && $warning === false);

// T6 - Signataires reconnus : ghost, security masters et autorités locales.
$nodeProbe = new Node($nebuleInstance, tm_nid('f0'));
$methSigners = new ReflectionMethod($nodeProbe, '_getRecognizedMarkSigners');
$methSigners->setAccessible(true);
$signers = $methSigners->invoke($nodeProbe);
$locals = $nebuleInstance->getAuthoritiesInstance()->getLocalAuthoritiesID();
$allLocalsRecognized = true;
foreach ($locals as $local) {
    if (!in_array($local, $signers, true)) {
        $allLocalsRecognized = false;
    }
}
nt_check('T6 - ghost reconnu', in_array($eidG, $signers, true));
nt_check('T6 - security master reconnu', in_array($eidS, $signers, true));
nt_check('T6 - toutes les autorités locales reconnues', $allLocalsRecognized);
nt_check('T6 - entité tierce non reconnue', !in_array($eidA, $signers, true));

// T7 - Marque danger retirée par un lien x du signataire d'origine.
$nid = tm_nid('b7');
tm_write_mark($nebuleInstance, $entityG, References::REFERENCE_NEBULE_DANGER, $nid, $chrMark);
nt_check('T7 - écriture du x de la marque signé du ghost',
    tm_write_unmark($nebuleInstance, $entityG, References::REFERENCE_NEBULE_DANGER, $nid, $chrUnmark));
list($danger, $warning) = tm_read_marks($nebuleInstance, $nid);
nt_check('T7 - marque supprimée par le x du signataire', $danger === false && $warning === false);

// T8 - setMarkDanger écrit le lien de groupe l>rid>node>rid, signé du ghost.
$nid = tm_nid('b8');
$nodeMark = new Node($nebuleInstance, $nid);
nt_check('T8 - setMarkDanger passe', $nodeMark->setMarkDanger());
list($danger, $warning) = tm_read_marks($nebuleInstance, $nid);
nt_check('T8 - marque danger relue après setMarkDanger', $danger === true && $warning === false);

// -------------------------------------------------------------------------------------------
// Instance 2 - options permitDeleteContentOnMarkDanger / Warning.
// -------------------------------------------------------------------------------------------

file_put_contents($GLOBALS['NT']['tmpInstanceDir'] . '/c',
    "permitDeleteContentOnMarkDanger = true\n", FILE_APPEND);

$nebuleInstance2 = nt_new_nebule();

$entityG2 = tm_new_unlocked_entity($nebuleInstance2, 'ghost2');
$eidG2 = $entityG2->getID();
$nebuleInstance2->getEntitiesInstance()->setGhostEntity($entityG2);
nt_check('O* - ghost positionné sur G2',
    $nebuleInstance2->getEntitiesInstance()->getGhostEntityEID() === $eidG2);

// Écrit un objet de contenu et rend son ID.
function tm_write_object(nebule $nebuleInstance, string $data): string
{
    $node = new Node($nebuleInstance, 'new');
    if (!$node->setContent($data) || !$node->write()) {
        nt_abort('écriture de l\'objet de contenu a échoué');
    }
    return $node->getID();
}

// O1 - Objet marqué danger, option danger active : contenu supprimé à la lecture.
$dataO1 = 'contenu test marque danger';
$oidO1 = tm_write_object($nebuleInstance2, $dataO1);
nt_check('O1 - objet écrit et présent', (new Node($nebuleInstance2, $oidO1))->getContent() === $dataO1);
nt_check('O1 - écriture de la marque danger signée du ghost',
    tm_write_mark($nebuleInstance2, $entityG2, References::REFERENCE_NEBULE_DANGER, $oidO1, $chrMark));
$nodeO1 = new Node($nebuleInstance2, $oidO1);
nt_check('O1 - contenu refusé à la lecture sur marque danger', $nodeO1->getContent() === null);
nt_check('O1 - contenu supprimé du stockage', !$nodeO1->checkPresent());
$linksX = array();
$nodeO1->getLinks($linksX, array('bl/rl/req' => 'x'), 'all');
nt_check('O1 - aucun lien x généré', count($linksX) === 0);

// O2 - Écriture du même contenu refusée : propagation bloquée.
$nodeO2 = new Node($nebuleInstance2, 'new');
nt_check('O2 - setContent calcule l\'ID marqué', $nodeO2->setContent($dataO1) && $nodeO2->getID() === $oidO1);
nt_check('O2 - écriture refusée sur contenu marqué danger', $nodeO2->write() === false);

// O3 - Objet marqué warning, option warning inactive : contenu lisible.
$dataO3 = 'contenu test marque warning';
$oidO3 = tm_write_object($nebuleInstance2, $dataO3);
nt_check('O3 - écriture de la marque warning signée du ghost',
    tm_write_mark($nebuleInstance2, $entityG2, References::REFERENCE_NEBULE_WARNING, $oidO3, $chrMark));
nt_check('O3 - option warning inactive, contenu lisible',
    (new Node($nebuleInstance2, $oidO3))->getContent() === $dataO3);

// O4 - Option warning active : contenu supprimé à la lecture.
file_put_contents($GLOBALS['NT']['tmpInstanceDir'] . '/c',
    "permitDeleteContentOnMarkWarning = true\n", FILE_APPEND);
$nebuleInstance3 = nt_new_nebule();
$entityG3 = tm_new_unlocked_entity($nebuleInstance3, 'ghost3');
$nebuleInstance3->getEntitiesInstance()->setGhostEntity($entityG3);
$dataO4 = 'contenu test option warning';
$oidO4 = tm_write_object($nebuleInstance3, $dataO4);
nt_check('O4 - écriture de la marque warning signée du ghost',
    tm_write_mark($nebuleInstance3, $entityG3, References::REFERENCE_NEBULE_WARNING, $oidO4, $chrMark));
$nodeO4 = new Node($nebuleInstance3, $oidO4);
nt_check('O4 - contenu refusé à la lecture sur marque warning', $nodeO4->getContent() === null);
nt_check('O4 - contenu supprimé du stockage', !$nodeO4->checkPresent());

nt_finish();
