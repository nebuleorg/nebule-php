<?php
declare(strict_types=1);

/*
 * Tests de la classe sociale 'code' et du retrait du statut d'autorité locale
 * des maîtres de code (point 38 de la todo) - lib_nebule/313_social_code.php,
 * 007_authorities.php (_findLocalAuthorities, findEntityByType),
 * 014_router.php / 890_application_modules.php (classe 'code' aux points de
 * résolution), bootstrap.php (lib_getCodeSigners, retrait du push lib_init).
 *
 * Les maîtres de code ne sont pas des autorités locales : leurs liens de
 * structure logicielle — branche de code, interfaces, applications, modules —
 * sont reconnus par la classe sociale 'code', qui accepte les liens signés
 * d'un maître de code ou d'une autorité locale.
 *
 * Couverture :
 *   T1 - la classe 'code' est enregistrée ;
 *   T2 - lien signé du maître de code : reconnu en 'code', ignoré en
 *        'authority' (le maître de code n'est pas autorité locale) ;
 *   T3 - lien signé d'une autorité locale : reconnu en 'code' et
 *        en 'authority' ;
 *   T4 - lien signé d'une entité tierce : ignoré en 'code' ;
 *   T5 - le maître de code désigné n'est pas autorité locale ;
 *   T6 - repli : sans lien de désignation d'un signataire, le signataire
 *        endosse le rôle de maître de code (repli voulu, cf CAMC) ;
 *   T7 - les autorités de code désignées par l'instance de test ne sont pas
 *        autorités locales.
 *
 * Exécution : php tests/301_social/test_social_code.php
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
function tsc_nid(string $hex): string
{
    return str_repeat($hex, 32) . '.sha2.256';
}

/**
 * Crée une entité déverrouillée.
 */
function tsc_new_unlocked_entity(nebule $nebuleInstance, string $name): Entity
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
 * Écrit un lien signé de $signer à la date $chr sur les NID donnés.
 */
function tsc_write_signed_link(nebule $nebuleInstance, Entity $signer, string $req, string $nid1, string $nid2, string $nid3, string $chr): bool
{
    $bloc = new BlocLink($nebuleInstance, 'new');
    if (!$bloc->addLink($req . '>' . $nid1 . '>' . $nid2 . '>' . $nid3)) {
        nt_abort("addLink $req a échoué");
    }
    return $bloc->signWrite($signer, '0>' . $chr);
}

/**
 * Compte les liens de type l lus sur le nœud $nid1 avec la classe sociale demandée.
 */
function tsc_count_l_links(nebule $nebuleInstance, string $nid1, string $socialClass): int
{
    $node = new Node($nebuleInstance, $nid1);
    $links = array();
    $node->getLinks($links, array('bl/rl/req' => 'l'), $socialClass);
    return count($links);
}

$nebuleInstance = nt_new_nebule();
$authorities = $nebuleInstance->getAuthoritiesInstance();
$social = $nebuleInstance->getSocialInstance();

// T1 - La classe 'code' est enregistrée.
$propClasses = new ReflectionProperty($social, '_listClasses');
$propClasses->setAccessible(true);
$listClasses = $propClasses->getValue($social);
nt_check('T1 - la classe sociale code est enregistrée', isset($listClasses['code']));

// Entités : C maître de code (désigné par injection), L autorité locale, A tierce.
$entityC = tsc_new_unlocked_entity($nebuleInstance, 'code');
$eidC = $entityC->getID();
$entityL = tsc_new_unlocked_entity($nebuleInstance, 'locale');
$eidL = $entityL->getID();
$entityA = tsc_new_unlocked_entity($nebuleInstance, 'tierce');
$eidA = $entityA->getID();

$propCode = new ReflectionProperty($authorities, '_codeAuthoritiesID');
$propCode->setAccessible(true);
$codeList = $propCode->getValue($authorities);
$codeList[$eidC] = $eidC;
$propCode->setValue($authorities, $codeList);
nt_check('T1 - maître de code injecté',
    in_array($eidC, $authorities->getCodeAuthoritiesEID(), true));

$authorities->setDefaultEntityAsAuthorities($entityL);
nt_check('T1 - L devient autorité locale',
    in_array($eidL, $authorities->getLocalAuthoritiesID(), true));

$nid2 = tsc_nid('22');
$nid3 = tsc_nid('33');
$chr = '020260101000000';

// T2 - Lien signé du maître de code : reconnu en 'code', ignoré en 'authority'.
$nid1 = tsc_nid('c1');
nt_check('T2 - écriture du lien signé du maître de code',
    tsc_write_signed_link($nebuleInstance, $entityC, 'l', $nid1, $nid2, $nid3, $chr));
nt_check('T2 - lien du maître de code reconnu en classe code',
    tsc_count_l_links($nebuleInstance, $nid1, 'code') === 1);
nt_check('T2 - lien du maître de code ignoré en classe authority (pas autorité locale)',
    tsc_count_l_links($nebuleInstance, $nid1, 'authority') === 0);

// T3 - Lien signé de l'autorité locale : reconnu en 'code' et en 'authority'.
$nid1 = tsc_nid('c2');
nt_check('T3 - écriture du lien signé de l\'autorité locale',
    tsc_write_signed_link($nebuleInstance, $entityL, 'l', $nid1, $nid2, $nid3, $chr));
nt_check('T3 - lien de l\'autorité locale reconnu en classe code',
    tsc_count_l_links($nebuleInstance, $nid1, 'code') === 1);
nt_check('T3 - lien de l\'autorité locale reconnu en classe authority',
    tsc_count_l_links($nebuleInstance, $nid1, 'authority') === 1);

// T4 - Lien signé d'une entité tierce : ignoré en 'code'.
$nid1 = tsc_nid('c3');
nt_check('T4 - écriture du lien signé du tiers',
    tsc_write_signed_link($nebuleInstance, $entityA, 'l', $nid1, $nid2, $nid3, $chr));
nt_check('T4 - lien du tiers ignoré en classe code',
    tsc_count_l_links($nebuleInstance, $nid1, 'code') === 0);

// T5 - Le maître de code n'est pas autorité locale.
nt_check('T5 - le maître de code n\'est pas autorité locale',
    !in_array($eidC, $authorities->getLocalAuthoritiesID(), true)
    && $authorities->getIsCodeMasterEID($eidC));

// T6 - Repli : sans lien de désignation du signataire, le signataire endosse le rôle.
$findEID = array();
$findInst = array();
$findSigners = array();
$authorities->findEntityByType(References::RID_CODE_AUTHORITY, $findEID, $findInst, $findSigners, 'code-test', $eidA, true);
nt_check('T6 - repli sur le signataire sans désignation',
    isset($findEID[$eidA]) && count($findEID) === 1);

// T7 - Les autorités de code désignées par l'instance ne sont pas autorités locales.
$designated = array_values(array_intersect($authorities->getCodeAuthoritiesEID(), $authorities->getLocalAuthoritiesID()));
nt_check('T7 - aucune autorité de code n\'est autorité locale',
    count($designated) === 0);

nt_finish();
