<?php
declare(strict_types=1);

/*
 * Tests des règles d'habilitation du signataire d'un lien x de suppression
 * (point 40 de la todo) - lib_nebule/401_node.php (getLinks/getLinksRestricted,
 * _filterLinksByX, _checkSignerEligibleToSuppress, _checkSignersEligibleToSuppress)
 * et bootstrap.php (lnk_checkNotSuppressed).
 *
 * Un lien x n'est pris en compte que si son signataire est habilité :
 *   1) tous les signataires du lien d'origine ont aussi signé le x ;
 *   2) une autorité locale a signé le x ;
 *   3) l'entité ghost (entité en cours) a signé le x — lectures de données
 *      de l'entité uniquement (mode normal), pas en mode restreint.
 * La multi-signature du x suit une sémantique OU : une signature habilitée
 * suffit. Le filtre du signataire passe avant le filtre social.
 *
 * Les liens sont résolus par lien logique — même RL, même chronologie — en
 * agrégeant les signataires de tous les blocs porteurs : la répartition en
 * blocs, séparés ou fusionnés, ne change pas le résultat.
 *
 * Couverture POO bout en bout (vraies signatures, liens écrits) :
 *   T1 - sans lien x, le lien cible est lu ;
 *   T2 - x signé d'une entité tierce : cible conservée ;
 *   T3 - x signé du signataire d'origine : cible supprimée ;
 *   T4 - x signé de l'entité ghost en lecture normale : cible supprimée ;
 *   T5 - x signé de l'entité ghost en lecture restreinte : cible conservée ;
 *   T6 - lien logique porté par deux blocs signés de deux entités :
 *        x d'un seul porteur conservé, x des deux porteurs supprimé.
 *
 * Couverture POO par réflexion (signatures factices, comparaison d'EID) :
 *   R1 - cible mono-signée, x du signataire : habilité ;
 *   R2 - cible mono-signée, x d'un tiers : non habilité ;
 *   R3 - cible multi-signée, x d'un seul porteur : non habilité ;
 *   R4 - cible multi-signée, x de tous les porteurs : habilité ;
 *   R5 - cible multi-signée, x de tous les porteurs plus un tiers : habilité ;
 *   R6 - x d'une autorité locale : habilité ;
 *   R7 - x multi-signé dont une autorité locale : habilité (OU) ;
 *   R8 - mode restreint : le cas des signataires d'origine reste actif ;
 *   R9 - mode restreint : le cas de l'entité ghost est ignoré.
 *
 * Couverture procédurale (bootstrap.php, fonctions extraites par bornage) :
 *   P1 - x du signataire d'origine : cible supprimée ;
 *   P2 - x d'un tiers : cible conservée ;
 *   P3 - x d'une autorité locale : cible supprimée ;
 *   P4 - x de l'entité ghost : non pris en compte en procédural ;
 *   P5 - x antérieur à la cible : cible conservée ;
 *   P6 - x invalide (signature non vérifiée) : cible conservée ;
 *   P7 - lien logique bi-signé sur deux blocs, x d'un seul porteur : conservée ;
 *   P8 - lien logique bi-signé, x logique des deux porteurs : supprimée.
 *
 * Exécution : php tests/401_node/test_link_suppression.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\BlocLink;
use Nebule\Library\Entity;
use Nebule\Library\LinkRegister;
use Nebule\Library\nebule;

/**
 * Fabrique un NID de test : octet hexa répété.
 */
function tls_nid(string $hex): string
{
    return str_repeat($hex, 32) . '.sha2.256';
}

/**
 * Fabrique un bloc de liens brut : BH_RC/REQ>NID>NID>NID_BS.
 */
function tls_raw(string $req, string $nid1, string $nid2, string $nid3, string $chr, string $bs): string
{
    return 'nebule:link/2:0'
        . '_0>' . $chr
        . '/' . $req . '>' . $nid1 . '>' . $nid2 . '>' . $nid3
        . '_' . $bs;
}

/**
 * Fabrique un BS à une ou plusieurs signatures factices.
 */
function tls_bs(string ...$eids): string
{
    $sig = str_repeat('ab', 64) . '.sha2.256';
    $parts = array();
    foreach ($eids as $eid) {
        $parts[] = $eid . '>' . $sig;
    }
    return implode('/', $parts);
}

/**
 * Écrit un lien signé par $signer à la date $chr sur les NID donnés.
 */
function tls_write_signed_link(nebule $nebuleInstance, Entity $signer, string $req, string $nid1, string $nid2, string $nid3, string $chr): bool
{
    $bloc = new BlocLink($nebuleInstance, 'new');
    if (!$bloc->addLink($req . '>' . $nid1 . '>' . $nid2 . '>' . $nid3)) {
        nt_abort("addLink $req a échoué");
    }
    return $bloc->signWrite($signer, '0>' . $chr);
}

/**
 * Compte les liens de type l lus sur le nœud $nid1, en lecture normale ou
 * restreinte (getLinksRestricted).
 */
function tls_count_l_links(nebule $nebuleInstance, string $nid1, bool $restricted = false): int
{
    $node = $nebuleInstance->getCacheInstance()->newNode($nid1);
    $links = array();
    if ($restricted) {
        $node->getLinksRestricted($links, array('bl/rl/req' => 'l'), 'all');
    } else {
        $node->getLinks($links, array('bl/rl/req' => 'l'), 'all');
    }
    return count($links);
}

/**
 * Fabrique un LinkRegister depuis un BS factice, sans écriture ni
 * vérification cryptographique : le parse seul suffit à exposer les EID.
 */
function tls_craft_link(nebule $nebuleInstance, string $req, string $bs): LinkRegister
{
    $raw = tls_raw($req, tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101000000', $bs);
    $bloc = new BlocLink($nebuleInstance, $raw);
    $links = $bloc->getLinks();
    if (count($links) !== 1) {
        nt_abort("le bloc $req n'a pas produit un seul lien");
    }
    return $links[0];
}

// -------------------------------------------------------------------------------------------
// POO bout en bout - lib_nebule/401_node.php, vraies signatures.
// -------------------------------------------------------------------------------------------

// L'option linkMaxRS borne le nombre de registres de signature lus : sa
// valeur par défaut est 1 et les cas multi-signés en sont refusés. Les cas
// multi-signés du point 34 requièrent ici 4.
file_put_contents($GLOBALS['NT']['tmpInstanceDir'] . '/c', "linkMaxRS = 4\n", FILE_APPEND);

$nebuleInstance = nt_new_nebule();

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
nt_check('T* - B n\'est ni autorité locale ni ghost',
    !in_array($eidB, $nebuleInstance->getAuthoritiesInstance()->getLocalAuthoritiesID(), true)
    && $nebuleInstance->getEntitiesInstance()->getGhostEntityEID() !== $eidB);

$nid2 = tls_nid('bb');
$nid3 = tls_nid('cc');
$chrTarget = '020260101000000';
$chrX = '020260101010000';

// T1 - Baseline : sans lien x, la cible est lue.
$nid1 = tls_nid('a1');
nt_check('T1 - écriture du lien cible',
    tls_write_signed_link($nebuleInstance, $entityA, 'l', $nid1, $nid2, $nid3, $chrTarget));
nt_check('T1 - sans lien x, la cible est lue',
    tls_count_l_links($nebuleInstance, $nid1) === 1);

// T2 - Lien x signé d'une entité tierce : cible conservée.
$nid1 = tls_nid('a2');
tls_write_signed_link($nebuleInstance, $entityA, 'l', $nid1, $nid2, $nid3, $chrTarget);
nt_check('T2 - écriture du lien x signé de B',
    tls_write_signed_link($nebuleInstance, $entityB, 'x', $nid1, $nid2, $nid3, $chrX));
nt_check('T2 - x d\'un tiers : la cible est conservée',
    tls_count_l_links($nebuleInstance, $nid1) === 1);

// T3 - Lien x signé du signataire d'origine : cible supprimée.
$nid1 = tls_nid('a3');
tls_write_signed_link($nebuleInstance, $entityA, 'l', $nid1, $nid2, $nid3, $chrTarget);
nt_check('T3 - écriture du lien x signé de A',
    tls_write_signed_link($nebuleInstance, $entityA, 'x', $nid1, $nid2, $nid3, $chrX));
nt_check('T3 - x du signataire d\'origine : la cible est supprimée',
    tls_count_l_links($nebuleInstance, $nid1) === 0);

// T4 - Lien x signé de l'entité ghost : cible supprimée.
$nid1 = tls_nid('a4');
tls_write_signed_link($nebuleInstance, $entityA, 'l', $nid1, $nid2, $nid3, $chrTarget);
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityB);
nt_check('T4 - ghost positionné sur B',
    $nebuleInstance->getEntitiesInstance()->getGhostEntityEID() === $eidB);
nt_check('T4 - écriture du lien x signé de B (ghost)',
    tls_write_signed_link($nebuleInstance, $entityB, 'x', $nid1, $nid2, $nid3, $chrX));
nt_check('T4 - x du ghost : la cible est supprimée',
    tls_count_l_links($nebuleInstance, $nid1) === 0);

// T5 - Lien x signé de l'entité ghost : cible conservée en lecture restreinte.
$nid1 = tls_nid('a5');
tls_write_signed_link($nebuleInstance, $entityA, 'l', $nid1, $nid2, $nid3, $chrTarget);
nt_check('T5 - écriture du lien x signé de B (ghost)',
    tls_write_signed_link($nebuleInstance, $entityB, 'x', $nid1, $nid2, $nid3, $chrX));
nt_check('T5 - lecture normale : la cible est supprimée',
    tls_count_l_links($nebuleInstance, $nid1) === 0);
nt_check('T5 - lecture restreinte : la cible est conservée',
    tls_count_l_links($nebuleInstance, $nid1, true) === 1);

// T6 - Lien logique porté par deux blocs signés de deux entités : les
// signataires sont agrégés, la répartition en blocs ne change pas le résultat.
$nid1 = tls_nid('a6');
tls_write_signed_link($nebuleInstance, $entityA, 'l', $nid1, $nid2, $nid3, $chrTarget);
tls_write_signed_link($nebuleInstance, $entityB, 'l', $nid1, $nid2, $nid3, $chrTarget);
nt_check('T6 - écriture du lien x signé de A seul',
    tls_write_signed_link($nebuleInstance, $entityA, 'x', $nid1, $nid2, $nid3, $chrX));
nt_check('T6 - x d\'un seul porteur : les deux instances sont conservées',
    tls_count_l_links($nebuleInstance, $nid1) === 2);
nt_check('T6 - écriture du lien x signé de B',
    tls_write_signed_link($nebuleInstance, $entityB, 'x', $nid1, $nid2, $nid3, $chrX));
nt_check('T6 - x de tous les porteurs : le lien logique est supprimé',
    tls_count_l_links($nebuleInstance, $nid1) === 0);

// -------------------------------------------------------------------------------------------
// POO par réflexion - _checkSignerEligibleToSuppress, signatures factices.
// -------------------------------------------------------------------------------------------

$node = $nebuleInstance->getCacheInstance()->newNode(tls_nid('aa'));
$methodEligible = new ReflectionMethod($node, '_checkSignerEligibleToSuppress');
$methodEligible->setAccessible(true);

$eidFakeA = tls_nid('d1');
$eidFakeB = tls_nid('e2');
$localAuthorities = $nebuleInstance->getAuthoritiesInstance()->getLocalAuthoritiesID();
$eidAuthority = '';
foreach ($localAuthorities as $authority) {
    $eidAuthority = $authority;
    break;
}
nt_check('R* - une autorité locale est disponible', $eidAuthority !== '');

$targetSingle = tls_craft_link($nebuleInstance, 'l', tls_bs($eidFakeA));
$targetMulti = tls_craft_link($nebuleInstance, 'l', tls_bs($eidFakeA, $eidFakeB));

nt_check('R1 - cible mono-signée, x du signataire : habilité',
    $methodEligible->invoke($node, $targetSingle, tls_craft_link($nebuleInstance, 'x', tls_bs($eidFakeA))) === true);
nt_check('R2 - cible mono-signée, x d\'un tiers : non habilité',
    $methodEligible->invoke($node, $targetSingle, tls_craft_link($nebuleInstance, 'x', tls_bs($eidFakeB))) === false);
nt_check('R3 - cible multi-signée, x d\'un seul porteur : non habilité',
    $methodEligible->invoke($node, $targetMulti, tls_craft_link($nebuleInstance, 'x', tls_bs($eidFakeA))) === false);
nt_check('R4 - cible multi-signée, x de tous les porteurs : habilité',
    $methodEligible->invoke($node, $targetMulti, tls_craft_link($nebuleInstance, 'x', tls_bs($eidFakeA, $eidFakeB))) === true);
nt_check('R5 - cible multi-signée, x de tous les porteurs plus un tiers : habilité',
    $methodEligible->invoke($node, $targetMulti, tls_craft_link($nebuleInstance, 'x', tls_bs($eidFakeA, $eidFakeB, tls_nid('f3')))) === true);
nt_check('R6 - x d\'une autorité locale : habilité',
    $methodEligible->invoke($node, $targetSingle, tls_craft_link($nebuleInstance, 'x', tls_bs($eidAuthority))) === true);
nt_check('R7 - x multi-signé dont une autorité locale : habilité (OU)',
    $methodEligible->invoke($node, $targetSingle, tls_craft_link($nebuleInstance, 'x', tls_bs($eidFakeB, $eidAuthority))) === true);
nt_check('R8 - cible mono-signée, x du signataire, mode restreint : habilité',
    $methodEligible->invoke($node, $targetSingle, tls_craft_link($nebuleInstance, 'x', tls_bs($eidFakeA)), true) === true);
nt_check('R9 - x du ghost, mode restreint : non habilité',
    $methodEligible->invoke($node, $targetSingle, tls_craft_link($nebuleInstance, 'x', tls_bs($eidB)), true) === false);
nt_check('R9 - x du ghost, mode normal : habilité',
    $methodEligible->invoke($node, $targetSingle, tls_craft_link($nebuleInstance, 'x', tls_bs($eidB)), false) === true);

// -------------------------------------------------------------------------------------------
// Procédural - bootstrap.php : extraction de lnk_checkNotSuppressed.
// -------------------------------------------------------------------------------------------

$bootstrap = file_get_contents(nt_repo_dir() . '/bootstrap.php');

// Extraction d'une fonction du bootstrap jusqu'au docblock suivant.
function tls_extract_function(string $bootstrap, string $name): string
{
    $start = strpos($bootstrap, 'function ' . $name);
    if ($start === false) {
        nt_abort("fonction $name introuvable dans bootstrap.php");
    }
    $end = strpos($bootstrap, '/**', $start);
    if ($end === false) {
        nt_abort("fin de la fonction $name introuvable dans bootstrap.php");
    }
    return substr($bootstrap, $start, $end - $start);
}

eval(tls_extract_function($bootstrap, 'lnk_checkNotSuppressed'));
eval(tls_extract_function($bootstrap, 'lnk_dateCompare'));
eval(tls_extract_function($bootstrap, 'blk_parse'));

// Stubs des dépendances des fonctions extraites.
$GLOBALS['TLS'] = array(
    'verifyResult' => true,
);
function log_add(string $message, string $level = '', string $function = '', string $id = ''): void {}
function blk_verify(string $block): bool {
    return $GLOBALS['TLS']['verifyResult'];
}

// Données procédurales : cible signée de A, x signés de diverses entités.
$eidPA = tls_nid('d4');
$eidPB = tls_nid('e5');
$eidPG = tls_nid('f6');
$eidPAuth = tls_nid('9a');
$targetParsed = blk_parse(tls_raw('l', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101000000', tls_bs($eidPA)));

$GLOBALS['nebuleLocalAuthorities'] = array();
$GLOBALS['nebuleGhostPublicEntity'] = $eidPG;

// P1 - x du signataire d'origine, postérieur : cible supprimée.
$lines = array(tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101010000', tls_bs($eidPA)));
nt_check('P1 - x du signataire d\'origine : la cible est supprimée',
    lnk_checkNotSuppressed($targetParsed, $lines) === false);

// P2 - x d'un tiers : cible conservée.
$lines = array(tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101010000', tls_bs($eidPB)));
nt_check('P2 - x d\'un tiers : la cible est conservée',
    lnk_checkNotSuppressed($targetParsed, $lines) === true);

// P3 - x d'une autorité locale : cible supprimée.
$GLOBALS['nebuleLocalAuthorities'] = array($eidPAuth);
$lines = array(tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101010000', tls_bs($eidPAuth)));
nt_check('P3 - x d\'une autorité locale : la cible est supprimée',
    lnk_checkNotSuppressed($targetParsed, $lines) === false);

// P4 - x de l'entité ghost : non pris en compte en procédural.
$lines = array(tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101010000', tls_bs($eidPG)));
nt_check('P4 - x du ghost : non pris en compte en procédural',
    lnk_checkNotSuppressed($targetParsed, $lines) === true);

// P5 - x antérieur à la cible : cible conservée.
$lines = array(tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020251231235959', tls_bs($eidPA)));
nt_check('P5 - x antérieur : la cible est conservée',
    lnk_checkNotSuppressed($targetParsed, $lines) === true);

// P6 - x invalide (signature non vérifiée) : cible conservée.
$GLOBALS['TLS']['verifyResult'] = false;
$lines = array(tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101010000', tls_bs($eidPA)));
nt_check('P6 - x non vérifié : la cible est conservée',
    lnk_checkNotSuppressed($targetParsed, $lines) === true);

// P7 - Lien logique bi-signé sur deux blocs, x d'un seul porteur : conservée.
// Les signataires des blocs porteurs du même lien logique sont agrégés.
$GLOBALS['TLS']['verifyResult'] = true;
$targetLogical = blk_parse(tls_raw('l', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101000000', tls_bs($eidPA)));
$lines = array(
    tls_raw('l', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101000000', tls_bs($eidPA)),
    tls_raw('l', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101000000', tls_bs($eidPB)),
    tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101010000', tls_bs($eidPA)),
);
nt_check('P7 - x du seul porteur d\'un lien logique bi-signé : la cible est conservée',
    lnk_checkNotSuppressed($targetLogical, $lines) === true);

// P8 - Le x logique porte les deux signataires sur deux blocs : cible supprimée.
$lines = array(
    tls_raw('l', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101000000', tls_bs($eidPA)),
    tls_raw('l', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101000000', tls_bs($eidPB)),
    tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101010000', tls_bs($eidPA)),
    tls_raw('x', tls_nid('aa'), tls_nid('bb'), tls_nid('cc'), '020260101010000', tls_bs($eidPB)),
);
nt_check('P8 - x logique des deux porteurs : la cible est supprimée',
    lnk_checkNotSuppressed($targetLogical, $lines) === false);

nt_finish();
