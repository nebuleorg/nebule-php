<?php
declare(strict_types=1);

/*
 * Tests de la résolution d'objet référencé depuis une référence
 * (lib_nebule/401_node.php) : tri par date de getReferencedNID() et cascade
 * de classes sociales de getReferencedObjectInstanceBySocialClasses()
 * (authority, puis myself, puis all).
 *
 * Couverture :
 *   T1 - getReferencedNID() rend le lien le plus récent, quel que soit l'ordre
 *        d'écriture des blocs ;
 *   T2 - tier authority : un lien signé d'une autorité locale est résolu par
 *        la cascade ;
 *   T3 - tier myself : sans lien d'autorité, un lien signé de l'entité ghost
 *        est résolu par la cascade ;
 *   T4 - tier all : sans lien d'autorité ni de l'entité ghost, un lien d'une
 *        entité tierce est résolu par la cascade ;
 *   T5 - ordre de la cascade : un lien d'autorité l'emporte sur un lien plus
 *        récent de l'entité ghost ;
 *   T6 - à défaut de tout lien, la référence se résout en elle-même.
 *
 * Exécution : php tests/401_node/test_referenced_search.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\BlocLink;
use Nebule\Library\Entity;
use Nebule\Library\nebule;
use Nebule\Library\References;

/**
 * Fabrique un NID de test : octet hexa répété.
 */
function trs_nid(string $hex): string
{
    return str_repeat($hex, 32) . '.sha2.256';
}

/**
 * Écrit un lien de référence d'icône signé de $signer à la date $chr.
 */
function trs_write_link(nebule $nebuleInstance, Entity $signer, string $nid1, string $nid2, string $refNID, string $chr): bool
{
    $bloc = new BlocLink($nebuleInstance, 'new');
    if (!$bloc->addLink('l>' . $nid1 . '>' . $nid2 . '>' . $refNID)) {
        nt_abort("addLink a échoué sur $nid1");
    }
    return $bloc->signWrite($signer, '0>' . $chr);
}

// L'option permitServerEntityAsAuthority permet de promouvoir une entité
// créée comme autorité locale pour le tier authority.
file_put_contents($GLOBALS['NT']['tmpInstanceDir'] . '/c', "permitServerEntityAsAuthority = true\n", FILE_APPEND);

$nebuleInstance = nt_new_nebule();

$refNID = $nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE);

$entityA = new Entity($nebuleInstance, 'new');
$entityA->createNewEntity('ed25519.256');
$entityA->setCreateWrite();
$entityA->setNewPrivateKeyPassword('motdepasse-a');
$eidA = $entityA->getID();
nt_check('T* - entité A créée et déverrouillée', $eidA !== '0' && $entityA->getIsUnlocked());

$entityB = new Entity($nebuleInstance, 'new');
$entityB->createNewEntity('ed25519.256');
$entityB->setCreateWrite();
$entityB->setNewPrivateKeyPassword('motdepasse-b');
$eidB = $entityB->getID();
nt_check('T* - entité B créée et déverrouillée', $eidB !== '0' && $entityB->getIsUnlocked());

$entityC = new Entity($nebuleInstance, 'new');
$entityC->createNewEntity('ed25519.256');
$entityC->setCreateWrite();
$entityC->setNewPrivateKeyPassword('motdepasse-c');
$eidC = $entityC->getID();
nt_check('T* - entité C créée et déverrouillée', $eidC !== '0' && $entityC->getIsUnlocked());

// ---------------------------------------------------------------------------
// T1 - Tri par date de getReferencedNID()
// ---------------------------------------------------------------------------

$ref1 = trs_nid('e1');
$icon1Old = trs_nid('b1');
$icon1New = trs_nid('b2');
nt_check('T1 - écriture du lien le plus récent en premier',
    trs_write_link($nebuleInstance, $entityA, $ref1, $icon1New, $refNID, '020261101010000'));
nt_check('T1 - écriture du lien le plus ancien en second',
    trs_write_link($nebuleInstance, $entityA, $ref1, $icon1Old, $refNID, '020261101000000'));
nt_check_same('T1 - getReferencedNID() rend l\'objet du lien le plus récent',
    $icon1New, $nebuleInstance->getCacheInstance()->newNode($ref1)->getReferencedNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE, 'all'));

// ---------------------------------------------------------------------------
// T2 - Tier authority de la cascade
// ---------------------------------------------------------------------------

$nebuleInstance->getAuthoritiesInstance()->setServerEntityAsAuthorities($entityA);
nt_check('T2 - l\'entité A est une autorité locale',
    in_array($eidA, $nebuleInstance->getAuthoritiesInstance()->getLocalAuthoritiesID(), true));

$ref2 = trs_nid('e2');
$icon2 = trs_nid('b3');
nt_check('T2 - écriture du lien signé de l\'autorité A',
    trs_write_link($nebuleInstance, $entityA, $ref2, $icon2, $refNID, '020261102000000'));
nt_check_same('T2 - le lien de l\'autorité est lu en classe authority',
    $icon2, $nebuleInstance->getCacheInstance()->newNode($ref2)->getReferencedNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE, 'authority'));
nt_check_same('T2 - la cascade résout l\'icône de l\'autorité',
    $icon2, $nebuleInstance->getCacheInstance()->newNode($ref2)->getReferencedObjectInstanceBySocialClasses(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE)->getID());

// ---------------------------------------------------------------------------
// T3 - Tier myself de la cascade
// ---------------------------------------------------------------------------

$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityB);
nt_check('T3 - l\'entité ghost est positionnée sur B',
    $nebuleInstance->getEntitiesInstance()->getGhostEntityEID() === $eidB);

$ref3 = trs_nid('e3');
$icon3 = trs_nid('b4');
nt_check('T3 - écriture du lien signé de l\'entité ghost B',
    trs_write_link($nebuleInstance, $entityB, $ref3, $icon3, $refNID, '020261103000000'));
nt_check_same('T3 - aucun lien en classe authority',
    '', $nebuleInstance->getCacheInstance()->newNode($ref3)->getReferencedNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE, 'authority'));
nt_check_same('T3 - le lien du ghost est lu en classe myself',
    $icon3, $nebuleInstance->getCacheInstance()->newNode($ref3)->getReferencedNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE, 'myself'));
nt_check_same('T3 - la cascade résout l\'icône du ghost',
    $icon3, $nebuleInstance->getCacheInstance()->newNode($ref3)->getReferencedObjectInstanceBySocialClasses(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE)->getID());

// ---------------------------------------------------------------------------
// T4 - Tier all de la cascade
// ---------------------------------------------------------------------------

$ref4 = trs_nid('e4');
$icon4 = trs_nid('b5');
nt_check('T4 - écriture du lien signé de l\'entité tierce C',
    trs_write_link($nebuleInstance, $entityC, $ref4, $icon4, $refNID, '020261104000000'));
nt_check_same('T4 - aucun lien en classe authority',
    '', $nebuleInstance->getCacheInstance()->newNode($ref4)->getReferencedNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE, 'authority'));
nt_check_same('T4 - aucun lien en classe myself',
    '', $nebuleInstance->getCacheInstance()->newNode($ref4)->getReferencedNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE, 'myself'));
nt_check_same('T4 - la cascade résout l\'icône de l\'entité tierce',
    $icon4, $nebuleInstance->getCacheInstance()->newNode($ref4)->getReferencedObjectInstanceBySocialClasses(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE)->getID());

// ---------------------------------------------------------------------------
// T5 - Ordre de la cascade : authority avant myself
// ---------------------------------------------------------------------------

$ref5 = trs_nid('e5');
$icon5Auth = trs_nid('b6');
$icon5Ghost = trs_nid('b7');
nt_check('T5 - écriture du lien de l\'autorité A, plus ancien',
    trs_write_link($nebuleInstance, $entityA, $ref5, $icon5Auth, $refNID, '020261105000000'));
nt_check('T5 - écriture du lien du ghost B, plus récent',
    trs_write_link($nebuleInstance, $entityB, $ref5, $icon5Ghost, $refNID, '020261105010000'));
nt_check_same('T5 - en classe all, le lien le plus récent est celui du ghost',
    $icon5Ghost, $nebuleInstance->getCacheInstance()->newNode($ref5)->getReferencedNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE, 'all'));
nt_check_same('T5 - la cascade privilégie le lien de l\'autorité',
    $icon5Auth, $nebuleInstance->getCacheInstance()->newNode($ref5)->getReferencedObjectInstanceBySocialClasses(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE)->getID());

// ---------------------------------------------------------------------------
// T6 - Défaut : la référence se résout en elle-même
// ---------------------------------------------------------------------------

$ref6 = trs_nid('e6');
nt_check_same('T6 - sans lien, la cascade rend la référence elle-même',
    $ref6, $nebuleInstance->getCacheInstance()->newNode($ref6)->getReferencedObjectInstanceBySocialClasses(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE)->getID());

nt_finish();
